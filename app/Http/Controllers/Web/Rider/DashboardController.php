<?php

namespace App\Http\Controllers\Web\Rider;

use App\Http\Controllers\Controller;
use App\Modules\Delivery\Models\Delivery;
use App\Modules\Delivery\Services\DeliveryService;
use App\Modules\Shared\Enums\DeliveryStatus;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DeliveryService $deliveryService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        if ($user->role !== UserRole::Rider && $user->role !== UserRole::Admin) {
            abort(403);
        }

        $deliveries = $this->deliveryService->listForRider($user->id);

        return Inertia::render('Rider/Dashboard', [
            'deliveries' => $deliveries->through(fn (Delivery $delivery) => $this->transformDelivery($delivery)),
            'flowHint' => 'Assigned → Picked up → In transit → Delivered.',
        ]);
    }

    public function updateStatus(Request $request, int $delivery): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'string', Rule::enum(DeliveryStatus::class)],
        ]);

        $model = $this->deliveryService->getById($delivery);
        $this->authorize('updateStatus', $model);

        $status = $data['status'] instanceof DeliveryStatus
            ? $data['status']->value
            : (string) $data['status'];

        try {
            $updated = $this->deliveryService->updateStatus($delivery, $status);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'delivery' => $this->transformDelivery($updated->loadMissing([
                'order.restaurant:id,name',
                'order.customer:id,name',
                'order.address:id,line1,city',
            ])),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function transformDelivery(Delivery $delivery): array
    {
        $status = $delivery->status?->value ?? (string) $delivery->status;

        return [
            'id' => $delivery->id,
            'status' => $status,
            'next_status' => $this->nextStatus($status),
            'order' => $delivery->order ? [
                'order_number' => $delivery->order->order_number,
                'total' => $delivery->order->total,
                'restaurant' => $delivery->order->restaurant ? [
                    'name' => $delivery->order->restaurant->name,
                ] : null,
                'customer' => $delivery->order->customer ? [
                    'name' => $delivery->order->customer->name,
                ] : null,
                'address' => $delivery->order->address ? [
                    'line1' => $delivery->order->address->line1,
                    'city' => $delivery->order->address->city,
                ] : null,
            ] : null,
        ];
    }

    private function nextStatus(?string $current): ?string
    {
        return match ($current) {
            'assigned' => 'picked_up',
            'picked_up' => 'in_transit',
            'in_transit' => 'delivered',
            default => null,
        };
    }
}
