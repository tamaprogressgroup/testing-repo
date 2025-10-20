<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Item;

class ItemSeeder extends Seeder
{
    public function run(): void
    {
        Item::truncate();
        Item::create(['sku' => 'SKU-001', 'name' => 'Baut 10mm', 'unit_of_measure' => 'PCS']);
        Item::create(['sku' => 'SKU-002', 'name' => 'Kabel Listrik', 'unit_of_measure' => 'MTR']);
        Item::create(['sku' => 'SKU-003', 'name' => 'Oli Mesin', 'unit_of_measure' => 'LTR']);
    }
}