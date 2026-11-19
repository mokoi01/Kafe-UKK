<?php

namespace App\Console\Commands;

use App\Services\CatalogCsvImporter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use InvalidArgumentException;

#[Signature('kafe:import-csv {directory=database/seeders/csv : Folder berisi bahan.csv, menu.csv, dan resep.csv}')]
#[Description('Impor data bahan, menu, dan resep dari file CSV secara idempoten')]
class ImportCafeCsv extends Command
{
    public function handle(CatalogCsvImporter $importer): int
    {
        $directory = (string) $this->argument('directory');
        $resolvedDirectory = realpath($directory) ?: realpath(base_path($directory));

        if ($resolvedDirectory === false || ! is_dir($resolvedDirectory)) {
            $this->error("Direktori CSV tidak ditemukan: {$directory}");

            return self::FAILURE;
        }

        try {
            $result = $importer->importDirectory($resolvedDirectory);
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Bahan: {$result['bahan']}, menu: {$result['menu']}, resep: {$result['resep']}.");
        $this->line("Baris resep dilewati karena bahan tidak terdaftar: {$result['resep_dilewati']}.");

        foreach ($result['typo_diperbaiki'] as $correctedName) {
            $this->warn("Nama bahan resep disesuaikan: {$correctedName}");
        }

        return self::SUCCESS;
    }
}
