<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('detail_pesanan')]
#[Fillable(['pesanan_id', 'menu_id', 'jumlah', 'harga_satuan_snapshot', 'subtotal_item'])]
class DetailPesanan extends Model
{
    public $timestamps = false;

    public function pesanan() { return $this->belongsTo(Pesanan::class); }
    public function menu() { return $this->belongsTo(Menu::class); }
}