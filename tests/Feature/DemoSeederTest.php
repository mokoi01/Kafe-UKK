<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Resep;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_only_default_accounts_and_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, User::query()->count());
        $this->assertDatabaseCount('bahan', 0);
        $this->assertDatabaseCount('menu', 0);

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

    public function test_database_seeder_does_not_overwrite_existing_inventory(): void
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

        $this->seed(DatabaseSeeder::class);

        $this->assertSame('Susu segar', $bahan->fresh()->nama_bahan);
        $this->assertSame($bahan->getKey(), $resep->fresh()->bahan_id);
        $this->assertSame(5000.0, (float) $bahan->fresh()->stok_saat_ini);
        $this->assertSame(3, User::query()->count());
    }
}
