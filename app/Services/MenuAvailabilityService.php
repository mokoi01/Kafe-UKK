<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\Resep;

class MenuAvailabilityService
{
    /**
     * @param  array<int, int|string>  $menuIds
     */
    public function refreshForMenus(array $menuIds): void
    {
        $menuIds = array_values(array_unique($menuIds));

        if ($menuIds === []) {
            return;
        }

        $menus = Menu::query()
            ->with('resep.bahan')
            ->whereKey($menuIds)
            ->get();

        foreach ($menus as $menu) {
            $status = $menu->resep->isEmpty()
                ? 'Belum ada resep'
                : ($menu->resep->contains(
                    fn (Resep $resep): bool => (float) $resep->bahan->stok_saat_ini < (float) $resep->takaran
                ) ? 'Habis' : 'Tersedia');

            if ($menu->status_ketersediaan !== $status) {
                $menu->forceFill(['status_ketersediaan' => $status])->saveQuietly();
            }
        }
    }
}
