<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Facades\DB;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::truncate(); // Hapus data lama
        DB::table('m_role_user')->truncate();

        $adminRole = Role::where('slug', 'admin')->first();
        $purchasingRole = Role::where('slug', 'purchasing-staff')->first();
        $warehouseRole = Role::where('slug', 'warehouse-staff')->first();

        // Buat Admin
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'), // ganti 'password' dengan password aman
        ]);
        $admin->roles()->attach($adminRole);

        // Buat Purchasing
        $purchasing = User::create([
            'name' => 'Purchasing User',
            'email' => 'purchasing@example.com',
            'password' => Hash::make('password'),
        ]);
        $purchasing->roles()->attach($purchasingRole);

        // Buat Warehouse
        $warehouse = User::create([
            'name' => 'Warehouse User',
            'email' => 'warehouse@example.com',
            'password' => Hash::make('password'),
        ]);
        $warehouse->roles()->attach($warehouseRole);
    }
}