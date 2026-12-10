<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Contracts\Repositories\MenuItemRepositoryInterface;
use App\Modules\Catalog\Contracts\Repositories\RestaurantRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class MenuItemService
{
    public function __construct(
        private readonly MenuItemRepositoryInterface $menuItems,
        private readonly RestaurantRepositoryInterface $restaurants,
    ) {}

    public function listForRestaurant(
        int $restaurantId,
        bool $availableOnly = false,
        bool $ensureExists = true,
    ): Collection {
        if ($ensureExists) {
            $this->restaurants->findOrFail($restaurantId);
        }

        return $this->menuItems->forRestaurant($restaurantId, $availableOnly);
    }

    public function getById(int $id): Model
    {
        return $this->menuItems->findOrFail($id);
    }

    public function create(int $restaurantId, array $data): Model
    {
        $this->restaurants->findOrFail($restaurantId);

        $slug = ! empty($data['slug']) ? $data['slug'] : Str::slug($data['name']);

        return $this->menuItems->create([
            'restaurant_id' => $restaurantId,
            'category_id' => $data['category_id'] ?? null,
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'is_available' => $data['is_available'] ?? true,
            'image_path' => $data['image_path'] ?? null,
        ]);
    }

    public function update(int $id, array $data): Model
    {
        if (isset($data['name']) && empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        return $this->menuItems->update($id, $data);
    }

    public function delete(int $id): bool
    {
        return $this->menuItems->delete($id);
    }
}
