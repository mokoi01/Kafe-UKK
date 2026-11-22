<?php

use App\Http\Controllers\Api\PelangganApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/register', [PelangganApiController::class, 'register']);
Route::post('/login', [PelangganApiController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/menu', [PelangganApiController::class, 'daftarMenu']);
    Route::post('/pesanan', [PelangganApiController::class, 'buatPesanan']);
    Route::get('/pesanan', [PelangganApiController::class, 'riwayatPesanan']);
    Route::post('/ganti-password', [PelangganApiController::class, 'gantiPassword']);
    Route::post('/logout', [PelangganApiController::class, 'logout']);
});