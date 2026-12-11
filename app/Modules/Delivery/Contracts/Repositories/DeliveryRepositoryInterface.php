<?php

namespace App\Modules\Delivery\Contracts\Repositories;

use App\Modules\Shared\Contracts\Repositories\RepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface DeliveryRepositoryInterface extends RepositoryInterface
{
    public function findByOrderId(int $orderId): ?Model;

    public function pendingUnassigned(?int $restaurantId = null): Collection;

    public function paginateForRider(int $riderId, int $perPage = 15): LengthAwarePaginator;
}
