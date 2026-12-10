<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Ordering\Models\Order;
use App\Modules\Ordering\Services\OrderService;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $orders = match ($user->role) {
            UserRole::Customer => $this->orderService->listForCustomer($user->id),
            UserRole::Admin => $this->orderService->listAll(),
            default => $this->orderService->listForCustomer($user->id),
        };

        return Inertia::render('Customer/Orders/Index', [
            'orders' => $orders->through(fn (Order $order) => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status?->value ?? $order->status,
                'total' => $order->total,
                'placed_at' => $order->placed_at?->toIso8601String(),
                'restaurant' => $order->restaurant ? [
                    'name' => $order->restaurant->name,
                ] : null,
            ]),
        ]);
    }

    public function show(Request $request, int $order): Response
    {
        $model = $this->orderService->getById($order);
        $this->authorize('view', $model);

        return Inertia::render('Customer/Orders/Show', [
            'order' => $this->transformOrder($model),
        ]);
    }

    private function transformOrder(Order $order): array
    {
        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'status' => $order->status?->value ?? $order->status,
            'subtotal' => $order->subtotal,
            'delivery_fee' => $order->delivery_fee,
            'tax' => $order->tax,
            'total' => $order->total,
            'notes' => $order->notes,
            'placed_at' => $order->placed_at?->toIso8601String(),
            'restaurant' => $order->restaurant ? [
                'id' => $order->restaurant->id,
                'name' => $order->restaurant->name,
            ] : null,
            'address' => $order->address ? [
                'label' => $order->address->label,
                'line1' => $order->address->line1,
                'city' => $order->address->city,
            ] : null,
            'items' => $order->items->map(fn ($item) => [
                'id' => $item->id,
                'name' => $item->name,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'line_total' => $item->line_total,
            ]),
            'delivery' => $order->delivery ? [
                'id' => $order->delivery->id,
                'status' => $order->delivery->status?->value,
                'rider' => $order->delivery->rider ? [
                    'id' => $order->delivery->rider->id,
                    'name' => $order->delivery->rider->name,
                    'phone' => $order->delivery->rider->phone,
                ] : null,
                'assigned_at' => $order->delivery->assigned_at?->toIso8601String(),
                'picked_up_at' => $order->delivery->picked_up_at?->toIso8601String(),
                'delivered_at' => $order->delivery->delivered_at?->toIso8601String(),
            ] : null,
            'payments' => $order->payments->map(fn ($payment) => [
                'id' => $payment->id,
                'amount' => $payment->amount,
                'method' => $payment->method,
                'status' => $payment->status?->value ?? $payment->status,
            ]),
        ];
    }
}
