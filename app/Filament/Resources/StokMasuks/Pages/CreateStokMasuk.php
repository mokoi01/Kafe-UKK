<?php

namespace App\Filament\Resources\StokMasuks\Pages;

use App\Filament\Resources\StokMasuks\StokMasukResource;
use App\Models\Bahan;
use App\Models\StokMasuk;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateStokMasuk extends CreateRecord
{
    protected static string $resource = StokMasukResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): StokMasuk {
            $bahan = Bahan::query()
                ->lockForUpdate()
                ->findOrFail($data['bahan_id']);

            $stokMasuk = StokMasuk::create([
                'bahan_id' => $bahan->getKey(),
                'user_id' => auth()->id(),
                'tanggal' => $data['tanggal'],
                'jumlah' => $data['jumlah'],
                'catatan' => $data['catatan'] ?? null,
            ]);

            $bahan->increment('stok_saat_ini', (float) $data['jumlah']);

            return $stokMasuk;
        });
    }
}
