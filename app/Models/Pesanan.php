<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('pesanan')]
#[Fillable(['nomor_pesanan', 'nomor_meja', 'pelanggan_id', 'kasir_id', 'status',
            'metode_bayar', 'subtotal', 'service_charge', 'pajak', 'total_akhir'])]
class Pesanan extends Model
{
    public function detail() { return $this->hasMany(DetailPesanan::class); }
    public function pelanggan() { return $this->belongsTo(User::class, 'pelanggan_id'); }
    public function kasir() { return $this->belongsTo(User::class, 'kasir_id'); }
}