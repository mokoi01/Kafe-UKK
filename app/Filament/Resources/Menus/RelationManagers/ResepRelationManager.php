<?php

namespace App\Filament\Resources\Menus\RelationManagers;

use App\Models\Bahan;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ResepRelationManager extends RelationManager
{
    protected static string $relationship = 'resep';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('bahan_id')
                    ->label('Bahan')
                    ->relationship('bahan', 'nama_bahan')
                    ->getOptionLabelFromRecordUsing(
                        fn (Bahan $record): string => "{$record->nama_bahan} ({$record->satuan_dasar})"
                    )
                    ->searchable()
                    ->preload()
                    ->required()
                    ->native(false),
                TextInput::make('takaran')
                    ->label('Takaran per porsi (satuan dasar)')
                    ->numeric()
                    ->minValue(0.0001)
                    ->step(0.0001)
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('bahan.nama_bahan')
            ->columns([
                TextColumn::make('bahan.nama_bahan')
                    ->label('Bahan')
                    ->searchable(),
                TextColumn::make('takaran')
                    ->label('Takaran per porsi')
                    ->numeric(decimalPlaces: 4),
                TextColumn::make('bahan.satuan_dasar')
                    ->label('Satuan'),
            ])
            ->filters([])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
