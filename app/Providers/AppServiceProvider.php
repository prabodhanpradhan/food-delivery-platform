<?php

namespace App\Providers;

use App\Modules\Catalog\Models\Restaurant;
use App\Modules\Catalog\Policies\RestaurantPolicy;
use App\Modules\Delivery\Models\Delivery;
use App\Modules\Delivery\Policies\DeliveryPolicy;
use App\Modules\Ordering\Models\Order;
use App\Modules\Ordering\Policies\OrderPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Restaurant::class, RestaurantPolicy::class);
        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(Delivery::class, DeliveryPolicy::class);
    }
}
