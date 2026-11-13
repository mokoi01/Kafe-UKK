<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('menu')]
#[Fillable(['nama_menu', 'kategori', 'gambar', 'harga_jual', 'is_aktif'])]
class Menu extends Model
{
    public function resep() { return $this->hasMany(Resep::class); }
}