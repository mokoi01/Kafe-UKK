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
        Schema::create('bahan', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bahan')->unique();
            $table->enum('satuan_dasar', ['g', 'ml', 'pcs']);
            $table->float('stok_saat_ini')->default(0);
            $table->float('batas_minimum')->default(0);
            $table->decimal('harga_terbaru')->default(0); // per satuan dasar
            $table->dateTime('tanggal_update_harga')->nullable();
            $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bahan');
    }
};
