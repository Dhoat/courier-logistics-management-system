<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendSmsJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $phone;
    public $message;
    public $notification_type;
    public $notifiable_id;
    public $event_type;

    public $tries = 3;
    public $timeout = 120;
    
    public function backoff()
    {
        return [10, 30, 60];
    }

    /**
     * The number of seconds after which the job's unique lock will be released.
     *
     * @var int
     */
    public $uniqueFor = 3600;

    /**
     * The unique ID of the job.
     */
    public function uniqueId(): string
    {
        if ($this->notification_type && $this->notifiable_id && $this->event_type) {
            return "{$this->notification_type}-{$this->notifiable_id}-{$this->event_type}-sms";
        }
        return $this->phone . '-' . md5($this->message);
    }

    /**
     * Create a new job instance.
     */
    public function __construct(string $phone, string $message, string $notification_type = null, string $notifiable_id = null, string $event_type = null)
    {
        $this->phone = $phone;
        $this->message = $message;
        $this->notification_type = $notification_type;
        $this->notifiable_id = $notifiable_id;
        $this->event_type = $event_type;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $circuitBreaker = new \App\Services\CircuitBreakerService('sms_gateway');

        if (!$circuitBreaker->isAvailable()) {
            Log::warning("SMS Gateway circuit is open. Delaying job for {$this->phone}.");
            $this->release(300); // delay 5 minutes
            return;
        }

        try {
            // Integration with SMS API (e.g., Twilio) goes here
            Log::info("Queued SMS sent to {$this->phone} - Message: {$this->message}");
            
            $circuitBreaker->recordSuccess();
        } catch (\Exception $e) {
            $circuitBreaker->recordFailure();
            throw $e;
        }
    }
}
