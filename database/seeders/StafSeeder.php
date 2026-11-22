<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class StafSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['nomor_hp' => '081200000001'],
            ['nama' => 'Kasir Senja', 'password' => 'password123', 'role' => 'kasir']
        );

        User::updateOrCreate(
            ['nomor_hp' => '081200000002'],
            ['nama' => 'Bu Rani', 'password' => 'password123', 'role' => 'manajer']
        );

        User::updateOrCreate(
            ['nomor_hp' => '081200000003'],
            ['nama' => 'Kendra', 'password' => 'password123', 'role' => 'pelanggan']
        );
    }
}
