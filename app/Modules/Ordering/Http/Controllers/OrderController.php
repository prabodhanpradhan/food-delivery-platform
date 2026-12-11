<?php

namespace App\Modules\Ordering\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Ordering\Http\Requests\StoreOrderRequest;
use App\Modules\Ordering\Http\Requests\UpdateOrderStatusRequest;
use App\Modules\Ordering\Http\Resources\OrderResource;
use App\Modules\Ordering\Models\Order;
use App\Modules\Ordering\Services\OrderService;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Order::class);

        $user = $request->user();
        $customerId = $user->role === UserRole::Customer
            ? $user->id
            : (int) $request->validate(['customer_id' => ['required', 'integer', 'exists:users,id']])['customer_id'];

        return OrderResource::collection(
            $this->orderService->listForCustomer(
                $customerId,
                (int) $request->integer('per_page', 15),
            ),
        );
    }

    public function show(int $order): OrderResource
    {
        $model = $this->orderService->getById($order);
        $this->authorize('view', $model);

        return new OrderResource($model);
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $this->authorize('create', Order::class);

        $payload = $request->validated();
        $payload['customer_id'] = $request->user()->id;

        $order = $this->orderService->create($payload);

        return (new OrderResource($order))
            ->response()
            ->setStatusCode(201);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, int $order): OrderResource
    {
        $model = $this->orderService->getById($order);
        $this->authorize('updateStatus', $model);

        $status = $request->validated('status');

        $this->orderService->updateStatus(
            $order,
            $status instanceof \BackedEnum ? $status->value : (string) $status,
        );

        return new OrderResource($this->orderService->getById($order));
    }
}
