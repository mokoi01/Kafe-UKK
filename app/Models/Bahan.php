<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('bahan')]
#[Fillable(['nama_bahan', 'satuan_dasar', 'stok_saat_ini', 'batas_minimum', 'harga_terbaru', 'tanggal_update_harga'])]
class Bahan extends Model
{
    public function resep() { return $this->hasMany(Resep::class); }
    public function stokMasuk() { return $this->hasMany(StokMasuk::class); }
}