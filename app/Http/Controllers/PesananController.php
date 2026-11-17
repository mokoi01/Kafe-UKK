<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Services\PesananService;
use Illuminate\Http\Request;

class PesananController extends Controller
{
    // 7.1: tampilkan halaman
    public function buat()
    {
        $menus = Menu::with('resep.bahan')
            ->where('is_aktif', true)
            ->orderBy('kategori')
            ->orderBy('nama_menu')
            ->get();

        return view('kasir.pesanan-buat', ['menus' => $menus]);
    }

    // 7.2: simpan pesanan
    public function simpan(Request $request, PesananService $service)
    {
        $data = $request->validate(
            [
                'nomor_meja'   => ['required', 'integer', 'between:1,10'],
                'metode_bayar' => ['required', 'in:Tunai,QRIS'],
                'jumlah'       => ['required', 'array'],
                'jumlah.*'     => ['nullable', 'integer', 'min:0'],
            ],
            [
                'nomor_meja.required'   => 'Nomor meja wajib dipilih.',
                'nomor_meja.between'    => 'Nomor meja harus 1 sampai 10.',
                'metode_bayar.required' => 'Metode bayar wajib dipilih.',
            ]
        );

        $items = collect($data['jumlah'])
            ->filter(fn ($jumlah) => (int) $jumlah > 0)
            ->map(fn ($jumlah, $menuId) => ['menu_id' => (int) $menuId, 'jumlah' => (int) $jumlah])
            ->values()
            ->all();

        $pesanan = $service->buatPesanan(
            $items,
            (int) $data['nomor_meja'],
            $data['metode_bayar'],
            $request->user()->id
        );

        return redirect()
            ->route('kasir.pesanan.buat')
            ->with('sukses', "Pesanan {$pesanan->nomor_pesanan} dibuat. Total Rp" . number_format($pesanan->total_akhir, 0, ',', '.'));
    }
}