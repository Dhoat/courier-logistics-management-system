<?php

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;

interface TrackingHistoryRepositoryInterface extends BaseRepositoryInterface
{
    public function getHistoryByShipmentId(string $shipmentId): Collection;
}
