<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\DTOs\CreateRestaurantData;
use App\Modules\Catalog\Http\Requests\StoreRestaurantRequest;
use App\Modules\Catalog\Http\Requests\UpdateRestaurantRequest;
use App\Modules\Catalog\Http\Resources\RestaurantResource;
use App\Modules\Catalog\Models\Restaurant;
use App\Modules\Catalog\Services\RestaurantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RestaurantController extends Controller
{
    public function __construct(
        private readonly RestaurantService $restaurantService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Restaurant::class);

        return RestaurantResource::collection(
            $this->restaurantService->listActive((int) $request->integer('per_page', 15)),
        );
    }

    public function show(int $restaurant): RestaurantResource
    {
        $model = $this->restaurantService->getById($restaurant);
        $this->authorize('view', $model);

        return new RestaurantResource($model);
    }

    public function store(StoreRestaurantRequest $request): JsonResponse
    {
        $this->authorize('create', Restaurant::class);

        $payload = $request->validated();
        $payload['owner_id'] = $payload['owner_id'] ?? $request->user()->id;

        $restaurant = $this->restaurantService->create(
            CreateRestaurantData::fromArray($payload),
        );

        return (new RestaurantResource($restaurant))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateRestaurantRequest $request, int $restaurant): RestaurantResource
    {
        $model = $this->restaurantService->getById($restaurant);
        $this->authorize('update', $model);

        return new RestaurantResource(
            $this->restaurantService->update($restaurant, $request->validated()),
        );
    }

    public function destroy(int $restaurant): JsonResponse
    {
        $model = $this->restaurantService->getById($restaurant);
        $this->authorize('delete', $model);

        $this->restaurantService->delete($restaurant);

        return response()->json(['message' => 'Restaurant deleted.']);
    }
}
