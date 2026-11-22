<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('menu', function (Blueprint $table) {
            $table->string('status_ketersediaan')->default('Belum ada resep');
        });

        $availabilityByMenu = DB::table('resep')
            ->join('bahan', 'bahan.id', '=', 'resep.bahan_id')
            ->select('resep.menu_id')
            ->selectRaw('SUM(CASE WHEN bahan.stok_saat_ini < resep.takaran THEN 1 ELSE 0 END) as out_of_stock_count')
            ->groupBy('resep.menu_id')
            ->get()
            ->keyBy('menu_id');

        foreach (DB::table('menu')->pluck('id') as $menuId) {
            $availability = $availabilityByMenu->get($menuId);
            $status = match (true) {
                $availability === null => 'Belum ada resep',
                (int) $availability->out_of_stock_count > 0 => 'Habis',
                default => 'Tersedia',
            };

            DB::table('menu')->where('id', $menuId)->update(['status_ketersediaan' => $status]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('menu', function (Blueprint $table) {
            $table->dropColumn('status_ketersediaan');
        });
    }
};
