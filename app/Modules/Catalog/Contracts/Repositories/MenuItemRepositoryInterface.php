<?php

namespace App\Modules\Catalog\Contracts\Repositories;

use App\Modules\Shared\Contracts\Repositories\RepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface MenuItemRepositoryInterface extends RepositoryInterface
{
    public function forRestaurant(int $restaurantId, bool $availableOnly = false): Collection;

    public function findAvailable(int $id): ?Model;
}
