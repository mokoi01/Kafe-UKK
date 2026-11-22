<?php

namespace App\Observers;

use App\Models\Bahan;
use App\Services\MenuAvailabilityService;

class BahanObserver
{
    public function __construct(private MenuAvailabilityService $menuAvailability) {}

    public function updated(Bahan $bahan): void
    {
        if (! $bahan->wasChanged('stok_saat_ini')) {
            return;
        }

        $this->menuAvailability->refreshForMenus($bahan->resep()->pluck('menu_id')->all());
    }
}
