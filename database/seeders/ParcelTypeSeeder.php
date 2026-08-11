<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\LkpParcelType;

class ParcelTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['code' => 'DOC', 'name' => 'Documents', 'description' => 'Standard document envelope'],
            ['code' => 'ELECTRONICS', 'name' => 'Electronics', 'description' => 'Electronic items'],
            ['code' => 'BOOKS', 'name' => 'Books', 'description' => 'Books and printed materials'],
            ['code' => 'GARMENTS', 'name' => 'Garments', 'description' => 'Clothing and garments'],
            ['code' => 'MOBILE_ACC', 'name' => 'Mobile Accessories', 'description' => 'Mobile phone accessories'],
            ['code' => 'JEWELLERY', 'name' => 'Artificial Jewellery', 'description' => 'Artificial jewellery items'],
            ['code' => 'AUTO_PARTS', 'name' => 'Auto / Machine Parts', 'description' => 'Automobile and machine parts'],
            ['code' => 'HOUSEHOLD', 'name' => 'Household Items', 'description' => 'General household items'],
            ['code' => 'MEDICINES', 'name' => 'Medicines', 'description' => 'Pharmaceutical products'],
            ['code' => 'FRAGILE', 'name' => 'Fragile Items', 'description' => 'Fragile or breakable items'],
        ];

        foreach ($types as $type) {
            LkpParcelType::firstOrCreate(['code' => $type['code']], $type);
        }
    }
}
