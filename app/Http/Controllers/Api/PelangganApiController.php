<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\User;
use App\Services\PesananService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PelangganApiController extends Controller
{
    // 1. Registrasi Pelanggan (No HP unik, Password min 8 karakter)
    public function register(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'nomor_hp' => 'required|string|min:10|max:20|unique:users,nomor_hp',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'nama' => $validated['nama'],
            'nomor_hp' => $validated['nomor_hp'],
            'password' => Hash::make($validated['password']),
            'role' => 'pelanggan',
            'must_change_password' => false,
        ]);

        $token = $user->createToken('ionic-pelanggan')->plainTextToken;

        return response()->json([
            'message' => 'Registrasi berhasil',
            'token' => $token,
            'user' => $user,
        ], 201);
    }

    // 2. Login Pelanggan (Hanya role pelanggan yang boleh masuk APK)
    public function login(Request $request)
    {
        $request->validate([
            'nomor_hp' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::where('nomor_hp', $request->nomor_hp)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'nomor_hp' => ['Nomor HP atau password salah.'],
            ]);
        }

        if ($user->role !== 'pelanggan') {
            return response()->json([
                'message' => 'Akses ditolak. Akun staf hanya dapat login melalui Web.',
            ], 403);
        }

        $token = $user->createToken('ionic-pelanggan')->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil',
            'token' => $token,
            'user' => $user,
        ]);
    }

    // 3. Katalog Menu Aktif (Tanpa HPP/Margin, hanya info jual & ketersediaan)
    public function daftarMenu()
    {
        $menus = Menu::where('is_aktif', true)
            ->select('id', 'kode', 'nama_menu', 'kategori', 'gambar', 'harga_jual', 'status_ketersediaan')
            ->orderBy('kategori')
            ->orderBy('nama_menu')
            ->get();

        return response()->json(['data' => $menus]);
    }

    // 4. Buat Pesanan Baru (Validasi maks 1 pesanan 'Baru' & stok gabungan via PesananService)
    public function buatPesanan(Request $request, PesananService $pesananService)
    {
        $user = $request->user();
        if ($user->role !== 'pelanggan') {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'nomor_meja' => 'required|integer|min:1|max:10',
            'metode_bayar' => 'required|in:Tunai,QRIS',
            'items' => 'required|array|min:1',
            'items.*.menu_id' => 'required|exists:menu,id',
            'items.*.jumlah' => 'required|integer|min:1',
        ]);

        // Aturan bisnis: Pelanggan maksimal punya 1 pesanan berstatus 'Baru'
        $punyaPesananBaru = Pesanan::where('pelanggan_id', $user->id)
            ->where('status', 'Baru')
            ->exists();

        if ($punyaPesananBaru) {
            return response()->json([
                'message' => 'Anda masih memiliki pesanan berstatus Baru. Tunggu diproses kasir sebelum memesan lagi.',
            ], 422);
        }

        try {
            // Sesuaikan pemanggilan method ini dengan nama method di PesananService milikmu
            $pesanan = $pesananService->buatPesanan([
                'pelanggan_id' => $user->id,
                'nomor_meja' => $validated['nomor_meja'],
                'metode_bayar' => $validated['metode_bayar'],
                'items' => $validated['items'],
            ]);

            return response()->json([
                'message' => 'Pesanan berhasil dibuat',
                'data' => $pesanan->load('detailPesanan.menu'),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    // 5. Riwayat & Pantau Status / Struk Pesanan Pelanggan Sendiri
    public function riwayatPesanan(Request $request)
    {
        $pesanan = Pesanan::with('detailPesanan.menu:id,nama_menu')
            ->where('pelanggan_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json(['data' => $pesanan]);
    }

    // 6. Ganti Password Mandiri (Jika wajib ganti password setelah direset kasir)
    public function gantiPassword(Request $request)
    {
        $request->validate([
            'password_baru' => 'required|string|min:8|confirmed',
        ]);

        $user = $request->user();
        $user->update([
            'password' => Hash::make($request->password_baru),
            'must_change_password' => false,
        ]);

        return response()->json(['message' => 'Password berhasil diperbarui']);
    }

    // 7. Logout
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logout berhasil']);
    }
}