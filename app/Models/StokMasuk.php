<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('stok_masuk')]
#[Fillable(['bahan_id', 'tanggal', 'jumlah', 'catatan'])]
class StokMasuk extends Model
{
    public function bahan() { return $this->belongsTo(Bahan::class); }
}