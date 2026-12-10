<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\StoreCategoryRequest;
use App\Modules\Catalog\Http\Resources\CategoryResource;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Services\CategoryService;
use App\Modules\Catalog\Services\RestaurantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoryController extends Controller
{
    public function __construct(
        private readonly CategoryService $categoryService,
        private readonly RestaurantService $restaurantService,
    ) {}

    public function index(int $restaurant): AnonymousResourceCollection
    {
        return CategoryResource::collection(
            $this->categoryService->listForRestaurant($restaurant),
        );
    }

    public function store(StoreCategoryRequest $request, int $restaurant): JsonResponse
    {
        $model = $this->restaurantService->getById($restaurant);
        $this->authorize('manageMenu', $model);

        $category = $this->categoryService->create($restaurant, $request->validated());

        return (new CategoryResource($category))
            ->response()
            ->setStatusCode(201);
    }

    public function update(StoreCategoryRequest $request, int $category): CategoryResource
    {
        $categoryModel = Category::query()->findOrFail($category);
        $this->authorize('manageMenu', $categoryModel->restaurant);

        return new CategoryResource(
            $this->categoryService->update($category, $request->validated()),
        );
    }

    public function destroy(int $category): JsonResponse
    {
        $categoryModel = Category::query()->findOrFail($category);
        $this->authorize('manageMenu', $categoryModel->restaurant);

        $this->categoryService->delete($category);

        return response()->json(['message' => 'Category deleted.']);
    }
}
