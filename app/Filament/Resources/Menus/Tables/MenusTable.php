<?php

namespace App\Filament\Resources\Menus\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MenusTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('nama_menu')
                    ->label('Nama menu')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('kategori')
                    ->searchable(),
                TextColumn::make('harga_jual')
                    ->label('Harga jual')
                    ->formatStateUsing(fn (mixed $state): string => 'Rp '.number_format((float) $state, 2, ',', '.')),
                TextColumn::make('hpp')
                    ->label('HPP')
                    ->formatStateUsing(fn (mixed $state): string => 'Rp '.number_format((float) $state, 2, ',', '.')),
                TextColumn::make('margin_rp')
                    ->label('Margin (Rp)')
                    ->formatStateUsing(fn (mixed $state): string => 'Rp '.number_format((float) $state, 2, ',', '.')),
                TextColumn::make('margin_persen')
                    ->label('Margin (%)')
                    ->formatStateUsing(fn (mixed $state): string => number_format((float) $state, 2, ',', '.').'%'),
                TextColumn::make('status_ketersediaan')
                    ->label('Ketersediaan')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Habis' => 'danger',
                        'Belum ada resep' => 'gray',
                        default => 'success',
                    }),
                IconColumn::make('is_aktif')
                    ->label('Aktif')
                    ->boolean(),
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
