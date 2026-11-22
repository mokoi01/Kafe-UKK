<?php

namespace Tests\Feature;

use App\Filament\Resources\Menus\Pages\CreateMenu;
use App\Filament\Resources\Menus\Pages\ListMenus;
use App\Filament\Resources\Reseps\Pages\CreateResep;
use App\Filament\Resources\Reseps\Pages\ListReseps;
use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Resep;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MenuResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_create_a_menu(): void
    {
        $this->actingAs($this->createManager());

        Livewire::test(CreateMenu::class)
            ->fillForm([
                'kode' => 'MN-001',
                'nama_menu' => 'Latte Senja',
                'kategori' => 'Kopi',
                'harga_jual' => 25000,
                'is_aktif' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('menu', [
            'kode' => 'MN-001',
            'nama_menu' => 'Latte Senja',
            'harga_jual' => 25000,
            'is_aktif' => true,
            'status_ketersediaan' => 'Belum ada resep',
        ]);
    }

    public function test_manager_can_create_and_list_a_recipe_from_its_own_resource(): void
    {
        $this->actingAs($this->createManager());
        $menu = Menu::create([
            'nama_menu' => 'Kopi Susu',
            'harga_jual' => 22000,
            'is_aktif' => true,
        ]);
        $bahan = Bahan::create([
            'nama_bahan' => 'Susu',
            'satuan_dasar' => 'ml',
            'stok_saat_ini' => 300,
            'batas_minimum' => 0,
            'harga_terbaru' => 10,
        ]);

        Livewire::test(CreateResep::class)
            ->fillForm([
                'menu_id' => $menu->getKey(),
                'bahan_id' => $bahan->getKey(),
                'takaran' => 150,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $resep = Resep::query()->sole();

        $this->assertSame($menu->getKey(), $resep->menu_id);
        $this->assertDatabaseHas('resep', [
            'menu_id' => $menu->getKey(),
            'bahan_id' => $bahan->getKey(),
            'takaran' => 150,
        ]);

        Livewire::test(ListReseps::class)
            ->assertCanSeeTableRecords([$resep]);
    }

    public function test_recipe_form_rejects_duplicate_menu_and_ingredient_pairs(): void
    {
        $this->actingAs($this->createManager());
        $menu = Menu::create([
            'nama_menu' => 'Kopi Susu',
            'harga_jual' => 22000,
            'is_aktif' => true,
        ]);
        $bahan = Bahan::create([
            'nama_bahan' => 'Susu',
            'satuan_dasar' => 'ml',
            'stok_saat_ini' => 300,
            'batas_minimum' => 0,
            'harga_terbaru' => 10,
        ]);
        Resep::create([
            'menu_id' => $menu->getKey(),
            'bahan_id' => $bahan->getKey(),
            'takaran' => 150,
        ]);

        Livewire::test(CreateResep::class)
            ->fillForm([
                'menu_id' => $menu->getKey(),
                'bahan_id' => $bahan->getKey(),
                'takaran' => 200,
            ])
            ->call('create')
            ->assertHasFormErrors(['bahan_id']);

        $this->assertDatabaseCount('resep', 1);
    }

    public function test_menu_hpp_margin_and_availability_follow_current_recipe_and_stock(): void
    {
        $this->actingAs($this->createManager());
        $bijiKopi = Bahan::create([
            'nama_bahan' => 'Biji kopi',
            'satuan_dasar' => 'g',
            'stok_saat_ini' => 10,
            'batas_minimum' => 0,
            'harga_terbaru' => 2000,
        ]);
        $susu = Bahan::create([
            'nama_bahan' => 'Susu',
            'satuan_dasar' => 'ml',
            'stok_saat_ini' => 0.25,
            'batas_minimum' => 0,
            'harga_terbaru' => 1000,
        ]);
        $menu = Menu::create([
            'nama_menu' => 'Latte',
            'harga_jual' => 10000,
            'is_aktif' => true,
        ]);
        Resep::create([
            'menu_id' => $menu->getKey(),
            'bahan_id' => $bijiKopi->getKey(),
            'takaran' => 1.5,
        ]);
        Resep::create([
            'menu_id' => $menu->getKey(),
            'bahan_id' => $susu->getKey(),
            'takaran' => 0.25,
        ]);

        $menu = $menu->fresh();
        $this->assertSame(3250.0, $menu->hpp);
        $this->assertSame(6750.0, $menu->margin_rp);
        $this->assertSame(67.5, $menu->margin_persen);
        $this->assertSame('Tersedia', $menu->status_ketersediaan);
        $this->assertDatabaseHas('menu', [
            'id' => $menu->getKey(),
            'status_ketersediaan' => 'Tersedia',
        ]);

        $bijiKopi->update(['harga_terbaru' => 2200]);
        $susu->update(['stok_saat_ini' => 0.2499]);

        $menu = $menu->fresh();
        $this->assertSame(3550.0, $menu->hpp);
        $this->assertSame('Habis', $menu->status_ketersediaan);
        $this->assertDatabaseHas('menu', [
            'id' => $menu->getKey(),
            'status_ketersediaan' => 'Habis',
        ]);

        Livewire::test(ListMenus::class)
            ->assertTableColumnStateSet('hpp', 3550.0, record: $menu)
            ->assertTableColumnStateSet('status_ketersediaan', 'Habis', record: $menu);
    }

    public function test_persisted_menu_availability_updates_when_the_last_recipe_is_removed(): void
    {
        $bahan = Bahan::create([
            'nama_bahan' => 'Biji kopi',
            'satuan_dasar' => 'g',
            'stok_saat_ini' => 10,
            'batas_minimum' => 0,
            'harga_terbaru' => 2000,
        ]);
        $menu = Menu::create([
            'nama_menu' => 'Espresso',
            'harga_jual' => 10000,
            'is_aktif' => true,
        ]);

        $this->assertDatabaseHas('menu', [
            'id' => $menu->getKey(),
            'status_ketersediaan' => 'Belum ada resep',
        ]);

        $resep = Resep::create([
            'menu_id' => $menu->getKey(),
            'bahan_id' => $bahan->getKey(),
            'takaran' => 5,
        ]);

        $this->assertDatabaseHas('menu', [
            'id' => $menu->getKey(),
            'status_ketersediaan' => 'Tersedia',
        ]);

        $bahan->kurangiStok(6);

        $this->assertDatabaseHas('menu', [
            'id' => $menu->getKey(),
            'status_ketersediaan' => 'Habis',
        ]);

        $bahan->tambahStok(2);

        $this->assertDatabaseHas('menu', [
            'id' => $menu->getKey(),
            'status_ketersediaan' => 'Tersedia',
        ]);

        $resep->delete();

        $this->assertDatabaseHas('menu', [
            'id' => $menu->getKey(),
            'status_ketersediaan' => 'Belum ada resep',
        ]);
    }

    public function test_margin_percentage_is_zero_when_sale_price_is_zero(): void
    {
        $this->actingAs($this->createManager());
        $menu = Menu::create([
            'nama_menu' => 'Belum Dijual',
            'harga_jual' => 0,
            'is_aktif' => true,
        ]);

        $this->assertSame(0.0, $menu->fresh()->margin_persen);
    }

    private function createManager(): User
    {
        return User::create([
            'nama' => 'Manajer',
            'nomor_hp' => '081234567898',
            'password' => 'password-manager',
            'role' => 'manajer',
        ]);
    }
}
