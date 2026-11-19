<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Resep;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogCsvImporterTest extends TestCase
{
    use RefreshDatabase;

    public function test_csv_command_normalizes_units_repairs_unique_typos_and_is_idempotent(): void
    {
        Storage::fake('local');
        $directory = Storage::disk('local')->path('import-data');
        Storage::disk('local')->put('import-data/bahan.csv', implode(PHP_EOL, [
            'kode,nama_bahan,satuan,stok_saat_ini,harga',
            'BH-001,Susu UHT,liter,0.3,30000',
            'BH-002,Biji kopi,kg,2,200000',
        ]));
        Storage::disk('local')->put('import-data/menu.csv', implode(PHP_EOL, [
            'kode,nama_menu,kategori,harga_jual,is_aktif',
            'MN-001,Latte,Kopi,25000,1',
        ]));
        Storage::disk('local')->put('import-data/resep.csv', implode(PHP_EOL, [
            'kode_menu,kode_bahan,nama_menu,nama_bahan,takaran,satuan',
            'MN-001,,Latte,Susu UTT,0.15,liter',
            'MN-001,,Latte,Bahan tidak terdaftar,5,ml',
        ]));

        $this->artisan('kafe:import-csv', ['directory' => $directory])->assertSuccessful();
        $this->artisan('kafe:import-csv', ['directory' => $directory])->assertSuccessful();

        $susu = Bahan::query()->where('nama_bahan', 'Susu UHT')->sole();
        $kopi = Bahan::query()->where('nama_bahan', 'Biji kopi')->sole();
        $menu = Menu::query()->where('nama_menu', 'Latte')->sole();

        $this->assertSame(300.0, (float) $susu->stok_saat_ini);
        $this->assertSame(30.0, (float) $susu->harga_terbaru);
        $this->assertSame(2000.0, (float) $kopi->stok_saat_ini);
        $this->assertSame(200.0, (float) $kopi->harga_terbaru);
        $this->assertSame(0.0, (float) $susu->batas_minimum);
        $this->assertSame(2, Bahan::query()->count());
        $this->assertSame(1, Menu::query()->count());
        $this->assertSame(1, Resep::query()->count());
        $this->assertSame(150.0, (float) Resep::query()->sole()->takaran);
        $this->assertSame($menu->getKey(), Resep::query()->sole()->menu_id);
    }

    public function test_invalid_csv_rolls_back_the_entire_import(): void
    {
        Storage::fake('local');
        $directory = Storage::disk('local')->path('invalid-import');
        Storage::disk('local')->put('invalid-import/bahan.csv', implode(PHP_EOL, [
            'nama_bahan,satuan,stok,harga',
            'Biji kopi,karung,10,200',
        ]));
        Storage::disk('local')->put('invalid-import/menu.csv', "nama_menu,harga_jual\nLatte,25000");
        Storage::disk('local')->put('invalid-import/resep.csv', "nama_menu,nama_bahan,takaran\nLatte,Biji kopi,18");

        $this->artisan('kafe:import-csv', ['directory' => $directory])->assertFailed();

        $this->assertDatabaseCount('bahan', 0);
        $this->assertDatabaseCount('menu', 0);
        $this->assertDatabaseCount('resep', 0);
    }
}
