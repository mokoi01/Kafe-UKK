<?php

namespace Tests\Feature;

use App\Filament\Widgets\StatistikManajer;
use App\Filament\Widgets\WelcomeManajer;
use App\Models\Bahan;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardWidgetsTest extends TestCase
{
    use RefreshDatabase;

    public function test_welcome_widget_shows_dashboard_heading_and_shortcuts(): void
    {
        $this->actingAs($this->createManager());

        Livewire::test(WelcomeManajer::class)
            ->assertSee('Dashboard')
            ->assertDontSee('Selamat datang')
            ->assertSee('Kelola persediaan')
            ->assertSee('Lihat laporan');
    }

    public function test_statistics_widget_shows_today_revenue_orders_and_low_stock(): void
    {
        $this->actingAs($this->createManager());
        $this->createOrder('Selesai', 15000);
        $this->createOrder('Diproses', 9000);
        Bahan::create([
            'nama_bahan' => 'Susu UHT',
            'satuan_dasar' => 'ml',
            'stok_saat_ini' => 10,
            'batas_minimum' => 20,
            'harga_terbaru' => 2.5,
        ]);

        Livewire::test(StatistikManajer::class)
            ->assertSee('Omzet hari ini')
            ->assertSee('Rp 15.000')
            ->assertDontSee('Rp 24.000')
            ->assertSee('Pesanan hari ini')
            ->assertSee('Sedang diproses')
            ->assertSee('Bahan menipis');
    }

    private function createOrder(string $status, int $total): Pesanan
    {
        return Pesanan::create([
            'nomor_pesanan' => 'PSN-'.uniqid(),
            'nomor_meja' => 1,
            'status' => $status,
            'metode_bayar' => 'Tunai',
            'subtotal' => $total,
            'service_charge' => 0,
            'pajak' => 0,
            'total_akhir' => $total,
        ]);
    }

    private function createManager(): User
    {
        return User::create([
            'nama' => 'Manajer',
            'nomor_hp' => '081234567895',
            'password' => 'password-manager',
            'role' => 'manajer',
        ]);
    }
}
