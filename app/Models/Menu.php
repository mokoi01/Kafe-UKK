<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('menu')]
#[Fillable(['kode', 'nama_menu', 'kategori', 'gambar', 'harga_jual', 'is_aktif'])]
class Menu extends Model
{
    public function resep(): HasMany
    {
        return $this->hasMany(Resep::class);
    }

    public function hasResep(): bool
    {
        $this->loadMissing('resep');

        return $this->resep->isNotEmpty();
    }

    public function cekKetersediaanPorsi(int $porsi = 1): bool
    {
        $this->loadMissing('resep.bahan');

        if ($this->resep->isEmpty()) {
            return false;
        }

        foreach ($this->resep as $resep) {
            $jumlahDibutuhkan = (float) $resep->takaran * $porsi;

            if ((float) $resep->bahan->stok_saat_ini < $jumlahDibutuhkan) {
                return false;
            }
        }

        return true;
    }

    public function isHabis(): bool
    {
        return $this->hasResep() && ! $this->cekKetersediaanPorsi();
    }

    public function dapatDipesan(): bool
    {
        return $this->is_aktif && $this->hasResep() && ! $this->isHabis();
    }

    protected function hpp(): Attribute
    {
        return Attribute::get(function (): float {
            $this->loadMissing('resep.bahan');

            $total = $this->resep->sum(
                fn (Resep $resep): float => (float) $resep->takaran * (float) $resep->bahan->harga_terbaru
            );

            return $total;
        });
    }

    protected function marginRp(): Attribute
    {
        return Attribute::get(fn (): float => (float) $this->harga_jual - $this->hpp);
    }

    protected function marginPersen(): Attribute
    {
        return Attribute::get(
            fn (): float => (float) $this->harga_jual > 0
                ? ($this->margin_rp / (float) $this->harga_jual) * 100
                : 0
        );
    }

    protected function statusKetersediaan(): Attribute
    {
        return Attribute::get(
            fn (): string => ! $this->hasResep()
                ? 'Belum ada resep'
                : ($this->isHabis() ? 'Habis' : 'Tersedia')
        );
    }
}
