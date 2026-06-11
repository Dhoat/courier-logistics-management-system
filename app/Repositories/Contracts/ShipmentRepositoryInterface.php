<?php

namespace App\Repositories\Contracts;

use Illuminate\Pagination\LengthAwarePaginator;

interface ShipmentRepositoryInterface extends BaseRepositoryInterface
{
    public function findByAwb(string $awb);
    public function getShipmentsBySender(string $senderId, int $perPage = 15): LengthAwarePaginator;
    public function getShipmentsByStatus(string $statusCode, int $perPage = 15): LengthAwarePaginator;
}
