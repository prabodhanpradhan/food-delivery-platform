<?php

namespace App\Modules\Catalog\Repositories\Eloquent;

use App\Modules\Catalog\Contracts\Repositories\RestaurantRepositoryInterface;
use App\Modules\Catalog\Models\Restaurant;
use App\Modules\Shared\Repositories\Eloquent\BaseRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class RestaurantRepository extends BaseRepository implements RestaurantRepositoryInterface
{
    public const CARD_COLUMNS = [
        'id',
        'name',
        'slug',
        'description',
        'cover_image',
        'city',
        'address_line',
        'delivery_time_minutes',
        'delivery_fee',
        'min_order_amount',
        'is_active',
    ];

    public function __construct(Restaurant $model)
    {
        parent::__construct($model);
    }

    public function findActive(int $perPage = 15): LengthAwarePaginator
    {
        return $this->searchActive([], $perPage);
    }

    public function searchActive(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $q = trim((string) ($filters['q'] ?? ''));
        $location = trim((string) ($filters['location'] ?? ''));

        return $this->model->newQuery()
            ->select(self::CARD_COLUMNS)
            ->where('is_active', true)
            ->when($location !== '', function ($query) use ($location) {
                $query->where(function ($inner) use ($location) {
                    $inner->where('city', 'like', '%'.$location.'%')
                        ->orWhere('address_line', 'like', '%'.$location.'%');
                });
            })
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('name', 'like', '%'.$q.'%')
                        ->orWhere('description', 'like', '%'.$q.'%')
                        ->orWhere('city', 'like', '%'.$q.'%')
                        ->orWhere('address_line', 'like', '%'.$q.'%');
                });
            })
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function listLocations(): Collection
    {
        $cities = $this->model->newQuery()
            ->where('is_active', true)
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->distinct()
            ->orderBy('city')
            ->pluck('city');

        $areas = $this->model->newQuery()
            ->where('is_active', true)
            ->whereNotNull('address_line')
            ->where('address_line', '!=', '')
            ->distinct()
            ->orderBy('address_line')
            ->pluck('address_line');

        return $cities->merge($areas)->unique()->values();
    }

    public function searchByName(string $term): EloquentCollection
    {
        return $this->model->newQuery()
            ->select(self::CARD_COLUMNS)
            ->where('name', 'like', '%'.$term.'%')
            ->orderBy('name')
            ->get();
    }

    public function findBySlug(string $slug): ?Model
    {
        return $this->model->newQuery()
            ->where('slug', $slug)
            ->first();
    }
}
