<?php

namespace App\Repositories\Eloquent;

use App\Models\Shipment;
use App\Repositories\Contracts\ShipmentRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class ShipmentRepository extends BaseRepository implements ShipmentRepositoryInterface
{
    public function __construct(Shipment $model)
    {
        parent::__construct($model);
    }

    public function findByAwb(string $awb)
    {
        return $this->model->where('awb_number', $awb)->first();
    }

    public function getShipmentsBySender(string $senderId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->where('sender_id', $senderId)->paginate($perPage);
    }

    public function getShipmentsByStatus(string $statusCode, int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->whereHas('status', function ($query) use ($statusCode) {
            $query->where('code', $statusCode);
        })->paginate($perPage);
    }
}
