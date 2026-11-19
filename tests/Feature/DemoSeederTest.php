<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Resep;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_is_idempotent_and_creates_default_test_accounts(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $this->assertSame(300.0, (float) Bahan::query()->where('nama_bahan', 'Susu UHT')->sole()->stok_saat_ini);
        $this->assertSame(6, Bahan::query()->count());
        $this->assertSame(3, User::query()->count());

        foreach ([
            ['081200000001', 'kasir'],
            ['081200000002', 'manajer'],
            ['081200000003', 'pelanggan'],
        ] as [$phoneNumber, $role]) {
            $user = User::query()->where('nomor_hp', $phoneNumber)->sole();

            $this->assertSame($role, $user->role);
            $this->assertTrue(Hash::check('password123', $user->password));
        }
    }

    public function test_demo_seeder_renames_existing_milk_without_breaking_recipe_links(): void
    {
        $bahan = Bahan::create([
            'nama_bahan' => 'Susu segar',
            'satuan_dasar' => 'ml',
            'stok_saat_ini' => 5000,
            'batas_minimum' => 1000,
            'harga_terbaru' => 28,
        ]);
        $menu = Menu::create([
            'nama_menu' => 'Menu lama',
            'harga_jual' => 20000,
            'is_aktif' => true,
        ]);
        $resep = Resep::create([
            'menu_id' => $menu->getKey(),
            'bahan_id' => $bahan->getKey(),
            'takaran' => 150,
        ]);

        $this->seed(DemoSeeder::class);

        $this->assertSame('Susu UHT', $bahan->fresh()->nama_bahan);
        $this->assertSame($bahan->getKey(), $resep->fresh()->bahan_id);
        $this->assertSame(300.0, (float) $bahan->fresh()->stok_saat_ini);
    }
}
