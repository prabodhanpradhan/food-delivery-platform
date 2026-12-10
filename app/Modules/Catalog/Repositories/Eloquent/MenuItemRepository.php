<?php

namespace App\Modules\Catalog\Repositories\Eloquent;

use App\Modules\Catalog\Contracts\Repositories\MenuItemRepositoryInterface;
use App\Modules\Catalog\Models\MenuItem;
use App\Modules\Shared\Repositories\Eloquent\BaseRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class MenuItemRepository extends BaseRepository implements MenuItemRepositoryInterface
{
    public function __construct(MenuItem $model)
    {
        parent::__construct($model);
    }

    public function forRestaurant(int $restaurantId, bool $availableOnly = false): Collection
    {
        $query = $this->model->newQuery()
            ->select([
                'id',
                'restaurant_id',
                'category_id',
                'name',
                'description',
                'price',
                'is_available',
            ])
            ->where('restaurant_id', $restaurantId)
            ->with(['category:id,name'])
            ->orderBy('name');

        if ($availableOnly) {
            $query->where('is_available', true);
        }

        return $query->get();
    }

    public function findAvailable(int $id): ?Model
    {
        return $this->model->newQuery()
            ->select(['id', 'restaurant_id', 'name', 'price', 'is_available'])
            ->whereKey($id)
            ->where('is_available', true)
            ->first();
    }
}
