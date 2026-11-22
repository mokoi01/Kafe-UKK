<?php

namespace App\Services;

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Resep;
use Carbon\Carbon;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

class CatalogCsvImporter
{
    public function importBahanFile(string $path): int
    {
        return DB::transaction(fn (): int => $this->importBahan($this->readCsv($path)));
    }

    public function importMenuFile(string $path): int
    {
        return DB::transaction(fn (): int => $this->importMenu($this->readCsv($path)));
    }

    /**
     * @return array{resep: int, resep_dilewati: int, typo_diperbaiki: array<int, string>}
     */
    public function importResepFile(string $path): array
    {
        return DB::transaction(function () use ($path): array {
            [$imported, $skipped, $correctedNames] = $this->importResep($this->readCsv($path));

            return [
                'resep' => $imported,
                'resep_dilewati' => $skipped,
                'typo_diperbaiki' => $correctedNames,
            ];
        });
    }

    /**
     * @return array{bahan: int, menu: int, resep: int, resep_dilewati: int, typo_diperbaiki: array<int, string>}
     */
    public function importDirectory(string $directory): array
    {
        $paths = [
            'bahan' => $directory.DIRECTORY_SEPARATOR.'bahan.csv',
            'menu' => $directory.DIRECTORY_SEPARATOR.'menu.csv',
            'resep' => $directory.DIRECTORY_SEPARATOR.'resep.csv',
        ];

        foreach ($paths as $path) {
            if (! is_file($path) || ! is_readable($path)) {
                throw new InvalidArgumentException("File CSV tidak ditemukan atau tidak dapat dibaca: {$path}");
            }
        }

        $rows = [
            'bahan' => $this->readCsv($paths['bahan']),
            'menu' => $this->readCsv($paths['menu']),
            'resep' => $this->readCsv($paths['resep']),
        ];

        return DB::transaction(function () use ($rows): array {
            $bahanCount = $this->importBahan($rows['bahan']);
            $menuCount = $this->importMenu($rows['menu']);
            [$resepCount, $skippedRecipes, $correctedNames] = $this->importResep($rows['resep']);

            return [
                'bahan' => $bahanCount,
                'menu' => $menuCount,
                'resep' => $resepCount,
                'resep_dilewati' => $skippedRecipes,
                'typo_diperbaiki' => $correctedNames,
            ];
        });
    }

