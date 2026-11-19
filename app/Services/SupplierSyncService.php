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
            Log::warning('Supplier price sync is not configured.');

            throw new SupplierUnavailableException;
        }

        try {
            $response = Http::withHeaders(['X-API-Key' => $apiKey])
                ->connectTimeout(3)
                ->timeout(10)
                ->get($url);
        } catch (ConnectionException $exception) {
            Log::warning('Supplier price sync connection failed.', [
                'exception' => $exception::class,
            ]);

            throw new SupplierUnavailableException($exception);
        }

        if (! $response->successful()) {
            Log::warning('Supplier price sync returned an unsuccessful status.', [
                'status' => $response->status(),
            ]);

            throw new SupplierUnavailableException;
        }

        $rows = $this->getPriceRows($response->json());
        $ingredients = Bahan::query()->get(['id', 'kode', 'nama_bahan']);
        $updates = [];
        $unmatched = 0;

        foreach ($rows as $row) {
            $price = $row['harga_terbaru'] ?? $row['harga'] ?? null;
            $updatedAt = $row['diperbarui'] ?? null;

            if (
                ! is_numeric($price)
                || ! is_finite((float) $price)
                || (float) $price < 0
                || ! is_string($updatedAt)
                || trim($updatedAt) === ''
            ) {
                throw new SupplierUnavailableException;
            }

            $code = trim((string) ($row['kode'] ?? ''));
            $name = trim((string) ($row['nama'] ?? $row['nama_bahan'] ?? ''));

            if ($code === '' && $name === '') {
                throw new SupplierUnavailableException;
            }

            $ingredient = $this->findIngredient($ingredients, $code, $name);

            if (! $ingredient) {
                $unmatched++;

                continue;
            }

            try {
                $date = Carbon::parse($updatedAt);
            } catch (InvalidFormatException $exception) {
                throw new SupplierUnavailableException($exception);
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
            throw new SupplierUnavailableException;
        }

        $rows = $payload['data'] ?? $payload['bahan'] ?? $payload;

        if (! is_array($rows) || ! array_is_list($rows)) {
            throw new SupplierUnavailableException;
        }

        foreach ($rows as $row) {
            if (! is_array($row)) {
                throw new SupplierUnavailableException;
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
