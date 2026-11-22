<?php

namespace Database\Seeders;

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Resep;
use Illuminate\Database\Seeder;

class DataDummySeeder extends Seeder
{
    public function run(): void
    {
        // nama, satuan dasar, stok, batas minimum, harga per satuan dasar
        // $bahan = [
        //     ['Biji kopi', 'g', 3000, 500, 210],
        //     ['Susu UHT', 'ml', 5000, 1000, 28],
        //     ['Gelas', 'pcs', 100, 20, 500],
        //     ['Tutup gelas', 'pcs', 100, 20, 200],
        //     ['Sirup karamel', 'ml', 1000, 200, 95],
        //     ['Bubuk matcha', 'g', 400, 100, 380],
        // ];

        // foreach ($bahan as [$nama, $satuan, $stok, $batas, $harga]) {
        //     Bahan::updateOrCreate(
        //         ['nama_bahan' => $nama],
        //         [
        //             'satuan_dasar' => $satuan,
        //             'stok_saat_ini' => $stok,
        //             'batas_minimum' => $batas,
        //             'harga_terbaru' => $harga,
        //             'tanggal_update_harga' => now(),
        //         ]
        //     );
        // }

        // // nama menu, kategori, harga jual, resep (bahan, takaran)
        // $menu = [
        //     ['Americano', 'Kopi', 19000, [['Biji kopi', 18], ['Gelas', 1], ['Tutup gelas', 1]]],
        //     ['Latte', 'Kopi', 28000, [['Biji kopi', 18], ['Susu UHT', 150], ['Gelas', 1], ['Tutup gelas', 1]]],
        //     ['Caramel Latte', 'Kopi', 30000, [['Biji kopi', 18], ['Susu UHT', 150], ['Sirup karamel', 20], ['Gelas', 1], ['Tutup gelas', 1]]],
        //     ['Matcha Latte', 'Non Kopi', 26000, [['Bubuk matcha', 10], ['Susu UHT', 150], ['Gelas', 1], ['Tutup gelas', 1]]],
        // ];

        // foreach ($menu as [$nama, $kategori, $harga, $resep]) {
        //     $m = Menu::updateOrCreate(
        //         ['nama_menu' => $nama],
        //         ['kategori' => $kategori, 'harga_jual' => $harga, 'is_aktif' => true]
        //     );

        //     foreach ($resep as [$namaBahan, $takaran]) {
        //         Resep::updateOrCreate(
        //             ['menu_id' => $m->id, 'bahan_id' => Bahan::where('nama_bahan', $namaBahan)->value('id')],
        //             ['takaran' => $takaran]
        //         );
        //     }
        // }
    }
}
