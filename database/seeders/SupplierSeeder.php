<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Supplier;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        Supplier::truncate();
        Supplier::create([
            'code' => 'SUP-001',
            'name' => 'PT. Sinar Jaya Abadi',
            'contact_person' => 'Budi',
            'phone' => '08123456789'
        ]);
        Supplier::create([
            'code' => 'SUP-002',
            'name' => 'CV. Makmur Sentosa',
            'contact_person' => 'Siti',
            'phone' => '08987654321'
        ]);
    }
}