<?php

namespace Tests\Feature;

use App\Filament\Resources\Bahans\Pages\ListBahans;
use App\Models\Bahan;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class SupplierSyncServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.supplier.url' => 'https://ukksmkn1katapang.next-it.co.id/kafe/harga-bahan',
            'services.supplier.api_key' => 'test-api-key',
        ]);
    }

    public function test_supplier_prices_match_by_code_or_name_and_update_supplier_timestamp(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'ukksmkn1katapang.next-it.co.id/kafe/harga-bahan' => Http::response([
                'data' => [
                    [
                        'kode' => 'BH-001',
                        'nama' => 'Nama supplier berbeda',
                        'harga' => 28.125,
                        'diperbarui' => '2026-11-18 17:30:00',
                    ],
                    [
                        'nama' => 'Susu UHT tanpa kode',
                        'harga_terbaru' => 3.75,
                        'diperbarui' => '2026-11-19 08:15:00',
                    ],
                    [
                        'kode' => 'BH-404',
                        'nama' => 'Bahan tidak dikenal',
                        'harga' => 9,
                        'diperbarui' => '2026-11-19 08:15:00',
                    ],
                ],
            ]),
        ]);
        $codedIngredient = $this->createIngredient('BH-001', 'Biji kopi');
        $namedIngredient = $this->createIngredient(null, 'Susu UHT tanpa kode');
        $manager = $this->createManager();

        $this->actingAs($manager);
        Livewire::test(ListBahans::class)
            ->callAction('syncSupplierPrices')
            ->assertNotified();

        $this->assertSame(28.125, (float) $codedIngredient->fresh()->harga_terbaru);
        $this->assertSame('2026-11-18 17:30:00', $codedIngredient->fresh()->tanggal_update_harga);
        $this->assertSame(3.75, (float) $namedIngredient->fresh()->harga_terbaru);
        $this->assertSame('2026-11-19 08:15:00', $namedIngredient->fresh()->tanggal_update_harga);
        Http::assertSent(fn (Request $request): bool => $request->url() === config('services.supplier.url')
            && $request->hasHeader('X-API-Key', 'test-api-key'));
    }

    public function test_supplier_http_failure_shows_warning_and_preserves_saved_prices(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'ukksmkn1katapang.next-it.co.id/kafe/harga-bahan' => Http::response(['message' => 'Unauthorized'], 401),
        ]);
        $ingredient = $this->createIngredient('BH-001', 'Biji kopi');
        $manager = $this->createManager();

        $this->actingAs($manager);
        Livewire::test(ListBahans::class)
            ->callAction('syncSupplierPrices')
            ->assertNotified(
                Notification::make()
                    ->title('Layanan supplier sedang tidak tersedia')
                    ->body('API supplier menolak autentikasi (HTTP 401). Periksa LAYANAN_API_KEY. Harga dan tanggal pembaruan terakhir tetap digunakan.')
                    ->warning()
            );

        $this->assertSame(12.5, (float) $ingredient->fresh()->harga_terbaru);
        $this->assertSame('2026-11-10 09:00:00', $ingredient->fresh()->tanggal_update_harga);
    }

    public function test_missing_supplier_api_key_shows_configuration_guidance(): void
    {
        Http::preventStrayRequests();
        config(['services.supplier.api_key' => null]);
        $manager = $this->createManager();

        $this->actingAs($manager);
        Livewire::test(ListBahans::class)
            ->callAction('syncSupplierPrices')
            ->assertNotified(
                Notification::make()
                    ->title('Layanan supplier sedang tidak tersedia')
                    ->body('Konfigurasi API supplier belum lengkap. Pastikan LAYANAN_URL dan LAYANAN_API_KEY sudah diatur. Harga dan tanggal pembaruan terakhir tetap digunakan.')
                    ->warning()
            );
    }

    public function test_supplier_server_error_shows_warning_and_preserves_saved_prices(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'ukksmkn1katapang.next-it.co.id/kafe/harga-bahan' => Http::response([], 500),
        ]);
        $ingredient = $this->createIngredient('BH-001', 'Biji kopi');
        $manager = $this->createManager();

        $this->actingAs($manager);
        Livewire::test(ListBahans::class)
            ->callAction('syncSupplierPrices')
            ->assertNotified();

        $this->assertSame(12.5, (float) $ingredient->fresh()->harga_terbaru);
        $this->assertSame('2026-11-10 09:00:00', $ingredient->fresh()->tanggal_update_harga);
    }

    public function test_supplier_connection_failure_shows_warning_and_preserves_saved_prices(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'ukksmkn1katapang.next-it.co.id/kafe/harga-bahan' => Http::failedConnection(),
        ]);
        $ingredient = $this->createIngredient('BH-001', 'Biji kopi');
        $manager = $this->createManager();

        $this->actingAs($manager);
        Livewire::test(ListBahans::class)
            ->callAction('syncSupplierPrices')
            ->assertNotified();

        $this->assertSame(12.5, (float) $ingredient->fresh()->harga_terbaru);
        $this->assertSame('2026-11-10 09:00:00', $ingredient->fresh()->tanggal_update_harga);
    }

    public function test_invalid_supplier_payload_does_not_partially_update_prices(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'ukksmkn1katapang.next-it.co.id/kafe/harga-bahan' => Http::response([
                'data' => [
                    [
                        'kode' => 'BH-001',
                        'harga' => 999,
                        'diperbarui' => '2026-11-19 08:15:00',
                    ],
                    [
                        'kode' => 'BH-002',
                        'harga' => 'invalid',
                        'diperbarui' => '2026-11-19 08:15:00',
                    ],
                ],
            ]),
        ]);
        $ingredient = $this->createIngredient('BH-001', 'Biji kopi');
        $manager = $this->createManager();

        $this->actingAs($manager);
        Livewire::test(ListBahans::class)
            ->callAction('syncSupplierPrices')
            ->assertNotified();

        $this->assertSame(12.5, (float) $ingredient->fresh()->harga_terbaru);
        $this->assertSame('2026-11-10 09:00:00', $ingredient->fresh()->tanggal_update_harga);
    }

    private function createIngredient(?string $code, string $name): Bahan
    {
        return Bahan::create([
            'kode' => $code,
            'nama_bahan' => $name,
            'satuan_dasar' => 'g',
            'stok_saat_ini' => 100,
            'batas_minimum' => 0,
            'harga_terbaru' => 12.5,
            'tanggal_update_harga' => '2026-11-10 09:00:00',
        ]);
    }

    private function createManager(): User
    {
        return User::create([
            'nama' => 'Manajer',
            'nomor_hp' => '081234567877',
            'password' => 'password-manager',
            'role' => 'manajer',
        ]);
    }
}
