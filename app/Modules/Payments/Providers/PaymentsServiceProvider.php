<?php

namespace App\Modules\Payments\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class PaymentsServiceProvider extends ServiceProvider
{
    public array $bindings = [];

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        $routes = __DIR__.'/../Routes/api.php';

        if (file_exists($routes) && filesize($routes) > 0) {
            Route::middleware('api')
                ->prefix('api/v1')
                ->group($routes);
        }
    }
}
