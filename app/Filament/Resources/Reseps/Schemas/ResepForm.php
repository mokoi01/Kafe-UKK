<?php

namespace App\Filament\Resources\Reseps\Schemas;

use App\Models\Bahan;
use App\Models\Resep;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;

class ResepForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('menu_id')
                    ->label('Menu')
                    ->relationship('menu', 'nama_menu')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->native(false),
                Select::make('bahan_id')
                    ->label('Bahan')
                    ->relationship('bahan', 'nama_bahan')
                    ->getOptionLabelFromRecordUsing(
                        fn (Bahan $record): string => "{$record->nama_bahan} ({$record->satuan_dasar})"
                    )
                    ->searchable()
                    ->preload()
                    ->required()
                    ->native(false)
                    ->rules(fn (Get $get, ?Resep $record): array => [
                        Rule::unique('resep', 'bahan_id')
                            ->where(fn (Builder $query): Builder => $query->where('menu_id', $get('menu_id')))
                            ->ignore($record?->getKey()),
                    ]),
                TextInput::make('takaran')
                    ->label('Takaran per porsi (satuan dasar)')
                    ->numeric()
                    ->minValue(0.0001)
                    ->step(0.0001)
                    ->required(),
            ]);
    }
}
