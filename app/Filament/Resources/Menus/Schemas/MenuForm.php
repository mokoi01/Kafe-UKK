<?php

namespace App\Filament\Resources\Menus\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class MenuForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('kode')
                    ->maxLength(20)
                    ->unique(ignoreRecord: true),
                TextInput::make('nama_menu')
                    ->label('Nama menu')
                    ->required()
                    ->maxLength(255),
                TextInput::make('kategori')
                    ->maxLength(255),
                TextInput::make('harga_jual')
                    ->label('Harga jual')
                    ->numeric()
                    ->minValue(0)
                    ->step(0.01)
                    ->required(),
                Toggle::make('is_aktif')
                    ->label('Menu aktif')
                    ->default(true)
                    ->required(),
            ]);
    }
}
