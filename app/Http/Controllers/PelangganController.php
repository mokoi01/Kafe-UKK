<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class PelangganController extends Controller
{
    public function index(Request $request)
    {
        // hapus spasi dan strip supaya "0812 3456" tetap cocok dengan "08123456"
        $cari = str_replace([' ', '-'], '', trim((string) $request->query('cari', '')));

        $pelanggan = User::where('role', 'pelanggan')   // staf tidak ikut tampil
            ->when($cari !== '', fn ($q) => $q->where('nomor_hp', 'like', '%' . $cari . '%'))
            ->orderBy('nama')
            ->limit(50)
            ->get();

        return view('kasir.pelanggan-index', [
            'pelanggan' => $pelanggan,
            'cari'      => $request->query('cari', ''),
        ]);
    }

    public function reset(User $pelanggan)
    {
        // Kasir hanya boleh mereset akun pelanggan, bukan akun staf
        abort_unless($pelanggan->role === 'pelanggan', 404);

        $sementara = 'Senja' . random_int(1000, 9999);

        $pelanggan->update([
            'password'             => $sementara,  // di-hash otomatis oleh cast 'hashed'
            'must_change_password' => true,        // wajib ganti saat login berikutnya
        ]);

        // with() = flash session: hanya hidup 1 request, jadi tampil sekali lalu hilang
        return back()->with('password_sementara', [
            'nama'     => $pelanggan->nama,
            'password' => $sementara,
        ]);
    }
}