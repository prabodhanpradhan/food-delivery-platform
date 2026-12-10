<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\StoreMenuItemRequest;
use App\Modules\Catalog\Http\Requests\UpdateMenuItemRequest;
use App\Modules\Catalog\Http\Resources\MenuItemResource;
use App\Modules\Catalog\Models\MenuItem;
use App\Modules\Catalog\Services\MenuItemService;
use App\Modules\Catalog\Services\RestaurantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MenuItemController extends Controller
{
    public function __construct(
        private readonly MenuItemService $menuItemService,
        private readonly RestaurantService $restaurantService,
    ) {}

    public function index(Request $request, int $restaurant): AnonymousResourceCollection
    {
        return MenuItemResource::collection(
            $this->menuItemService->listForRestaurant(
                $restaurant,
                availableOnly: $request->boolean('available_only'),
            ),
        );
    }

    public function show(int $menuItem): MenuItemResource
    {
        return new MenuItemResource($this->menuItemService->getById($menuItem));
    }

    public function store(StoreMenuItemRequest $request, int $restaurant): JsonResponse
    {
        $model = $this->restaurantService->getById($restaurant);
        $this->authorize('manageMenu', $model);

        $item = $this->menuItemService->create($restaurant, $request->validated());

        return (new MenuItemResource($item))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateMenuItemRequest $request, int $menuItem): MenuItemResource
    {
        $item = MenuItem::query()->findOrFail($menuItem);
        $this->authorize('manageMenu', $item->restaurant);

        return new MenuItemResource(
            $this->menuItemService->update($menuItem, $request->validated()),
        );
    }

    public function destroy(int $menuItem): JsonResponse
    {
        $item = MenuItem::query()->findOrFail($menuItem);
        $this->authorize('manageMenu', $item->restaurant);

        $this->menuItemService->delete($menuItem);

        return response()->json(['message' => 'Menu item deleted.']);
    }
}
