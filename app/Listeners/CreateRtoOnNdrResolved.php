<?php

namespace App\Listeners;

use App\Events\NdrResolved;
use App\Enums\NdrAction;
use App\Services\RtoService;

class CreateRtoOnNdrResolved
{
    protected RtoService $rtoService;

    /**
     * Create the event listener.
     */
    public function __construct(RtoService $rtoService)
    {
        $this->rtoService = $rtoService;
    }

    /**
     * Handle the event.
     */
    public function handle(NdrResolved $event): void
    {
        if ($event->ndr->action_taken === NdrAction::RTO) {
            $this->rtoService->createReverseShipment($event->ndr->shipment);
        }
    }
}
