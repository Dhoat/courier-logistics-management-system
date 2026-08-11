<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Customer;
use App\Services\IdempotencyService;

class ReferralFactory extends Factory
{
    public function definition(): array
    {
        return [
            'referrer_customer_id' => Customer::factory(),
            'referred_customer_id' => Customer::factory(),
            'referral_code' => 'REF' . fake()->unique()->numerify('####'),
            'reward_amount' => 50.00,
            'status' => 'PENDING',
            'request_id' => app(IdempotencyService::class)->generate(),
        ];
    }
}
