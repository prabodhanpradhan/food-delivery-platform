<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Services\MenuItemService;
use App\Modules\Catalog\Services\RestaurantService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class RestaurantController extends Controller
{
    public function __construct(
        private readonly RestaurantService $restaurantService,
        private readonly MenuItemService $menuItemService,
    ) {}

    public function index(Request $request): Response
    {
        $filters = [
            'q' => $request->string('q')->trim()->toString() ?: null,
            'location' => $request->string('location')->trim()->toString() ?: null,
        ];

        return Inertia::render('Customer/Restaurants/Index', [
            'restaurants' => $this->restaurantService->search(
                $filters,
                (int) $request->integer('per_page', 12),
            ),
            'filters' => [
                'q' => $filters['q'] ?? '',
                'location' => $filters['location'] ?? '',
            ],
            'locations' => $this->restaurantService->locations(),
        ]);
    }

    public function show(int $restaurant): Response
    {
        $payload = Cache::remember("restaurants.show.{$restaurant}", 30, function () use ($restaurant) {
            $model = $this->restaurantService->getById($restaurant);
            $menuItems = $this->menuItemService->listForRestaurant(
                $restaurant,
                availableOnly: true,
                ensureExists: false,
            );

            return [
                'restaurant' => [
                    'id' => $model->id,
                    'name' => $model->name,
                    'slug' => $model->slug,
                    'description' => $model->description,
                    'cover_image' => $model->cover_image,
                    'city' => $model->city,
                    'address_line' => $model->address_line,
                    'delivery_fee' => $model->delivery_fee,
                    'delivery_time_minutes' => $model->delivery_time_minutes,
                    'min_order_amount' => $model->min_order_amount,
                ],
                'menuItems' => $menuItems->map(fn ($item) => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'description' => $item->description,
                    'price' => $item->price,
                    'category' => $item->category?->name,
                ])->values()->all(),
            ];
        });

        return Inertia::render('Customer/Restaurants/Show', $payload);
    }
}
