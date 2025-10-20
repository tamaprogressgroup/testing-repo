<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            // User & Roles
            RolesSeeder::class,
            UserSeeder::class,

            // Master Data
            WarehouseSeeder::class,
            ItemSeeder::class,
            SupplierSeeder::class,
            
            // Seeder lain bisa ditambahkan di sini
        ]);
    }
}