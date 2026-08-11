<?php

namespace App\Channels;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

class WhatsAppChannel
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
        if (! method_exists($notification, 'toWhatsApp')) {
            return;
        }

        $message = $notification->toWhatsApp($notifiable);
        $phone = $notifiable->routeNotificationFor('whatsapp') ?? $notifiable->phone ?? $notifiable->mobile;

        if (!$phone) {
            return;
        }

        // Example integration with Meta WhatsApp API
        Log::info("WhatsAppChannel [Provider: Meta] Sending WhatsApp to {$phone}: {$message}");
    }
}
