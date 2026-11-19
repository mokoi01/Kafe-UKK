<?php

namespace App\Filament\Pages;

use App\Models\Bahan;
use App\Models\DetailPesanan;
use App\Models\Menu;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Locked;

class LaporanManajer extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Laporan';

    protected static ?string $title = 'Laporan Manajer';

    protected string $view = 'filament.pages.laporan-manajer';

    public string $dariTanggal = '';

    public string $sampaiTanggal = '';

    #[Locked]
    public string $tanggalLaporanMulai = '';

    #[Locked]
    public string $tanggalLaporanSampai = '';

    public function mount(): void
    {
        $this->dariTanggal = now()->startOfMonth()->toDateString();
        $this->sampaiTanggal = now()->toDateString();
        $this->tanggalLaporanMulai = $this->dariTanggal;
        $this->tanggalLaporanSampai = $this->sampaiTanggal;
    }

    public function applyFilters(): void
    {
        $validated = $this->validate([
            'dariTanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:sampaiTanggal'],
            'sampaiTanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:dariTanggal'],
        ]);

        $this->tanggalLaporanMulai = $validated['dariTanggal'];
        $this->tanggalLaporanSampai = $validated['sampaiTanggal'];
    }

    /**
     * @return array{
     *     penjualanPerMenu: Collection<int, DetailPesanan>,
     *     bahanMenipis: Collection<int, Bahan>,
     *     hppMarginMenu: Collection<int, Menu>
     * }
     */
    protected function getViewData(): array
    {
        $start = CarbonImmutable::parse($this->tanggalLaporanMulai)->startOfDay();
        $end = CarbonImmutable::parse($this->tanggalLaporanSampai)->endOfDay();

        $penjualanPerMenu = DetailPesanan::query()
            ->select('menu_id')
            ->selectRaw('SUM(jumlah) as jumlah_terjual')
            ->selectRaw('SUM(jumlah * harga_satuan) as total_omzet')
            ->whereHas('pesanan', function (Builder $query) use ($start, $end): void {
                $query
                    ->where('status', 'Selesai')
                    ->whereBetween('created_at', [$start, $end]);
            })
            ->with('menu:id,nama_menu')
            ->groupBy('menu_id')
            ->orderBy('menu_id')
            ->get();

        return [
            'penjualanPerMenu' => $penjualanPerMenu,
            'bahanMenipis' => Bahan::query()
                ->whereColumn('stok_saat_ini', '<=', 'batas_minimum')
                ->orderBy('nama_bahan')
                ->get(),
            'hppMarginMenu' => Menu::query()
                ->where('is_aktif', true)
                ->with('resep.bahan')
                ->orderBy('nama_menu')
                ->get(),
        ];
    }
}
