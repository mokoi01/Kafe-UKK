<?php

namespace App\Filament\Resources\Reseps\Pages;

use App\Filament\Resources\Reseps\ResepResource;
use App\Services\CatalogCsvImporter;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use InvalidArgumentException;

class ListReseps extends ListRecords
{
    protected static string $resource = ResepResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('importCsv')
                ->label('Impor CSV Resep')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->form([
                    FileUpload::make('file')
                        ->label('File CSV resep')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])
                        ->rules(['extensions:csv'])
                        ->maxSize(5120)
                        ->storeFiles(false)
                        ->required(),
                ])
                ->action(function (array $data, CatalogCsvImporter $importer): void {
                    try {
                        $result = $importer->importResepFile($data['file']->getRealPath());
                    } catch (InvalidArgumentException $exception) {
                        Notification::make()
                            ->title('Impor CSV resep gagal')
                            ->body($exception->getMessage())
                            ->danger()
                            ->send();

                        return;
                    }

                    $body = "{$result['resep']} baris resep diproses; {$result['resep_dilewati']} baris dilewati karena bahan tidak ditemukan.";

                    if ($result['typo_diperbaiki'] !== []) {
                        $body .= ' Nama bahan typo disesuaikan: '.implode(', ', $result['typo_diperbaiki']).'.';
                    }

                    Notification::make()
                        ->title('Impor CSV resep selesai')
                        ->body($body)
                        ->success()
                        ->send();
                }),
        ];
    }
}
