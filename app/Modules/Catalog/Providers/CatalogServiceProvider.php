<?php

namespace App\Modules\Catalog\Providers;

use App\Modules\Catalog\Contracts\Repositories\CategoryRepositoryInterface;
use App\Modules\Catalog\Contracts\Repositories\MenuItemRepositoryInterface;
use App\Modules\Catalog\Contracts\Repositories\RestaurantRepositoryInterface;
use App\Modules\Catalog\Repositories\Eloquent\CategoryRepository;
use App\Modules\Catalog\Repositories\Eloquent\MenuItemRepository;
use App\Modules\Catalog\Repositories\Eloquent\RestaurantRepository;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class CatalogServiceProvider extends ServiceProvider
{
    public array $bindings = [
        RestaurantRepositoryInterface::class => RestaurantRepository::class,
        CategoryRepositoryInterface::class => CategoryRepository::class,
        MenuItemRepositoryInterface::class => MenuItemRepository::class,
    ];

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        Route::middleware('api')
            ->prefix('api/v1')
            ->group(__DIR__.'/../Routes/api.php');
    }
}
