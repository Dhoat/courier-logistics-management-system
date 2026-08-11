<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

use Illuminate\Contracts\Queue\ShouldBeUnique;

class SendWhatsAppJob implements ShouldQueue, ShouldBeUnique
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

    public $uniqueFor = 3600;

    public function uniqueId(): string
    {
        if ($this->notification_type && $this->notifiable_id && $this->event_type) {
            return "{$this->notification_type}-{$this->notifiable_id}-{$this->event_type}-whatsapp";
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
        $circuitBreaker = new \App\Services\CircuitBreakerService('whatsapp_gateway');

        if (!$circuitBreaker->isAvailable()) {
            Log::warning("WhatsApp Gateway circuit is open. Delaying job for {$this->phone}.");
            $this->release(300); // delay 5 minutes
            return;
        }

        try {
            // Integration with WhatsApp Business API goes here
            Log::info("Queued WhatsApp sent to {$this->phone} - Message: {$this->message}");
            
            $circuitBreaker->recordSuccess();
        } catch (\Exception $e) {
            $circuitBreaker->recordFailure();
            throw $e;
        }
    }
}
