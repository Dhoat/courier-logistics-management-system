<?php

namespace App\Listeners;

use App\Events\ShipmentCreated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendShipmentBookedNotification
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(ShipmentCreated $event): void
    {
        $shipment = $event->shipment;
        
        \Illuminate\Support\Facades\Log::info("Shipment Booked Successfully", [
            'awb' => $shipment->awb_number,
            'status' => 'BOOKED'
        ]);

        if ($shipment->sender) {
            $shipment->sender->notify(new \App\Notifications\ShipmentBookedNotification($shipment));
        }
    }
}
