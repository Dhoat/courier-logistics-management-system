<?php

namespace App\Repositories\Eloquent;

use App\Models\TrackingHistory;
use App\Repositories\Contracts\TrackingHistoryRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class TrackingHistoryRepository extends BaseRepository implements TrackingHistoryRepositoryInterface
{
    public function __construct(TrackingHistory $model)
    {
        parent::__construct($model);
    }

    public function getHistoryByShipmentId(string $shipmentId): Collection
    {
        return $this->model->where('shipment_id', $shipmentId)
                           ->orderBy('created_at', 'desc')
                           ->get();
    }
}
