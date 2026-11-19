<?php

namespace App\Filament\Resources\StokMasuks\Tables;

use App\Models\StokMasuk;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StokMasuksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('bahan.nama_bahan')
                    ->label('Bahan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggal')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('jumlah')
                    ->numeric(decimalPlaces: 2)
                    ->suffix(fn (StokMasuk $record): string => ' '.$record->bahan->satuan_dasar),
                TextColumn::make('catatan')
                    ->placeholder('-')
                    ->wrap(),
                TextColumn::make('user.nama')
                    ->label('Dicatat oleh')
                    ->placeholder('Pengguna lama'),
            ])
            ->filters([])
            ->recordUrl(null);
    }
}
