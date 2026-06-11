<?php

namespace App\Services;

use App\Jobs\SendEmailJob;
use App\Jobs\SendSmsJob;
use App\Jobs\SendWhatsAppJob;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    /**
     * Queue an email notification.
     */
    public function sendEmail(string $to, string $subject, string $body): bool
    {
        SendEmailJob::dispatch($to, $subject, $body);
        return true;
    }

    /**
     * Queue an SMS notification.
     */
    public function sendSms(string $phone, string $message): bool
    {
        SendSmsJob::dispatch($phone, $message);
        return true;
    }

    /**
     * Queue a WhatsApp notification.
     */
    public function sendWhatsApp(string $phone, string $message): bool
    {
        SendWhatsAppJob::dispatch($phone, $message);
        return true;
    }
    
    /**
     * Handle Event Driven Architecture triggers.
     * Maps system events to queued notification jobs.
     */
    public function handleStatusEvent(string $eventType, array $payload): void
    {
        // Example queued logic:
        // if ($eventType === 'SHIPMENT_DELIVERED') {
        //     $this->sendSms($payload['customer_phone'], "Your package {$payload['awb']} has been delivered!");
        // }
        
        Log::info("Event Driven Notification processing queued for event: {$eventType}");
    }
}
