<?php

namespace Tests\Feature;

use App\Filament\Resources\StokMasuks\Pages\CreateStokMasuk;
use App\Filament\Resources\StokMasuks\Pages\ListStokMasuks;
use App\Models\Bahan;
use App\Models\StokMasuk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StokMasukResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_records_stock_receipt_and_stock_increases_in_the_same_transaction(): void
    {
        $manager = $this->createManager();
        $bahan = Bahan::create([
            'nama_bahan' => 'Susu UHT',
            'satuan_dasar' => 'ml',
            'stok_saat_ini' => 300,
            'batas_minimum' => 100,
            'harga_terbaru' => 2.5,
        ]);

        $this->actingAs($manager);

        Livewire::test(CreateStokMasuk::class)
            ->fillForm([
                'bahan_id' => $bahan->getKey(),
                'tanggal' => '2026-11-19',
                'jumlah' => 250.5,
                'catatan' => 'Pembelian susu',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('stok_masuk', [
            'bahan_id' => $bahan->getKey(),
            'user_id' => $manager->getKey(),
            'jumlah' => 250.5,
            'catatan' => 'Pembelian susu',
        ]);
        $this->assertSame('2026-11-19', StokMasuk::query()->sole()->tanggal->toDateString());
        $this->assertDatabaseHas('bahan', [
            'id' => $bahan->getKey(),
            'stok_saat_ini' => 550.5,
        ]);
    }

    public function test_invalid_stock_quantity_does_not_create_receipt_or_change_stock(): void
    {
        $this->actingAs($this->createManager());
        $bahan = Bahan::create([
            'nama_bahan' => 'Biji kopi',
            'satuan_dasar' => 'g',
            'stok_saat_ini' => 500,
            'batas_minimum' => 100,
            'harga_terbaru' => 10,
        ]);

        Livewire::test(CreateStokMasuk::class)
            ->fillForm([
                'bahan_id' => $bahan->getKey(),
                'tanggal' => '2026-11-19',
                'jumlah' => 0,
            ])
            ->call('create')
            ->assertHasFormErrors(['jumlah' => 'min']);

        $this->assertDatabaseCount('stok_masuk', 0);
        $this->assertDatabaseHas('bahan', [
            'id' => $bahan->getKey(),
            'stok_saat_ini' => 500,
        ]);
    }

    public function test_stock_receipt_quantity_is_limited_to_two_decimal_places(): void
    {
        $this->actingAs($this->createManager());
        $bahan = Bahan::create([
            'nama_bahan' => 'Sirup',
            'satuan_dasar' => 'ml',
            'stok_saat_ini' => 100,
            'batas_minimum' => 0,
            'harga_terbaru' => 1,
        ]);

        Livewire::test(CreateStokMasuk::class)
            ->fillForm([
                'bahan_id' => $bahan->getKey(),
                'tanggal' => '2026-11-19',
                'jumlah' => 1.005,
            ])
            ->call('create')
            ->assertHasFormErrors(['jumlah' => 'decimal']);

        $this->assertDatabaseCount('stok_masuk', 0);
        $this->assertDatabaseHas('bahan', [
            'id' => $bahan->getKey(),
            'stok_saat_ini' => 100,
        ]);
    }

    public function test_stock_receipt_history_is_listed_without_edit_or_delete_actions(): void
    {
        $manager = $this->createManager();
        $bahan = Bahan::create([
            'nama_bahan' => 'Gula',
            'satuan_dasar' => 'g',
            'stok_saat_ini' => 100,
            'batas_minimum' => 0,
            'harga_terbaru' => 1,
        ]);
        $stokMasuk = StokMasuk::create([
            'bahan_id' => $bahan->getKey(),
            'user_id' => $manager->getKey(),
            'tanggal' => '2026-11-19',
            'jumlah' => 50,
        ]);

        $this->actingAs($manager);

        Livewire::test(ListStokMasuks::class)
            ->assertCanSeeTableRecords([$stokMasuk])
            ->assertTableColumnStateSet('user.nama', 'Manajer Senja', record: $stokMasuk);

        $this->get("/manajer/stok-masuks/{$stokMasuk->getKey()}/edit")
            ->assertNotFound();
    }

    private function createManager(): User
    {
        return User::create([
            'nama' => 'Manajer Senja',
            'nomor_hp' => '081234567880',
            'password' => 'password-manager',
            'role' => 'manajer',
        ]);
    }
}
