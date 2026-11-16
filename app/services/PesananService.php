<?php

namespace App\Services;

use App\Models\Bahan;
use App\Models\DetailPesanan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PesananService
{
    private const SERVICE = 0.05; // 5% dari subtotal
    private const PAJAK   = 0.10; // 10% dari (subtotal + service)

    private const ALUR_STATUS = [
        'Baru'     => 'Diproses',
        'Diproses' => 'Selesai',
    ];

    public function hitungBiaya(float $subtotal): array
    {
        $service = round($subtotal * self::SERVICE, 2);
        $pajak   = round(($subtotal + $service) * self::PAJAK, 2);

        return [
            'subtotal'       => $subtotal,
            'service_charge' => $service,
            'pajak'          => $pajak,
            'total_akhir'    => round($subtotal + $service + $pajak, 2),
        ];
    }

    // Wrapper untuk tes tinker (6.4)
    public function validasiStokGabungan(array $items): array
    {
        $jumlahPerMenu = $this->gabungkanItem($items);
        $menus         = $this->ambilMenuValid($jumlahPerMenu);
        $kebutuhan     = $this->hitungKebutuhanBahan($menus, $jumlahPerMenu);

        $this->cekStok($kebutuhan);

        return $kebutuhan;
    }

    // 6.5
    public function buatPesanan(
        array $items,
        int $nomorMeja,
        string $metodeBayar,
        ?int $kasirId = null,
        ?int $pelangganId = null
    ): Pesanan {
        return DB::transaction(function () use ($items, $nomorMeja, $metodeBayar, $kasirId, $pelangganId) {

            // 1. Validasi dasar
            if ($nomorMeja < 1 || $nomorMeja > 10) {
                $this->tolak('nomor_meja', 'Nomor meja harus 1 sampai 10.');
            }
            if (! in_array($metodeBayar, ['Tunai', 'QRIS'], true)) {
                $this->tolak('metode_bayar', 'Metode bayar harus Tunai atau QRIS.');
            }

            // 2. Pelanggan hanya boleh punya 1 pesanan Baru (butir 13)
            if ($pelangganId) {
                User::whereKey($pelangganId)->lockForUpdate()->firstOrFail();

                $adaBaru = Pesanan::where('pelanggan_id', $pelangganId)
                    ->where('status', 'Baru')->exists();

                if ($adaBaru) {
                    $this->tolak('pesanan', 'Anda masih punya pesanan berstatus Baru.');
                }
            }

            // 3. Menu valid, kebutuhan gabungan, cek stok (butir 3 dan 4)
            $jumlahPerMenu = $this->gabungkanItem($items);
            $menus         = $this->ambilMenuValid($jumlahPerMenu);
            $kebutuhan     = $this->hitungKebutuhanBahan($menus, $jumlahPerMenu);
            $bahanList     = $this->cekStok($kebutuhan);

            // 4. Subtotal dari harga jual saat ini
            $subtotal = 0;
            foreach ($jumlahPerMenu as $menuId => $jumlah) {
                $subtotal += (float) $menus[$menuId]->harga_jual * $jumlah;
            }
            $biaya = $this->hitungBiaya($subtotal);

            // 5. Simpan pesanan
            $pesanan = Pesanan::create([
                'nomor_pesanan' => 'PSN-' . now()->format('ymdHis') . '-' . random_int(1000, 9999),
                'nomor_meja'    => $nomorMeja,
                'pelanggan_id'  => $pelangganId,
                'kasir_id'      => $kasirId,
                'status'        => 'Baru',
                'metode_bayar'  => $metodeBayar,
                ...$biaya,
            ]);

            // 6. Simpan detail dengan snapshot harga (butir 7)
            foreach ($jumlahPerMenu as $menuId => $jumlah) {
                $harga = (float) $menus[$menuId]->harga_jual;

                DetailPesanan::create([
                    'pesanan_id'    => $pesanan->id,
                    'menu_id'       => $menuId,
                    'jumlah'        => $jumlah,
                    'harga_satuan'  => $harga,
                    'subtotal_item' => $harga * $jumlah,
                ]);
            }

            // 7. Kurangi stok (status Habis dihitung dinamis dari stok)
            foreach ($kebutuhan as $bahanId => $perlu) {
                if (! $bahanList[$bahanId]->kurangiStok($perlu)) {
                    $this->tolak('stok', 'Stok berubah saat diproses, coba lagi.');
                }
            }

            return $pesanan->load('detail');
        });
    }

    // 6.6: ubah status, hanya satu langkah ke depan
    public function ubahStatus(int $pesananId, string $statusBaru, int $kasirId): Pesanan
    {
        return DB::transaction(function () use ($pesananId, $statusBaru, $kasirId) {
            $pesanan = Pesanan::lockForUpdate()->findOrFail($pesananId);

            $berikutnya = self::ALUR_STATUS[$pesanan->status] ?? null;

            if ($berikutnya === null || $statusBaru !== $berikutnya) {
                $this->tolak('status', "Status {$pesanan->status} tidak bisa diubah ke {$statusBaru}.");
            }

            $pesanan->update(['status' => $statusBaru, 'kasir_id' => $kasirId]);

            return $pesanan;
        });
    }

    // 6.6: batal hanya saat Baru, stok kembali
    public function batalkanPesanan(int $pesananId, int $kasirId): Pesanan
    {
        return DB::transaction(function () use ($pesananId, $kasirId) {
            $pesanan = Pesanan::with('detail.menu.resep')->lockForUpdate()->findOrFail($pesananId);

            if ($pesanan->status !== 'Baru') {
                $this->tolak('status', 'Pesanan hanya bisa dibatalkan saat berstatus Baru.');
            }

            $kembali = [];
            foreach ($pesanan->detail as $d) {
                foreach ($d->menu->resep as $r) {
                    $kembali[$r->bahan_id] = ($kembali[$r->bahan_id] ?? 0) + (float) $r->takaran * $d->jumlah;
                }
            }

            ksort($kembali);
            $bahanList = Bahan::whereIn('id', array_keys($kembali))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($kembali as $bahanId => $jumlah) {
                $bahanList[$bahanId]->tambahStok(round($jumlah, 2));
            }

            $pesanan->update(['status' => 'Batal', 'kasir_id' => $kasirId]);

            return $pesanan;
        });
    }

    /** Kunci baris bahan lalu cek stok. Harus dipanggil di dalam transaksi. */
    private function cekStok(array $kebutuhan)
    {
        ksort($kebutuhan);

        $bahanList = Bahan::whereIn('id', array_keys($kebutuhan))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $kurang = [];
        foreach ($kebutuhan as $bahanId => $perlu) {
            $bahan = $bahanList[$bahanId];
            if ((float) $bahan->stok_saat_ini < $perlu) {
                $kurang[] = "{$bahan->nama_bahan}: dibutuhkan {$perlu} {$bahan->satuan_dasar}, tersedia " . (float) $bahan->stok_saat_ini;
            }
        }

        if ($kurang) {
            $this->tolak('stok', $kurang);
        }

        return $bahanList;
    }

    private function gabungkanItem(array $items): array
    {
        $hasil = [];

        foreach ($items as $item) {
            $jumlah = (int) ($item['jumlah'] ?? 0);

            if ($jumlah < 1) {
                $this->tolak('items', 'Jumlah porsi minimal 1.');
            }

            $id = (int) ($item['menu_id'] ?? 0);
            $hasil[$id] = ($hasil[$id] ?? 0) + $jumlah;
        }

        if (! $hasil) {
            $this->tolak('items', 'Pesanan harus berisi minimal satu menu.');
        }

        return $hasil;
    }

    private function ambilMenuValid(array $jumlahPerMenu)
    {
        $menus = Menu::with('resep')->whereIn('id', array_keys($jumlahPerMenu))->get()->keyBy('id');

        foreach (array_keys($jumlahPerMenu) as $id) {
            $menu = $menus->get($id);

            if (! $menu || ! $menu->is_aktif) {
                $this->tolak('items', 'Ada menu yang tidak aktif atau tidak ditemukan.');
            }

            if ($menu->resep->isEmpty()) {
                $this->tolak('items', "Menu {$menu->nama_menu} belum punya resep.");
            }
        }

        return $menus;
    }

    private function hitungKebutuhanBahan($menus, array $jumlahPerMenu): array
    {
        $kebutuhan = [];

        foreach ($jumlahPerMenu as $menuId => $jumlah) {
            foreach ($menus[$menuId]->resep as $r) {
                $tambah = (float) $r->takaran * $jumlah;
                $kebutuhan[$r->bahan_id] = round(($kebutuhan[$r->bahan_id] ?? 0) + $tambah, 2);
            }
        }

        return $kebutuhan;
    }

    private function tolak(string $kolom, string|array $pesan): never
    {
        throw ValidationException::withMessages([$kolom => (array) $pesan]);
    }
}