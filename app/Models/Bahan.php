<?php

namespace App\Models;

use App\Observers\BahanObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

#[Table('bahan')]
#[ObservedBy([BahanObserver::class])]
#[Fillable(['kode', 'nama_bahan', 'satuan_dasar', 'stok_saat_ini', 'batas_minimum', 'harga_terbaru', 'tanggal_update_harga'])]
class Bahan extends Model
{
    // Fungsi relasi
    public function resep()
    {
        return $this->hasMany(Resep::class);
    }

    public function stokMasuk()
    {
        return $this->hasMany(StokMasuk::class);
    }

    protected function namaBahan(): Attribute
    {
        return Attribute::set(fn (string $nilai) => trim($nilai));
    }

    // Fungsi tambahan
    public function isMenipis(): bool
    {
        return (float) $this->stok_saat_ini <= (float) $this->batas_minimum;
    }

    public function tambahStok(float $jumlah): void
    {
        $this->increment('stok_saat_ini', $jumlah);
    }

    public function kurangiStok(float $jumlah): bool
    {
        if ((float) $this->stok_saat_ini < $jumlah) {
            return false;
        }

        $this->decrement('stok_saat_ini', $jumlah);

        return true;
    }
}
