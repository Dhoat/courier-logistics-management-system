<?php

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;

interface ShipmentScanRepositoryInterface extends BaseRepositoryInterface
{
    public function getScansByShipmentId(string $shipmentId): Collection;
    public function getScansByLocation(string $locationType, string $locationId): Collection;
}
