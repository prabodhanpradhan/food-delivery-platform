<?php

namespace App\Modules\Delivery\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Delivery\Http\Requests\AssignRiderRequest;
use App\Modules\Delivery\Http\Requests\UpdateDeliveryStatusRequest;
use App\Modules\Delivery\Http\Resources\DeliveryResource;
use App\Modules\Delivery\Models\Delivery;
use App\Modules\Delivery\Services\DeliveryService;
use App\Modules\Ordering\Models\Order;

class DeliveryController extends Controller
{
    public function __construct(
        private readonly DeliveryService $deliveryService,
    ) {}

    public function show(int $delivery): DeliveryResource
    {
        $model = $this->deliveryService->getById($delivery);
        $this->authorize('view', $model);

        return new DeliveryResource($model);
    }

    public function showByOrder(int $order): DeliveryResource
    {
        $delivery = $this->deliveryService->getByOrderId($order);
        $this->authorize('view', $delivery);
        $this->authorize('view', Order::query()->findOrFail($order));

        return new DeliveryResource($delivery);
    }

    public function assignRider(AssignRiderRequest $request, int $delivery): DeliveryResource
    {
        $this->authorize('assign', Delivery::class);

        return new DeliveryResource(
            $this->deliveryService->assignRider($delivery, (int) $request->validated('rider_id')),
        );
    }

    public function updateStatus(UpdateDeliveryStatusRequest $request, int $delivery): DeliveryResource
    {
        $model = $this->deliveryService->getById($delivery);
        $this->authorize('updateStatus', $model);

        $status = $request->validated('status');

        return new DeliveryResource(
            $this->deliveryService->updateStatus(
                $delivery,
                $status instanceof \BackedEnum ? $status->value : (string) $status,
            ),
        );
    }
}
