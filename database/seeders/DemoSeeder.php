<?php

namespace Database\Seeders;

use App\Models\Bahan;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // $susuUht = Bahan::query()->where('nama_bahan', 'Susu UHT')->first();
        // $susuSegar = Bahan::query()->where('nama_bahan', 'Susu segar')->first();

        // if (! $susuUht && $susuSegar) {
        //     $susuSegar->update(['nama_bahan' => 'Susu UHT']);
        // }

        // $this->call([
        //     StafSeeder::class,
        //     DataDummySeeder::class,
        // ]);

        // User::updateOrCreate(
        //     ['nomor_hp' => '081200000003'],
        //     ['nama' => 'Pelanggan Senja', 'password' => 'password123', 'role' => 'pelanggan']
        // );

        // Bahan::updateOrCreate(
        //     ['nama_bahan' => 'Susu UHT'],
        //     [
        //         'satuan_dasar' => 'ml',
        //         'stok_saat_ini' => 300,
        //         'batas_minimum' => 1000,
        //         'harga_terbaru' => 28,
        //         'tanggal_update_harga' => now(),
        //     ]
        // );
    }
}
