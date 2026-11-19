<?php

namespace App\Filament\Resources\StokMasuks\Schemas;

use App\Models\Bahan;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class StokMasukForm
{
    public static function configure(Schema $schema): Schema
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
                    ->required(),
                DatePicker::make('tanggal')
                    ->default(now())
                    ->required(),
                TextInput::make('jumlah')
                    ->label('Jumlah masuk (satuan dasar bahan)')
                    ->numeric()
                    ->minValue(0.01)
                    ->step(0.01)
                    ->rules(['decimal:0,2'])
                    ->required(),
                Textarea::make('catatan')
                    ->maxLength(255)
                    ->columnSpanFull(),
            ]);
    }
}
