<?php

namespace App\Modules\Auth\Repositories\Eloquent;

use App\Modules\Auth\Contracts\Repositories\AddressRepositoryInterface;
use App\Modules\Auth\Models\Address;
use App\Modules\Shared\Repositories\Eloquent\BaseRepository;
use Illuminate\Database\Eloquent\Collection;

class AddressRepository extends BaseRepository implements AddressRepositoryInterface
{
    public function __construct(Address $model)
    {
        parent::__construct($model);
    }

    public function forUser(int $userId): Collection
    {
        return $this->model->newQuery()
            ->where('user_id', $userId)
            ->latest()
            ->get();
    }

    public function clearDefaultForUser(int $userId): void
    {
        $this->model->newQuery()
            ->where('user_id', $userId)
            ->update(['is_default' => false]);
    }
}
