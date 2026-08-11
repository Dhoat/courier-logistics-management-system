<?php

namespace App\Services;

use App\Models\NotificationLog;
use Illuminate\Support\Facades\Log;
use Exception;

class PushNotificationService
{
    /**
     * Send a notification through abstracted provider.
     */
    public function send(string $recipientId, string $recipientType, string $title, string $body, string $type = 'PUSH'): NotificationLog
    {
        // 1. Log the notification attempt
        $log = NotificationLog::create([
            'recipient_id' => $recipientId,
            'recipient_type' => $recipientType,
            'title' => $title,
            'body' => $body,
            'type' => $type,
            'status' => 'PENDING',
        ]);

        try {
            // 2. Dispatch to Provider (FCM, APNS, etc.)
            // Abstract provider logic goes here.
            $provider = config('services.push.default', 'fcm');
            $log->provider = $provider;

            // Fake successful dispatch for Phase 8 Architecture
            $success = true;
            $providerMessageId = 'fake_msg_' . uniqid();

            if ($success) {
                $log->update([
                    'status' => 'SENT',
                    'provider_message_id' => $providerMessageId
                ]);
            } else {
                throw new Exception("Provider {$provider} failed to send.");
            }

        } catch (Exception $e) {
            $log->update([
                'status' => 'FAILED',
                'error_message' => $e->getMessage(),
            ]);
            
            Log::error("Notification failed: " . $e->getMessage(), ['log_id' => $log->id]);
        }

        return $log;
    }
}
