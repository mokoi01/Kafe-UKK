<?php

namespace App\Filament\Resources\Bahans\Pages;

use App\Filament\Resources\Bahans\BahanResource;
use App\Services\CatalogCsvImporter;
use App\Services\SupplierSyncService;
use App\Services\SupplierUnavailableException;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use InvalidArgumentException;

class ListBahans extends ListRecords
{
    protected static string $resource = BahanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('importCsv')
                ->label('Impor CSV Bahan')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->form([
                    FileUpload::make('file')
                        ->label('File CSV bahan')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])
                        ->rules(['extensions:csv'])
                        ->maxSize(5120)
                        ->storeFiles(false)
                        ->required(),
                ])
                ->action(function (array $data, CatalogCsvImporter $importer): void {
                    try {
                        $count = $importer->importBahanFile($data['file']->getRealPath());
                    } catch (InvalidArgumentException $exception) {
                        Notification::make()
                            ->title('Impor CSV bahan gagal')
                            ->body($exception->getMessage())
                            ->danger()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title('Impor CSV bahan berhasil')
                        ->body("{$count} baris bahan berhasil diproses.")
                        ->success()
                        ->send();
                }),
            Action::make('syncSupplierPrices')
                ->label('Sinkronisasi Harga Supplier')
                ->icon(Heroicon::OutlinedArrowPath)
                ->action(function (SupplierSyncService $supplierSyncService): void {
                    try {
                        $result = $supplierSyncService->syncPrices();
                    } catch (SupplierUnavailableException $exception) {
                        Notification::make()
                            ->title('Layanan supplier sedang tidak tersedia')
                            ->body($exception->getMessage().' Harga dan tanggal pembaruan terakhir tetap digunakan.')
                            ->warning()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title('Sinkronisasi harga supplier berhasil')
                        ->body("{$result['updated']} harga bahan diperbarui; {$result['unmatched']} bahan supplier tidak cocok.")
                        ->success()
                        ->send();
                }),
        ];
    }
}
