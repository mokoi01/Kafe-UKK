<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('resep')]
#[Fillable(['menu_id', 'bahan_id', 'takaran'])]
class Resep extends Model
{
    public function menu() { return $this->belongsTo(Menu::class); }
    public function bahan() { return $this->belongsTo(Bahan::class); }
}