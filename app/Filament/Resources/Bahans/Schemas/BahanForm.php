<?php

namespace App\Filament\Resources\Bahans\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class BahanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('kode')
                    ->maxLength(20)
                    ->unique(ignoreRecord: true),
                TextInput::make('nama_bahan')
                    ->label('Nama bahan')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                Select::make('satuan_dasar')
                    ->options([
                        'g' => 'Gram (g)',
                        'ml' => 'Mililiter (ml)',
                        'pcs' => 'Pieces (pcs)',
                    ])
                    ->required(),
                TextInput::make('stok_saat_ini')
                    ->label('Stok awal')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->required()
                    ->visibleOn('create'),
                TextInput::make('batas_minimum')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->required(),
                TextInput::make('harga_terbaru')
                    ->label('Harga terbaru per satuan dasar')
                    ->numeric()
                    ->minValue(0)
                    ->step(0.0001)
                    ->default(0)
                    ->required(),
                DatePicker::make('tanggal_update_harga')
                    ->label('Tanggal update harga')
                    ->native(false),
            ]);
    }
}
