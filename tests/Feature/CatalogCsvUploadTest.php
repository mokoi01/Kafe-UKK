<?php

namespace Tests\Feature;

use App\Filament\Resources\Bahans\Pages\ListBahans;
use App\Filament\Resources\Menus\Pages\ListMenus;
use App\Filament\Resources\Reseps\Pages\ListReseps;
use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Resep;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogCsvUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_import_csv_from_the_matching_catalog_page(): void
    {
        $this->actingAs($this->createManager());

        Livewire::test(ListBahans::class)
            ->callAction(TestAction::make('importCsv'), [
                'file' => UploadedFile::fake()->createWithContent(
                    'bahan.csv',
                    "kode,nama_bahan,satuan,stok,harga\nBH-001,Susu UHT,liter,0.3,30000\n",
                ),
            ])
            ->assertHasNoFormErrors();

        Livewire::test(ListMenus::class)
            ->callAction(TestAction::make('importCsv'), [
                'file' => UploadedFile::fake()->createWithContent(
                    'menu.csv',
                    "kode,nama_menu,kategori,harga_jual,is_aktif\nMN-001,Latte,Kopi,25000,1\n",
                ),
            ])
            ->assertHasNoFormErrors();

        Livewire::test(ListReseps::class)
            ->callAction(TestAction::make('importCsv'), [
                'file' => UploadedFile::fake()->createWithContent(
                    'resep.csv',
                    "kode_menu,kode_bahan,nama_menu,nama_bahan,takaran,satuan\nMN-001,BH-001,Latte,Susu UHT,0.15,liter\n",
                ),
            ])
            ->assertHasNoFormErrors();

        $this->assertSame(300.0, (float) Bahan::query()->sole()->stok_saat_ini);
        $this->assertSame(1, Menu::query()->count());
        $this->assertSame(150.0, (float) Resep::query()->sole()->takaran);
    }

    private function createManager(): User
    {
        return User::create([
            'nama' => 'Manajer',
            'nomor_hp' => '081234567897',
            'password' => 'password-manager',
            'role' => 'manajer',
        ]);
    }
}
