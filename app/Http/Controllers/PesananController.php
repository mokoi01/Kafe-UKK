<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Services\PesananService;
use Illuminate\Http\Request;
use App\Models\Pesanan;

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

    // 7.3: tampilkan daftar pesanan
    public function index()
{
    $semua = Pesanan::with('detail.menu')->orderBy('created_at')->get();
    $perStatus = $semua->groupBy('status');

    // Data lengkap tiap pesanan untuk modal struk, dikunci dengan id pesanan
    $detail = $semua->mapWithKeys(fn ($p) => [$p->id => [
        'nomor'    => $p->nomor_pesanan,
        'meja'     => $p->nomor_meja,
        'status'   => $p->status,
        'metode'   => $p->metode_bayar,
        'tanggal'  => $p->created_at->locale('id')->isoFormat('D MMM YYYY, HH.mm'),
        'item'     => $p->detail->map(fn ($d) => [
            'nama'     => $d->menu->nama_menu,
            'jumlah'   => $d->jumlah,
            'harga'    => (float) $d->harga_satuan,    // harga saat pesanan dibuat (snapshot)
            'subtotal' => (float) $d->subtotal_item,
        ])->values()->all(),
        'subtotal' => (float) $p->subtotal,
        'service'  => (float) $p->service_charge,      // dibaca dari kolom, tidak dihitung ulang
        'pajak'    => (float) $p->pajak,
        'total'    => (float) $p->total_akhir,
    ]]);

    return view('kasir.pesanan-index', [
        'baru'       => $perStatus->get('Baru', collect()),
        'diproses'   => $perStatus->get('Diproses', collect()),
        'selesai'    => $perStatus->get('Selesai', collect())->sortByDesc('created_at'),
        'dibatalkan' => $perStatus->get('Batal', collect())->sortByDesc('updated_at'),
        'detail'     => $detail,
    ]);
}

    // 7.4: ubah status pesanan
    public function ubahStatus(Request $request, Pesanan $pesanan, PesananService $service)
{
    $data = $request->validate([
        'status' => ['required', 'in:Diproses,Selesai'],
    ]);

    // Service yang menolak kalau loncat (mis. Baru langsung Selesai)
    $service->ubahStatus($pesanan->id, $data['status'], $request->user()->id);

    return back()->with('sukses', "Pesanan {$pesanan->nomor_pesanan} sekarang {$data['status']}.");
}

// Batal hanya saat Baru, stok dikembalikan
    public function batal(Request $request, Pesanan $pesanan, PesananService $service)
{
    $service->batalkanPesanan($pesanan->id, $request->user()->id);

    return back()->with('sukses', "Pesanan {$pesanan->nomor_pesanan} dibatalkan dan stok dikembalikan.");
}
}