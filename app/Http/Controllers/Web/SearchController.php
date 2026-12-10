<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Services\RestaurantService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SearchController extends Controller
{
    public function __construct(
        private readonly RestaurantService $restaurantService,
    ) {}

    public function __invoke(Request $request): Response
    {
        $filters = [
            'q' => $request->string('q')->trim()->toString() ?: null,
            'location' => $request->string('location')->trim()->toString() ?: null,
        ];

        $hasSearch = filled($filters['q']) || filled($filters['location']);

        return Inertia::render('Customer/Search/Index', [
            'restaurants' => $hasSearch
                ? $this->restaurantService->search($filters, (int) $request->integer('per_page', 12))
                : ['data' => []],
            'filters' => [
                'q' => $filters['q'] ?? '',
                'location' => $filters['location'] ?? '',
            ],
            'locations' => $this->restaurantService->locations(),
            'suggestions' => [
                'Biryani',
                'Pizza',
                'Burger',
                'Chinese',
                'South Indian',
                'Dessert',
                'Cafe',
                'Healthy',
            ],
        ]);
    }
}
