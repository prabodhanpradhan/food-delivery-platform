<?php

namespace App\Modules\Ordering\Providers;

use App\Modules\Ordering\Contracts\Repositories\OrderRepositoryInterface;
use App\Modules\Ordering\Repositories\Eloquent\OrderRepository;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class OrderingServiceProvider extends ServiceProvider
{
    public array $bindings = [
        OrderRepositoryInterface::class => OrderRepository::class,
    ];

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        Route::middleware('api')
            ->prefix('api/v1')
            ->group(__DIR__.'/../Routes/api.php');
    }
}
