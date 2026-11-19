<?php

namespace App\Filament\Widgets;

use App\Models\Bahan;
use App\Models\Pesanan;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatistikManajer extends StatsOverviewWidget
{
    protected ?string $heading = 'Ringkasan operasional';

    protected ?string $description = 'Kondisi kedai hari ini dan hal yang perlu diperhatikan.';

    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $today = now()->toDateString();
        $ordersToday = Pesanan::query()->whereDate('created_at', $today);
        $completedOrdersToday = Pesanan::query()
            ->where('status', 'Selesai')
            ->whereDate('created_at', $today);
        $lowStockIngredients = Bahan::query()
            ->whereColumn('stok_saat_ini', '<=', 'batas_minimum')
            ->count();

        return [
            Stat::make(
                'Omzet hari ini',
                'Rp '.number_format((float) $completedOrdersToday->sum('total_akhir'), 0, ',', '.')
            )
                ->description('Dari pesanan yang sudah selesai')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),

            Stat::make('Pesanan hari ini', number_format($ordersToday->count(), 0, ',', '.'))
                ->description('Semua status pesanan')
                ->descriptionIcon('heroicon-m-shopping-bag')
                ->color('primary'),

            Stat::make(
                'Sedang diproses',
                number_format(Pesanan::query()->where('status', 'Diproses')->count(), 0, ',', '.')
            )
                ->description('Pesanan yang menunggu diselesaikan')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),

            Stat::make('Bahan menipis', number_format($lowStockIngredients, 0, ',', '.'))
                ->description('Stok sama dengan atau di bawah batas minimum')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($lowStockIngredients > 0 ? 'danger' : 'success'),
        ];
    }
}
