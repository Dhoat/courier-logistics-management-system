<?php

namespace App\Channels;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

class SmsChannel
{
    /**
     * Send the given notification.
     *
     * @param  mixed  $notifiable
     * @param  \Illuminate\Notifications\Notification  $notification
     * @return void
     */
    public function send($notifiable, Notification $notification)
    {
        if (! method_exists($notification, 'toSms')) {
            return;
        }

        $message = $notification->toSms($notifiable);
        $phone = $notifiable->routeNotificationFor('sms') ?? $notifiable->phone ?? $notifiable->mobile;

        if (!$phone) {
            return;
        }

        // Example integration with MSG91 or Twilio
        Log::info("SmsChannel [Provider: config('services.sms.default')] Sending SMS to {$phone}: {$message}");
    }
}
