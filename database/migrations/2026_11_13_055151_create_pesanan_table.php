<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pesanan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pesanan')->unique();
            $table->unsignedTinyInteger('nomor_meja');
            $table->foreignId('pelanggan_id')->nullable()->constrained('users');
            $table->foreignId('kasir_id')->nullable()->constrained('users');
            $table->enum('status', ['Baru', 'Diproses', 'Selesai', 'Batal'])->default('Baru');
            $table->enum('metode_bayar', ['Tunai', 'QRIS']);
            $table->decimal('subtotal', 12, 2);
            $table->decimal('service_charge', 12, 2);
            $table->decimal('pajak', 12, 2);
            $table->decimal('total_akhir', 12, 2);
            $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pesanan');
    }
};
