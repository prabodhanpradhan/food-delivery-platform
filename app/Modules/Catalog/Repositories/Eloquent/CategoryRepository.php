<?php

namespace App\Modules\Catalog\Repositories\Eloquent;

use App\Modules\Catalog\Contracts\Repositories\CategoryRepositoryInterface;
use App\Modules\Catalog\Models\Category;
use App\Modules\Shared\Repositories\Eloquent\BaseRepository;
use Illuminate\Database\Eloquent\Collection;

class CategoryRepository extends BaseRepository implements CategoryRepositoryInterface
{
    public function __construct(Category $model)
    {
        parent::__construct($model);
    }

    public function forRestaurant(int $restaurantId): Collection
    {
        return $this->model->newQuery()
            ->where('restaurant_id', $restaurantId)
            ->orderBy('sort_order')
            ->get();
    }
}
