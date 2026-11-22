<?php

namespace App\Observers;

use App\Models\Resep;
use App\Services\MenuAvailabilityService;

class ResepObserver
{
    public function __construct(private MenuAvailabilityService $menuAvailability) {}

    public function created(Resep $resep): void
    {
        $this->menuAvailability->refreshForMenus([$resep->menu_id]);
    }

    public function updated(Resep $resep): void
    {
        $this->menuAvailability->refreshForMenus([$resep->getOriginal('menu_id'), $resep->menu_id]);
    }

    public function deleted(Resep $resep): void
    {
        $this->menuAvailability->refreshForMenus([$resep->menu_id]);
    }
}
