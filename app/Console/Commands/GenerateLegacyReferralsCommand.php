<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class GenerateLegacyReferralsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'referral:generate-legacy';
    protected $description = 'Generates referral codes for legacy customers who do not have one.';

    public function handle()
    {
        $this->info("Generating missing referral codes for legacy customers...");

        $customers = \App\Models\Customer::whereNull('referral_code')->get();
        $count = 0;

        foreach ($customers as $customer) {
            $customer->referral_code = strtoupper(substr(uniqid('REF'), 0, 10));
            $customer->save();
            $count++;
        }

        $this->info("Successfully generated {$count} missing referral codes.");
    }
}
