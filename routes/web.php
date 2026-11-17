<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PesananController;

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
});