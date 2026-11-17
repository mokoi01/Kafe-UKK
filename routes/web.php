<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\PelangganController;

Route::redirect('/', '/kasir');

Route::middleware('guest')->group(function () {
    Route::get('/kasir/login', [AuthController::class, 'tampilLogin'])->name('login');
    Route::post('/kasir/login', [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'role:kasir'])->prefix('kasir')->name('kasir.')->group(function () {
    Route::redirect('/', '/kasir/pesanan/buat')->name('beranda');
    Route::get('/pesanan/buat', [PesananController::class, 'buat'])->name('pesanan.buat');
    Route::post('/pesanan', [PesananController::class, 'simpan'])->name('pesanan.simpan');
    Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan.index');
    Route::patch('/pesanan/{pesanan}/status', [PesananController::class, 'ubahStatus'])->name('pesanan.status');
    Route::post('/pesanan/{pesanan}/batal', [PesananController::class, 'batal'])->name('pesanan.batal');
    Route::get('/pelanggan', [PelangganController::class, 'index'])->name('pelanggan.index');
    Route::post('/pelanggan/{pelanggan}/reset', [PelangganController::class, 'reset'])->name('pelanggan.reset');
    Route::get('/password', [AuthController::class, 'tampilGantiPassword'])->name('password');
    Route::put('/password', [AuthController::class, 'gantiPassword'])->name('password.update');
});