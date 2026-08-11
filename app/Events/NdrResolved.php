<?php

namespace App\Events;

use App\Models\Ndr;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NdrResolved
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Ndr $ndr;

    /**
     * Create a new event instance.
     */
    public function __construct(Ndr $ndr)
    {
        $this->ndr = $ndr;
    }
}
