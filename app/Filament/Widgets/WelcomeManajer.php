<?php

namespace App\Filament\Widgets;

use App\Models\Pesanan;
use Filament\Widgets\Widget;

class WelcomeManajer extends Widget
{
    protected string $view = 'filament.widgets.welcome-manajer';

    protected function getViewData(): array
    {
        $totalPendapatan = Pesanan::where('status', 'Selesai')
            ->sum('total_akhir');

        return [
            'totalPendapatan' => $totalPendapatan,
        ];
    }
}
