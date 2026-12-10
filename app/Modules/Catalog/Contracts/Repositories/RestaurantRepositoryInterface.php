<?php

namespace App\Modules\Catalog\Contracts\Repositories;

use App\Modules\Shared\Contracts\Repositories\RepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

interface RestaurantRepositoryInterface extends RepositoryInterface
{
    public function findActive(int $perPage = 15): LengthAwarePaginator;

    /**
     * @param  array{q?: string|null, location?: string|null}  $filters
     */
    public function searchActive(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function listLocations(): Collection;

    public function searchByName(string $term): EloquentCollection;

    public function findBySlug(string $slug): ?Model;
}
