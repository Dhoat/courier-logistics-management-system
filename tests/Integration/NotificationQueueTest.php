<?php

namespace Tests\Integration;

use Tests\TestCase;
use Illuminate\Support\Facades\Queue;
use App\Jobs\SendSmsJob;
use App\Jobs\SendEmailJob;
use App\Services\NotificationService;
use App\Models\Customer;

class NotificationQueueTest extends TestCase
{
    public function test_notifications_are_queued()
    {
        Queue::fake();

        $service = app(NotificationService::class);
        $customer = Customer::factory()->create();

        $service->notifyCustomer($customer, 'Your shipment is ready');

        Queue::assertPushed(SendSmsJob::class);
        Queue::assertPushed(SendEmailJob::class);
    }
}
