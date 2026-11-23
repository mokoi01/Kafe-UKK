<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Resep;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PelangganApiControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_requires_an_unique_phone_number_and_an_eight_character_password(): void
    {
        $this->postJson('/api/register', [
            'nama' => 'Pelanggan',
            'nomor_hp' => '081234567801',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);

        $this->postJson('/api/register', [
            'nama' => 'Pelanggan',
            'nomor_hp' => '081234567801',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertCreated();

        $this->postJson('/api/register', [
            'nama' => 'Pelanggan Lain',
            'nomor_hp' => '081234567801',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['nomor_hp']);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_staff_login_and_customer_api_access_are_forbidden(): void
    {
        $cashier = $this->createUser('kasir', '081234567802');

        $this->postJson('/api/login', [
            'nomor_hp' => '081234567802',
            'password' => 'password123',
        ])->assertForbidden();

        $this->withToken($cashier->createToken('test')->plainTextToken)
            ->getJson('/api/menu')
            ->assertForbidden();
    }

    public function test_catalog_marks_unavailable_menus_and_hides_internal_cost_data(): void
    {
        $customer = $this->createUser('pelanggan', '081234567803');
        $ingredient = $this->createIngredient('Susu', 1);
        $menu = $this->createMenu('Latte', 25000, $ingredient, 2);

        $this->withToken($customer->createToken('test')->plainTextToken)
            ->getJson('/api/menu')
            ->assertOk()
            ->assertJsonPath('data.0.id', $menu->id)
            ->assertJsonPath('data.0.status_ketersediaan', 'Habis')
            ->assertJsonMissingPath('data.0.hpp')
            ->assertJsonMissingPath('data.0.margin_rp')
            ->assertJsonMissingPath('data.0.margin_persen')
            ->assertJsonMissingPath('data.0.resep');
    }

    public function test_customer_order_creates_receipt_and_calculates_service_and_tax(): void
    {
        $customer = $this->createUser('pelanggan', '081234567804');
        $ingredient = $this->createIngredient('Biji Kopi', 2);
        $menu = $this->createMenu('Kopi Senja', 10000, $ingredient, 2);

        $response = $this->withToken($customer->createToken('test')->plainTextToken)
            ->postJson('/api/pesanan', [
                'nomor_meja' => 3,
                'metode_bayar' => 'QRIS',
                'items' => [
                    ['menu_id' => $menu->id, 'jumlah' => 1],
                ],
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.nomor_meja', 3)
            ->assertJsonPath('data.metode_bayar', 'QRIS')
            ->assertJsonPath('data.detail.0.menu.nama_menu', 'Kopi Senja');

        $order = Pesanan::query()->sole();
        $this->assertSame(10000.0, (float) $order->subtotal);
        $this->assertSame(500.0, (float) $order->service_charge);
        $this->assertSame(1050.0, (float) $order->pajak);
        $this->assertSame(11550.0, (float) $order->total_akhir);
        $this->assertDatabaseHas('detail_pesanan', [
            'pesanan_id' => $order->id,
            'menu_id' => $menu->id,
            'jumlah' => 1,
            'harga_satuan' => 10000,
            'subtotal_item' => 10000,
        ]);
        $this->assertSame(0.0, (float) $ingredient->fresh()->stok_saat_ini);
        $this->assertDatabaseHas('menu', [
            'id' => $menu->id,
            'status_ketersediaan' => 'Habis',
        ]);
    }

    public function test_combined_stock_shortage_returns_the_missing_ingredient_and_saves_nothing(): void
    {
        $customer = $this->createUser('pelanggan', '081234567805');
        $ingredient = $this->createIngredient('Susu', 5);
        $secondIngredient = $this->createIngredient('Cokelat', 1);
        $firstMenu = $this->createMenu('Latte', 20000, $ingredient, 3);
        $secondMenu = $this->createMenu('Cokelat Susu', 18000, $ingredient, 3);
        Resep::create([
            'menu_id' => $firstMenu->id,
            'bahan_id' => $secondIngredient->id,
            'takaran' => 1,
        ]);
        Resep::create([
            'menu_id' => $secondMenu->id,
            'bahan_id' => $secondIngredient->id,
            'takaran' => 1,
        ]);

        $this->withToken($customer->createToken('test')->plainTextToken)
            ->postJson('/api/pesanan', [
                'nomor_meja' => 1,
                'metode_bayar' => 'Tunai',
                'items' => [
                    ['menu_id' => $firstMenu->id, 'jumlah' => 1],
                    ['menu_id' => $secondMenu->id, 'jumlah' => 1],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonCount(2, 'errors.stok')
            ->assertJsonPath('errors.stok.0', 'Susu: dibutuhkan 6 ml, tersedia 5')
            ->assertJsonPath('errors.stok.1', 'Cokelat: dibutuhkan 2 ml, tersedia 1');

        $this->assertDatabaseCount('pesanan', 0);
        $this->assertSame(5.0, (float) $ingredient->fresh()->stok_saat_ini);
    }

    public function test_customer_cannot_create_a_second_order_while_one_is_new(): void
    {
        $customer = $this->createUser('pelanggan', '081234567806');
        $ingredient = $this->createIngredient('Kopi', 10);
        $menu = $this->createMenu('Espresso', 12000, $ingredient, 1);
        $token = $customer->createToken('test')->plainTextToken;
        $payload = [
            'nomor_meja' => 2,
            'metode_bayar' => 'Tunai',
            'items' => [
                ['menu_id' => $menu->id, 'jumlah' => 1],
            ],
        ];

        $this->withToken($token)->postJson('/api/pesanan', $payload)->assertCreated();
        $this->withToken($token)->postJson('/api/pesanan', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pesanan']);

        $this->assertDatabaseCount('pesanan', 1);
        $this->assertSame(9.0, (float) $ingredient->fresh()->stok_saat_ini);
    }

    public function test_forced_password_change_blocks_catalog_until_password_is_updated(): void
    {
        $customer = $this->createUser('pelanggan', '081234567807', true);
        $login = $this->postJson('/api/login', [
            'nomor_hp' => '081234567807',
            'password' => 'password123',
        ])->assertOk()
            ->assertJsonPath('user.must_change_password', true);
        $token = $login->json('token');

        $this->withToken($token)->getJson('/api/menu')
            ->assertForbidden()
            ->assertJsonPath('code', 'password_change_required');
        $this->withToken($token)->getJson('/api/pesanan')
            ->assertForbidden()
            ->assertJsonPath('code', 'password_change_required');

        $this->withToken($token)->postJson('/api/ganti-password', [
            'password_baru' => 'password-baru',
            'password_baru_confirmation' => 'password-baru',
        ])->assertOk();

        $this->assertFalse($customer->fresh()->must_change_password);
        $this->assertTrue(Hash::check('password-baru', $customer->fresh()->password));

        $this->withToken($token)->getJson('/api/menu')->assertOk();
    }

    public function test_order_history_contains_only_the_authenticated_customers_receipts_and_has_no_cancel_route(): void
    {
        $firstCustomer = $this->createUser('pelanggan', '081234567808');
        $secondCustomer = $this->createUser('pelanggan', '081234567809');
        $ingredient = $this->createIngredient('Kopi', 10);
        $menu = $this->createMenu('Espresso', 12000, $ingredient, 1);
        $firstToken = $firstCustomer->createToken('test')->plainTextToken;
        $secondToken = $secondCustomer->createToken('test')->plainTextToken;
        $payload = [
            'nomor_meja' => 2,
            'metode_bayar' => 'Tunai',
            'items' => [
                ['menu_id' => $menu->id, 'jumlah' => 1],
            ],
        ];

        $this->withToken($firstToken)->postJson('/api/pesanan', $payload)
            ->assertCreated()
            ->assertJsonPath('data.pelanggan_id', $firstCustomer->id);
        $this->app['auth']->forgetGuards();
        $this->withToken($secondToken)->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('id', $secondCustomer->id);
        $this->withToken($secondToken)->postJson('/api/pesanan', $payload)
            ->assertCreated()
            ->assertJsonPath('data.pelanggan_id', $secondCustomer->id);

        $this->app['auth']->forgetGuards();
        $this->withToken($firstToken)->getJson('/api/pesanan')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.pelanggan_id', $firstCustomer->id)
            ->assertJsonPath('data.0.detail.0.menu.nama_menu', 'Espresso');

        $this->withToken($firstToken)->deleteJson('/api/pesanan/1')->assertNotFound();
    }

    public function test_order_rejects_table_numbers_and_payment_methods_outside_the_allowed_choices(): void
    {
        $customer = $this->createUser('pelanggan', '081234567810');

        $this->withToken($customer->createToken('test')->plainTextToken)
            ->postJson('/api/pesanan', [
                'nomor_meja' => 0,
                'metode_bayar' => 'Transfer',
                'items' => [
                    ['menu_id' => 1, 'jumlah' => 1],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nomor_meja', 'metode_bayar']);

        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_cors_allows_the_capacitor_android_origin(): void
    {
        $this->withHeaders([
            'Origin' => 'https://localhost',
            'Access-Control-Request-Method' => 'GET',
            'Access-Control-Request-Headers' => 'authorization,content-type',
        ])->options('/api/menu')
            ->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'https://localhost');
    }

    private function createUser(string $role, string $phoneNumber, bool $mustChangePassword = false): User
    {
        return User::create([
            'nama' => ucfirst($role),
            'nomor_hp' => $phoneNumber,
            'password' => 'password123',
            'role' => $role,
            'must_change_password' => $mustChangePassword,
        ]);
    }

    private function createIngredient(string $name, float $stock): Bahan
    {
        return Bahan::create([
            'nama_bahan' => $name,
            'satuan_dasar' => 'ml',
            'stok_saat_ini' => $stock,
            'batas_minimum' => 0,
            'harga_terbaru' => 100,
        ]);
    }

    private function createMenu(string $name, float $price, Bahan $ingredient, float $quantity): Menu
    {
        $menu = Menu::create([
            'nama_menu' => $name,
            'harga_jual' => $price,
            'is_aktif' => true,
        ]);

        Resep::create([
            'menu_id' => $menu->id,
            'bahan_id' => $ingredient->id,
            'takaran' => $quantity,
        ]);

        return $menu->fresh();
    }
}
