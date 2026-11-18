<?php

namespace App\Filament\Widgets;

use App\Models\Pesanan;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatistikManajer extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $totalPendapatan = Pesanan::where('status', 'Selesai')
            ->sum('total_akhir');

        $transaksiSelesai = Pesanan::where('status', 'Selesai')
            ->count();

        $transaksiDiproses = Pesanan::where('status', 'Diproses')
            ->count();

        $transaksiBatal = Pesanan::where('status', 'Batal')
            ->count();

        return [
            Stat::make(
                'Total Pendapatan',
                'Rp '.number_format($totalPendapatan, 0, ',', '.')
            )
                ->description('Pendapatan dari pesanan selesai')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),

            Stat::make('Transaksi Selesai', $transaksiSelesai)
                ->description('Pesanan yang telah selesai')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),

            Stat::make('Sedang Diproses', $transaksiDiproses)
                ->description('Pesanan yang sedang dikerjakan')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),

            Stat::make('Transaksi Dibatalkan', $transaksiBatal)
                ->description('Total pesanan yang dibatalkan')
                ->descriptionIcon('heroicon-m-x-circle')
                ->color('danger'),
        ];
    }
}
