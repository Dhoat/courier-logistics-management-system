<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\LkpStatus;

class StatusSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            ['type' => 'GENERAL', 'code' => 'PENDING', 'name' => 'Pending', 'description' => 'Awaiting processing'],
            ['type' => 'GENERAL', 'code' => 'IN_TRANSIT', 'name' => 'In Transit', 'description' => 'Currently on the move'],
            ['type' => 'GENERAL', 'code' => 'DELIVERED', 'name' => 'Delivered', 'description' => 'Successfully delivered'],
            ['type' => 'GENERAL', 'code' => 'EXCEPTION', 'name' => 'Exception', 'description' => 'Delivery exception occurred'],
            ['type' => 'GENERAL', 'code' => 'COMPLETED', 'name' => 'Completed', 'description' => 'Fully completed'],
            ['type' => 'GENERAL', 'code' => 'RECEIVED', 'name' => 'Received', 'description' => 'Received at hub'],
            ['type' => 'FINANCE', 'code' => 'PAID', 'name' => 'Paid', 'description' => 'Invoice paid'],
            ['type' => 'FINANCE', 'code' => 'UNPAID', 'name' => 'Unpaid', 'description' => 'Invoice unpaid'],
        ];

        foreach ($statuses as $status) {
            LkpStatus::firstOrCreate(['code' => $status['code']], $status);
        }
    }
}
