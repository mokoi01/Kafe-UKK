<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

#[Table('menu')]
#[Fillable(['kode', 'nama_menu', 'kategori', 'gambar', 'harga_jual', 'is_aktif'])]
class Menu extends Model
{
    // Fungsi relasi
    public function resep() { return $this->hasMany(Resep::class); }

    // Fungsi tambahan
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

    foreach ($this->resep as $r) {
        $perlu = round($r->takaran * $porsi, 2);

        if ((float) $r->bahan->stok_saat_ini < $perlu) {
            return false;
        }
    }

    return true;
}

    public function isHabis(): bool
{
    return $this->hasResep() && ! $this->cekKetersediaanPorsi(1);
}

    public function dapatDipesan(): bool
{
    return $this->is_aktif && $this->hasResep() && ! $this->isHabis();
}

    protected function statusKetersediaan(): Attribute
{
    return Attribute::get(fn () => $this->isHabis() ? 'Habis' : 'Tersedia');
}
}