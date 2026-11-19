<?php

namespace Tests\Feature;

use App\Filament\Pages\LaporanManajer;
use App\Models\Bahan;
use App\Models\DetailPesanan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Resep;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LaporanManajerTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_uses_completed_order_historical_prices_and_current_stock_and_margins(): void
    {
        $this->actingAs($this->createManager());

        $bahan = Bahan::create([
            'nama_bahan' => 'Biji kopi',
            'satuan_dasar' => 'g',
            'stok_saat_ini' => 5,
            'batas_minimum' => 10,
            'harga_terbaru' => 100,
        ]);
        $menu = Menu::create([
            'nama_menu' => 'Kopi Senja',
            'harga_jual' => 25000,
            'is_aktif' => true,
        ]);
        Resep::create([
            'menu_id' => $menu->getKey(),
            'bahan_id' => $bahan->getKey(),
            'takaran' => 20,
        ]);

        $completed = $this->createOrder('Selesai', '2026-11-10 10:00:00');
        DetailPesanan::create([
            'pesanan_id' => $completed->getKey(),
            'menu_id' => $menu->getKey(),
            'jumlah' => 2,
            'harga_satuan' => 1000,
            'subtotal_item' => 2000,
        ]);

        $inProgress = $this->createOrder('Diproses', '2026-11-10 12:00:00');
        DetailPesanan::create([
            'pesanan_id' => $inProgress->getKey(),
            'menu_id' => $menu->getKey(),
            'jumlah' => 1,
            'harga_satuan' => 9999,
            'subtotal_item' => 9999,
        ]);

        $outsidePeriod = $this->createOrder('Selesai', '2026-10-31 23:59:59');
        DetailPesanan::create([
            'pesanan_id' => $outsidePeriod->getKey(),
            'menu_id' => $menu->getKey(),
            'jumlah' => 1,
            'harga_satuan' => 8888,
            'subtotal_item' => 8888,
        ]);
        Menu::create([
            'nama_menu' => 'Menu Nonaktif',
            'harga_jual' => 10000,
            'is_aktif' => false,
        ]);

        Livewire::test(LaporanManajer::class)
            ->set('dariTanggal', '2026-11-01')
            ->set('sampaiTanggal', '2026-11-30')
            ->call('applyFilters')
            ->assertHasNoErrors()
            ->assertSee('Rp 2.000,00')
            ->assertDontSee('Rp 9.999,00')
            ->assertDontSee('Rp 8.888,00')
            ->assertSee('Biji kopi')
            ->assertSee('Kopi Senja')
            ->assertDontSee('Menu Nonaktif')
            ->assertSee('Rp 23.000,00')
            ->assertSee('92,00%');
    }

    public function test_report_rejects_a_date_range_that_starts_after_its_end(): void
    {
        $this->actingAs($this->createManager());

        Livewire::test(LaporanManajer::class)
            ->set('dariTanggal', '2026-11-30')
            ->set('sampaiTanggal', '2026-11-01')
            ->call('applyFilters')
            ->assertHasErrors(['dariTanggal', 'sampaiTanggal']);
    }

    private function createOrder(string $status, string $createdAt): Pesanan
    {
        $pesanan = Pesanan::create([
            'nomor_pesanan' => 'PSN-'.uniqid(),
            'nomor_meja' => 1,
            'status' => $status,
            'metode_bayar' => 'Tunai',
            'subtotal' => 10000,
            'service_charge' => 0,
            'pajak' => 0,
            'total_akhir' => 10000,
        ]);

        $pesanan->forceFill(['created_at' => $createdAt])->save();

        return $pesanan;
    }

    private function createManager(): User
    {
        return User::create([
            'nama' => 'Manajer',
            'nomor_hp' => '081234567896',
            'password' => 'password-manager',
            'role' => 'manajer',
        ]);
    }
}
