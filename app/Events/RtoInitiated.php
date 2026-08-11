<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use App\Models\Shipment;

class RtoInitiated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Shipment $reverseShipment;
    public Shipment $parentShipment;

    /**
     * Create a new event instance.
     */
    public function __construct(Shipment $reverseShipment, Shipment $parentShipment)
    {
        $this->reverseShipment = $reverseShipment;
        $this->parentShipment = $parentShipment;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('channel-name'),
        ];
    }
}
