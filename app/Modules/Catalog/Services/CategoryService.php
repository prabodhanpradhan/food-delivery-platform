<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Contracts\Repositories\CategoryRepositoryInterface;
use App\Modules\Catalog\Contracts\Repositories\RestaurantRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class CategoryService
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
        private readonly RestaurantRepositoryInterface $restaurants,
    ) {}

    public function listForRestaurant(int $restaurantId): Collection
    {
        $this->restaurants->findOrFail($restaurantId);

        return $this->categories->forRestaurant($restaurantId);
    }

    public function create(int $restaurantId, array $data): Model
    {
        $this->restaurants->findOrFail($restaurantId);

        return $this->categories->create([
            'restaurant_id' => $restaurantId,
            'name' => $data['name'],
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    public function update(int $id, array $data): Model
    {
        return $this->categories->update($id, $data);
    }

    public function delete(int $id): bool
    {
        return $this->categories->delete($id);
    }
}