    /**
     * @return array<int, array<string, string|int>>
     */
    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new InvalidArgumentException("File CSV tidak dapat dibuka: {$path}");
        }

        try {
            $header = fgetcsv($handle);

            if ($header === false || $header === [null]) {
                throw new InvalidArgumentException("File CSV kosong: {$path}");
            }

            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]) ?? (string) $header[0];
            $header = array_map(fn ($column): string => Str::slug(trim((string) $column), '_'), $header);

            if (count(array_unique($header)) !== count($header)) {
                throw new InvalidArgumentException("Header CSV duplikat: {$path}");
            }

            $rows = [];
            $line = 1;

            while (($values = fgetcsv($handle)) !== false) {
                $line++;

                if ($values === [null] || count(array_filter($values, fn ($value): bool => trim((string) $value) !== '')) === 0) {
                    continue;
                }

                if (count($values) !== count($header)) {
                    throw new InvalidArgumentException("Jumlah kolom tidak sesuai pada {$path}, baris {$line}.");
                }

                $rows[] = [...array_combine($header, array_map(fn ($value): string => trim((string) $value), $values)), '_line' => $line];
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  array<int, array<string, string|int>>  $rows
     */
    private function importBahan(array $rows): int
    {
        foreach ($rows as $row) {
            $name = $this->requiredValue($row, ['nama_bahan', 'nama'], 'nama bahan');
            $unit = $this->normalizeUnit($this->requiredValue($row, ['satuan_dasar', 'satuan', 'unit'], 'satuan'));
            $stockColumns = ['stok_saat_ini', 'stok_awal', 'stok', 'jumlah'];
            $stockValue = $this->value($row, $stockColumns);
            $stock = $stockValue === '' ? null : $this->numberValue($row, $stockColumns, 'stok');
            $price = $this->numberValue($row, ['harga_terbaru', 'harga_per_satuan', 'harga'], 'harga');
            $code = $this->value($row, ['kode']);

            if (($stock !== null && $stock < 0) || $price < 0) {
                throw $this->invalidRow($row, 'Stok dan harga bahan tidak boleh negatif.');
            }

            $existing = filled($code) ? Bahan::query()->where('kode', $code)->first() : null;
            $existing ??= Bahan::query()->where('nama_bahan', $name)->first();
            $identity = $existing
                ? ['id' => $existing->getKey()]
                : (filled($code) ? ['kode' => $code] : ['nama_bahan' => $name]);

            Bahan::updateOrCreate($identity, [
                'kode' => filled($code) ? $code : $existing?->kode,
                'nama_bahan' => $name,
                'satuan_dasar' => $unit['base'],
                'stok_saat_ini' => $stock === null
                    ? (float) ($existing?->stok_saat_ini ?? 0)
                    : round($stock * $unit['factor'], 4),
                'batas_minimum' => 0,
                'harga_terbaru' => round($price / $unit['factor'], 4),
                'tanggal_update_harga' => $this->updatedAt($row),
            ]);
        }

        return count($rows);
    }

    /**
     * @param  array<int, array<string, string|int>>  $rows
     */
    private function importMenu(array $rows): int
    {
        foreach ($rows as $row) {
            $name = $this->requiredValue($row, ['nama_menu', 'nama'], 'nama menu');
            $price = $this->numberValue($row, ['harga_jual', 'harga'], 'harga jual');
            $code = $this->value($row, ['kode']);

            if ($price < 0) {
                throw $this->invalidRow($row, 'Harga jual tidak boleh negatif.');
            }

            $existing = filled($code) ? Menu::query()->where('kode', $code)->first() : null;
            $existing ??= Menu::query()->where('nama_menu', $name)->first();
            $identity = $existing
                ? ['id' => $existing->getKey()]
                : (filled($code) ? ['kode' => $code] : ['nama_menu' => $name]);

            Menu::updateOrCreate($identity, [
                'kode' => filled($code) ? $code : $existing?->kode,
                'nama_menu' => $name,
                'kategori' => $this->value($row, ['kategori']) ?: null,
                'harga_jual' => $price,
                'is_aktif' => $this->activeValue($this->value($row, ['is_aktif', 'status'])),
            ]);
        }

        return count($rows);
    }

    /**
     * @param  array<int, array<string, string|int>>  $rows
     * @return array{int, int, array<int, string>}
     */
    private function importResep(array $rows): array
    {
        $bahanList = Bahan::query()->get(['id', 'kode', 'nama_bahan', 'satuan_dasar']);
        $menuList = Menu::query()->get(['id', 'kode', 'nama_menu']);
        $imported = 0;
        $skipped = 0;
        $correctedNames = [];

        foreach ($rows as $row) {
            $menu = $this->findMenu($menuList, $this->value($row, ['kode_menu']), $this->value($row, ['nama_menu', 'menu']));

            if (! $menu) {
                throw $this->invalidRow($row, 'Menu resep tidak ditemukan berdasarkan kode atau nama.');
            }

            $ingredientName = $this->value($row, ['nama_bahan', 'bahan']);
            $ingredient = $this->findBahan($bahanList, $this->value($row, ['kode_bahan']), $ingredientName);

            if (! $ingredient) {
                $skipped++;

                continue;
            }

            if ($ingredientName !== '' && $this->normalizeName($ingredientName) !== $this->normalizeName($ingredient->nama_bahan)) {
                $correctedNames[] = "{$ingredientName} => {$ingredient->nama_bahan}";
            }

            $amount = $this->numberValue($row, ['takaran', 'jumlah'], 'takaran');
            $unitName = $this->value($row, ['satuan', 'unit']) ?: $ingredient->satuan_dasar;
            $unit = $this->normalizeUnit($unitName);

            if ($amount <= 0 || $unit['base'] !== $ingredient->satuan_dasar) {
                throw $this->invalidRow($row, 'Takaran harus positif dan satuannya harus sesuai dengan satuan dasar bahan.');
            }

            Resep::updateOrCreate(
                ['menu_id' => $menu->getKey(), 'bahan_id' => $ingredient->getKey()],
                ['takaran' => round($amount * $unit['factor'], 4)]
            );

            $imported++;
        }

        return [$imported, $skipped, array_values(array_unique($correctedNames))];
    }

    /**
     * @param  Collection<int, Menu>  $menus
     */
    private function findMenu(Collection $menus, string $code, string $name): ?Menu
    {
        if (filled($code) && ($menu = $menus->firstWhere('kode', $code))) {
            return $menu;
        }

        $normalizedName = $this->normalizeName($name);

        return $menus->first(fn (Menu $menu): bool => $this->normalizeName($menu->nama_menu) === $normalizedName);
    }

    /**
     * @param  Collection<int, Bahan>  $bahanList
     */
    private function findBahan(Collection $bahanList, string $code, string $name): ?Bahan
    {
        if (filled($code) && ($bahan = $bahanList->firstWhere('kode', $code))) {
            return $bahan;
        }

        $normalizedName = $this->normalizeName($name);

        if ($normalizedName === '') {
            return null;
        }

        $exactMatch = $bahanList->first(
            fn (Bahan $bahan): bool => $this->normalizeName($bahan->nama_bahan) === $normalizedName
        );

        if ($exactMatch) {
            return $exactMatch;
        }

        $possibleMatches = $bahanList->filter(
            fn (Bahan $bahan): bool => levenshtein($normalizedName, $this->normalizeName($bahan->nama_bahan)) === 1
        );

        return $possibleMatches->count() === 1 ? $possibleMatches->first() : null;
    }

    /**
     * @return array{base: string, factor: int}
     */
    private function normalizeUnit(string $unit): array
    {
        return match (Str::lower(trim($unit))) {
            'kg' => ['base' => 'g', 'factor' => 1000],
            'liter', 'l' => ['base' => 'ml', 'factor' => 1000],
            'g' => ['base' => 'g', 'factor' => 1],
            'ml' => ['base' => 'ml', 'factor' => 1],
            'pcs' => ['base' => 'pcs', 'factor' => 1],
            default => throw new InvalidArgumentException("Satuan CSV tidak didukung: {$unit}"),
        };
    }

    /**
     * @param  array<string, string|int>  $row
     * @param  array<int, string>  $columns
     */
    private function requiredValue(array $row, array $columns, string $label): string
    {
        $value = $this->value($row, $columns);

        if ($value === '') {
            throw $this->invalidRow($row, "Kolom {$label} wajib diisi.");
        }

        return $value;
    }

    /**
     * @param  array<string, string|int>  $row
     * @param  array<int, string>  $columns
     */
    private function numberValue(array $row, array $columns, string $label): float
    {
        $value = str_replace(',', '.', $this->requiredValue($row, $columns, $label));

        if (! is_numeric($value)) {
            throw $this->invalidRow($row, "Kolom {$label} harus berupa angka.");
        }

        return (float) $value;
    }

    /**
     * @param  array<string, string|int>  $row
     * @param  array<int, string>  $columns
     */
    private function value(array $row, array $columns): string
    {
        foreach ($columns as $column) {
            $value = trim((string) ($row[$column] ?? ''));

            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    private function activeValue(string $value): bool
    {
        return match (Str::lower(trim($value))) {
            '', '1', 'true', 'ya', 'aktif', 'active' => true,
            '0', 'false', 'tidak', 'nonaktif', 'inactive' => false,
            default => throw new InvalidArgumentException("Status aktif menu tidak valid: {$value}"),
        };
    }

    /**
     * @param  array<string, string|int>  $row
     */
    private function updatedAt(array $row): Carbon
    {
        $value = $this->value($row, ['tanggal_update_harga', 'diperbarui']);

        if ($value === '') {
            return now();
        }

        try {
            return Carbon::parse($value);
        } catch (InvalidFormatException $exception) {
            throw $this->invalidRow($row, 'Tanggal pembaruan harga tidak valid.', $exception);
        }
    }

    private function normalizeName(string $name): string
    {
        return preg_replace('/[^a-z0-9]/', '', Str::ascii(Str::lower(trim($name)))) ?? '';
    }

    /**
     * @param  array<string, string|int>  $row
     */
    private function invalidRow(array $row, string $message, ?Throwable $previous = null): InvalidArgumentException
    {
        return new InvalidArgumentException("Baris {$row['_line']}: {$message}", previous: $previous);
    }
}
