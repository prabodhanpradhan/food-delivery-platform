<?php

namespace App\Modules\Ordering\Contracts\Repositories;

use App\Modules\Shared\Contracts\Repositories\RepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;

interface OrderRepositoryInterface extends RepositoryInterface
{
    public function paginateForCustomer(int $customerId, int $perPage = 15): LengthAwarePaginator;

    public function paginateForRestaurant(int $restaurantId, int $perPage = 15): LengthAwarePaginator;

    public function paginateAll(int $perPage = 15): LengthAwarePaginator;

    public function findWithRelations(int $id): Model;
}
