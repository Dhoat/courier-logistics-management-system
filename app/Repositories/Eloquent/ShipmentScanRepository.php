<?php

namespace App\Repositories\Eloquent;

use App\Models\ShipmentScan;
use App\Repositories\Contracts\ShipmentScanRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class ShipmentScanRepository extends BaseRepository implements ShipmentScanRepositoryInterface
{
    public function __construct(ShipmentScan $model)
    {
        parent::__construct($model);
    }

    public function getScansByShipmentId(string $shipmentId): Collection
    {
        return $this->model->where('shipment_id', $shipmentId)
                           ->orderBy('created_at', 'desc')
                           ->get();
    }

    public function getScansByLocation(string $locationType, string $locationId): Collection
    {
        return $this->model->where('location_type', $locationType)
                           ->where('location_id', $locationId)
                           ->orderBy('created_at', 'desc')
                           ->get();
    }
}
