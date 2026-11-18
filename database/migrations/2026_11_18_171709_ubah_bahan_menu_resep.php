<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bahan', function (Blueprint $table) {
            $table->string('kode', 20)->nullable()->unique()->after('id');
            $table->decimal('harga_terbaru', 14, 4)->default(0)->change();
        });

        Schema::table('menu', function (Blueprint $table) {
            $table->string('kode', 20)->nullable()->unique()->after('id');
        });

        Schema::table('resep', function (Blueprint $table) {
            $table->decimal('takaran', 12, 4)->change();
        });
    }

    public function down(): void
    {
        Schema::table('resep', function (Blueprint $table) {
            $table->decimal('takaran', 8, 2)->change();
        });

        Schema::table('menu', function (Blueprint $table) {
            $table->dropUnique(['kode']);
            $table->dropColumn('kode');
        });

        Schema::table('bahan', function (Blueprint $table) {
            $table->dropUnique(['kode']);
            $table->dropColumn('kode');
            $table->decimal('harga_terbaru', 8, 2)->default(0)->change();
        });
    }
};