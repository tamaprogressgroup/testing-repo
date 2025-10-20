<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Role; // Pastikan Anda sudah membuat Model Role

class RolesSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('m_roles')->delete(); // Hapus data lama

        Role::create(['name' => 'Admin', 'slug' => 'admin']);
        Role::create(['name' => 'Purchasing Staff', 'slug' => 'purchasing-staff']);
        Role::create(['name' => 'Warehouse Staff', 'slug' => 'warehouse-staff']);
    }
}