<?php

namespace App\Modules\Auth\Providers;

use App\Modules\Auth\Contracts\Repositories\AddressRepositoryInterface;
use App\Modules\Auth\Repositories\Eloquent\AddressRepository;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    public array $bindings = [
        AddressRepositoryInterface::class => AddressRepository::class,
    ];

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        Route::middleware('api')
            ->prefix('api/v1')
            ->group(__DIR__.'/../Routes/api.php');
    }
}
