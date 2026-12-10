<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Restaurant;
use App\Modules\Catalog\Repositories\Eloquent\RestaurantRepository;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        $featured = Cache::remember('home.featured_restaurants', 60, function () {
            return Restaurant::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->limit(6)
                ->get(RestaurantRepository::CARD_COLUMNS)
                ->map(fn (Restaurant $restaurant) => [
                    'id' => $restaurant->id,
                    'name' => $restaurant->name,
                    'slug' => $restaurant->slug,
                    'description' => $restaurant->description,
                    'cover_image' => $restaurant->cover_image,
                    'city' => $restaurant->city,
                    'delivery_time_minutes' => $restaurant->delivery_time_minutes,
                    'delivery_fee' => $restaurant->delivery_fee,
                    'min_order_amount' => $restaurant->min_order_amount,
                ])
                ->all();
        });

        return Inertia::render('Welcome', [
            'featuredRestaurants' => $featured,
        ]);
    }
}
