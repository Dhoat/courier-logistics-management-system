<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\LkpParcelType;

class ParcelTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['code' => 'DOC', 'name' => 'Document', 'description' => 'Standard document envelope'],
            ['code' => 'BOX', 'name' => 'Box', 'description' => 'Standard parcel box'],
            ['code' => 'PALLET', 'name' => 'Pallet', 'description' => 'Large freight pallet'],
        ];

        foreach ($types as $type) {
            LkpParcelType::firstOrCreate(['code' => $type['code']], $type);
        }
    }
}
