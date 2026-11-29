<?php

namespace App\Services;

use App\Models\Bahan;
use Carbon\Carbon;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SupplierSyncService
{
    /**
     * @return array{updated: int, unmatched: int}
     */
    public function syncPrices(): array
    {
        $url = config('services.supplier.url');
        $apiKey = config('services.supplier.api_key');

        if (blank($url) || blank($apiKey)) {
            Log::warning('Supplier price sync is not configured.', [
                'url_configured' => filled($url),
                'api_key_configured' => filled($apiKey),
            ]);

            throw new SupplierUnavailableException(
                'Konfigurasi API supplier belum lengkap. Pastikan LAYANAN_URL dan LAYANAN_API_KEY sudah diatur.'
            );
        }

        try {
            $response = Http::withHeaders([
                'X-API-Key' => $apiKey,
            ])
                ->connectTimeout(3)
                ->timeout(10)
                ->get($url);
        } catch (ConnectionException $exception) {
            Log::warning('Supplier price sync connection failed.', [
                'exception' => $exception::class,
            ]);

            throw new SupplierUnavailableException(
                'Tidak dapat terhubung ke server supplier. Harga terakhir tetap digunakan.',
                previous: $exception,
            );
        }

        if (! $response->successful()) {
            $status = $response->status();

            Log::warning('Supplier price sync returned an unsuccessful status.', [
                'status' => $status,
            ]);

            $message = match ($status) {
                401, 403 => "API supplier menolak autentikasi (HTTP {$status}). Periksa LAYANAN_API_KEY.",
                404 => 'Endpoint API supplier tidak ditemukan (HTTP 404). Periksa LAYANAN_URL.',
                429 => 'API supplier membatasi permintaan (HTTP 429). Coba lagi nanti.',
                default => $response->serverError()
                    ? "Server supplier sedang bermasalah (HTTP {$status})."
                    : "API supplier mengembalikan HTTP {$status}.",
            };

            throw new SupplierUnavailableException($message);
        }

        $payload = $response->json();

        $rows = $this->getPriceRows($payload);

        // API supplier mengirim tanggal pembaruan dalam format YYYY-MM-DD,
        // tanpa waktu, pada tingkat utama respons.
        $updatedAt = $payload['diperbarui'] ?? null;

        if (! is_string($updatedAt) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $updatedAt)) {
            throw new SupplierUnavailableException(
                'Tanggal pembaruan harga dari supplier tidak valid.'
            );
        }

        try {
            $date = Carbon::createFromFormat('Y-m-d', $updatedAt)->startOfDay();
        } catch (InvalidFormatException $exception) {
            throw new SupplierUnavailableException(
                'Tanggal pembaruan harga dari supplier tidak valid.',
                previous: $exception,
            );
        }

        $ingredients = Bahan::query()->get([
            'id',
            'kode',
            'nama_bahan',
        ]);

        $updates = [];
        $unmatched = 0;

        foreach ($rows as $row) {
            // Membaca format harga dari API supplier.
            $price = $row['harga_per_satuan']
                ?? $row['harga_terbaru']
                ?? $row['harga']
                ?? null;

            if (
                ! is_numeric($price)
                || ! is_finite((float) $price)
                || (float) $price < 0
            ) {
                throw new SupplierUnavailableException(
                    'Data harga supplier tidak valid.'
                );
            }

            $code = trim((string) ($row['kode'] ?? ''));
            $name = trim((string) ($row['nama'] ?? $row['nama_bahan'] ?? ''));

            if ($code === '' && $name === '') {
                throw new SupplierUnavailableException(
                    'Data supplier harus memiliki kode atau nama bahan.'
                );
            }

            $ingredient = $this->findIngredient(
                $ingredients,
                $code,
                $name
            );

            if (! $ingredient) {
                $unmatched++;

                continue;
            }

            $updates[$ingredient->getKey()] = [
                'harga_terbaru' => $price,
                'tanggal_update_harga' => $date,
            ];
        }

        DB::transaction(function () use ($ingredients, $updates): void {
            foreach ($updates as $ingredientId => $attributes) {
                $ingredient = $ingredients->firstWhere('id', $ingredientId);

                $ingredient->update($attributes);
            }
        });

        return [
            'updated' => count($updates),
            'unmatched' => $unmatched,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getPriceRows(mixed $payload): array
    {
        if (! is_array($payload)) {
            throw new SupplierUnavailableException('Format respons API supplier tidak valid.');
        }

        $rows = $payload['data'] ?? $payload['bahan'] ?? $payload;

        if (! is_array($rows) || ! array_is_list($rows)) {
            throw new SupplierUnavailableException('Respons API supplier tidak berisi daftar bahan yang valid.');
        }

        foreach ($rows as $row) {
            if (! is_array($row)) {
                throw new SupplierUnavailableException('Respons API supplier berisi data bahan yang tidak valid.');
            }
        }

        return $rows;
    }

    /**
     * @param  Collection<int, Bahan>  $ingredients
     */
    private function findIngredient(Collection $ingredients, string $code, string $name): ?Bahan
    {
        if ($code !== '') {
            $ingredient = $ingredients->first(
                fn (Bahan $ingredient): bool => $ingredient->kode === $code
            );

            if ($ingredient) {
                return $ingredient;
            }
        }

        if ($name === '') {
            return null;
        }

        $normalizedName = Str::lower(trim($name));

        return $ingredients->first(
            fn (Bahan $ingredient): bool => Str::lower(trim($ingredient->nama_bahan)) === $normalizedName
        );
    }
}
