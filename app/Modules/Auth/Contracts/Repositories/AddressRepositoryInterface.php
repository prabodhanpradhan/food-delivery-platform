<?php

namespace App\Modules\Auth\Contracts\Repositories;

use App\Modules\Shared\Contracts\Repositories\RepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

interface AddressRepositoryInterface extends RepositoryInterface
{
    public function forUser(int $userId): Collection;

    public function clearDefaultForUser(int $userId): void;
}
