<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function tampilLogin()
    {
        return view('kasir.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'nomor_hp' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $berhasil = Auth::attempt([
            'nomor_hp' => $data['nomor_hp'],
            'password' => $data['password'],
            'role' => 'kasir',
        ]);

        if ($berhasil) {
            $request->session()->regenerate();
            return redirect()->intended(route('kasir.beranda'));
        }

        return back()
            ->withErrors(['nomor_hp' => 'Nomor HP atau password salah.'])
            ->onlyInput('nomor_hp');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function tampilGantiPassword()
{
    return view('kasir.ganti-password');
}

    public function gantiPassword(Request $request)
{
    $data = $request->validate(
        [
            'password_lama'    => ['required', 'string'],
            'password_baru'    => ['required', 'string', 'min:8', 'confirmed'],
        ],
        [
            'password_baru.min'       => 'Password baru minimal 8 karakter.',
            'password_baru.confirmed' => 'Konfirmasi password tidak cocok.',
        ]
    );

    if (! \Hash::check($data['password_lama'], $request->user()->password)) {
        return back()->withErrors(['password_lama' => 'Password lama tidak sesuai.']);
    }

    $request->user()->update(['password' => $data['password_baru']]);

    return back()->with('sukses', 'Password berhasil diubah.');
}
}