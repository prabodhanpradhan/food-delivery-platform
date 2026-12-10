<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Contracts\Repositories\RestaurantRepositoryInterface;
use App\Modules\Catalog\DTOs\CreateRestaurantData;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;

class RestaurantService
{
    public function __construct(
        private readonly RestaurantRepositoryInterface $restaurants,
    ) {}

    public function listActive(int $perPage = 15): LengthAwarePaginator
    {
        return $this->restaurants->findActive($perPage);
    }

    /**
     * @param  array{q?: string|null, location?: string|null}  $filters
     */
    public function search(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->restaurants->searchActive($filters, $perPage);
    }

    /**
     * @return list<string>
     */
    public function locations(): array
    {
        return $this->restaurants->listLocations()->all();
    }

    public function getById(int $id): Model
    {
        return $this->restaurants->findOrFail($id);
    }

    public function create(CreateRestaurantData $data): Model
    {
        $slug = $data->slug !== '' ? $data->slug : Str::slug($data->name);

        if ($this->restaurants->findBySlug($slug) !== null) {
            throw new InvalidArgumentException("Restaurant slug [{$slug}] already exists.");
        }

        return $this->restaurants->create([
            ...$data->toArray(),
            'slug' => $slug,
        ]);
    }

    public function update(int $id, array $data): Model
    {
        if (isset($data['name']) && empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        return $this->restaurants->update($id, $data);
    }

    public function delete(int $id): bool
    {
        return $this->restaurants->delete($id);
    }
}
