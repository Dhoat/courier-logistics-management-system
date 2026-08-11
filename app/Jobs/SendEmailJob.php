<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

use Illuminate\Contracts\Queue\ShouldBeUnique;

class SendEmailJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $to;
    public $subject;
    public $body;
    public $notification_type;
    public $notifiable_id;
    public $event_type;

    public $tries = 3;
    public $timeout = 120;
    
    public function backoff()
    {
        return [10, 30, 60];
    }

    public $uniqueFor = 3600;

    public function uniqueId(): string
    {
        if ($this->notification_type && $this->notifiable_id && $this->event_type) {
            return "{$this->notification_type}-{$this->notifiable_id}-{$this->event_type}-email";
        }
        return $this->to . '-' . md5($this->subject);
    }

    /**
     * Create a new job instance.
     */
    public function __construct(string $to, string $subject, string $body, string $notification_type = null, string $notifiable_id = null, string $event_type = null)
    {
        $this->to = $to;
        $this->subject = $subject;
        $this->body = $body;
        $this->notification_type = $notification_type;
        $this->notifiable_id = $notifiable_id;
        $this->event_type = $event_type;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $circuitBreaker = new \App\Services\CircuitBreakerService('email_gateway');

        if (!$circuitBreaker->isAvailable()) {
            Log::warning("Email Gateway circuit is open. Delaying job for {$this->to}.");
            $this->release(300); // delay 5 minutes
            return;
        }

        try {
            // Integration with Mail API (e.g., Mail::to) goes here
            Log::info("Queued Email sent to {$this->to} - Subject: {$this->subject}");
            
            $circuitBreaker->recordSuccess();
        } catch (\Exception $e) {
            $circuitBreaker->recordFailure();
            throw $e;
        }
    }
}
