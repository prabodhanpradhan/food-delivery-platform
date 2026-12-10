<?php

namespace App\Modules\Delivery\Providers;

use App\Modules\Delivery\Contracts\Repositories\DeliveryRepositoryInterface;
use App\Modules\Delivery\Repositories\Eloquent\DeliveryRepository;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class DeliveryServiceProvider extends ServiceProvider
{
    public array $bindings = [
        DeliveryRepositoryInterface::class => DeliveryRepository::class,
    ];

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        Route::middleware('api')
            ->prefix('api/v1')
            ->group(__DIR__.'/../Routes/api.php');
    }
}
