<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Warehouse;

class WarehouseSeeder extends Seeder
{
    public function run(): void
    {
        Warehouse::truncate();
        Warehouse::create(['code' => 'WH-MAIN', 'name' => 'Gudang Utama']);
        Warehouse::create(['code' => 'WH-STAGING', 'name' => 'Gudang Staging']);
    }
}