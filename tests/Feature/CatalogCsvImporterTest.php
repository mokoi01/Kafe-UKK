<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Resep;
use App\Services\CatalogCsvImporter;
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
        $this->assertSame('Tersedia', $menu->fresh()->status_ketersediaan);
    }

    public function test_bahan_csv_keeps_existing_stock_and_defaults_new_stock_to_zero_when_stock_is_blank_or_missing(): void
    {
        Storage::fake('local');
        $existing = Bahan::create([
            'nama_bahan' => 'Susu UHT',
            'satuan_dasar' => 'ml',
            'stok_saat_ini' => 42,
            'batas_minimum' => 0,
            'harga_terbaru' => 10,
        ]);
        $path = Storage::disk('local')->path('bahan-stok-kosong.csv');
        Storage::disk('local')->put('bahan-stok-kosong.csv', implode(PHP_EOL, [
            'nama_bahan,satuan,stok,harga',
            'Susu UHT,ml,,12',
            'Gula,kg,,20000',
        ]));

        $importer = new CatalogCsvImporter;
        $count = $importer->importBahanFile($path);
        $missingStockPath = Storage::disk('local')->path('bahan-tanpa-kolom-stok.csv');
        Storage::disk('local')->put('bahan-tanpa-kolom-stok.csv', implode(PHP_EOL, [
            'nama_bahan,satuan,harga',
            'Kakao,g,10',
        ]));
        $missingStockCount = $importer->importBahanFile($missingStockPath);

        $this->assertSame(2, $count);
        $this->assertSame(1, $missingStockCount);
        $this->assertSame(42.0, (float) $existing->fresh()->stok_saat_ini);
        $this->assertSame(0.0, (float) Bahan::query()->where('nama_bahan', 'Gula')->sole()->stok_saat_ini);
        $this->assertSame(0.0, (float) Bahan::query()->where('nama_bahan', 'Kakao')->sole()->stok_saat_ini);
    }

    public function test_bahan_csv_imports_stok_awal_and_converts_stock_and_price_to_base_units(): void
    {
        Storage::fake('local');
        $path = Storage::disk('local')->path('bahan-stok-awal.csv');
        Storage::disk('local')->put('bahan-stok-awal.csv', implode(PHP_EOL, [
            'kode,nama_bahan,stok_awal,satuan,harga_per_satuan',
            'BHN-001,Biji kopi arabika,5,kg,180000',
            'BHN-003,Susu UHT,20,liter,18000',
        ]));

        (new CatalogCsvImporter)->importBahanFile($path);

        $bijiKopi = Bahan::query()->where('kode', 'BHN-001')->sole();
        $susu = Bahan::query()->where('kode', 'BHN-003')->sole();

        $this->assertSame(5000.0, (float) $bijiKopi->stok_saat_ini);
        $this->assertSame(180.0, (float) $bijiKopi->harga_terbaru);
        $this->assertSame(20000.0, (float) $susu->stok_saat_ini);
        $this->assertSame(18.0, (float) $susu->harga_terbaru);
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
