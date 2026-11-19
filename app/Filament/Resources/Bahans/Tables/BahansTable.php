<?php

namespace App\Filament\Resources\Bahans\Tables;

use App\Models\Bahan;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BahansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('nama_bahan')
                    ->label('Nama bahan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('satuan_dasar')
                    ->badge(),
                TextColumn::make('stok_saat_ini')
                    ->label('Stok')
                    ->numeric(decimalPlaces: 4),
                TextColumn::make('batas_minimum')
                    ->numeric(decimalPlaces: 4),
                TextColumn::make('status_stok')
                    ->label('Status stok')
                    ->state(fn (Bahan $record): string => $record->isMenipis() ? 'Menipis' : 'Aman')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Menipis' ? 'danger' : 'success'),
                TextColumn::make('harga_terbaru')
                    ->label('Harga terbaru')
                    ->formatStateUsing(fn (mixed $state): string => 'Rp '.number_format((float) $state, 4, ',', '.')),
                TextColumn::make('tanggal_update_harga')
                    ->label('Update harga')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('-'),
            ])
            ->filters([])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
