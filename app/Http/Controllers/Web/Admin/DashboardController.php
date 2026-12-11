<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Delivery\Models\Delivery;
use App\Modules\Delivery\Services\DeliveryService;
use App\Modules\Ordering\Models\Order;
use App\Modules\Ordering\Services\OrderService;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DeliveryService $deliveryService,
        private readonly OrderService $orderService,
    ) {}

    public function index(Request $request): Response
    {
        if ($request->user()->role !== UserRole::Admin) {
            abort(403);
        }

        $pending = $this->deliveryService->pendingUnassigned()->map(fn ($delivery) => [
            'id' => $delivery->id,
            'status' => $delivery->status?->value,
            'order' => [
                'id' => $delivery->order?->id,
                'order_number' => $delivery->order?->order_number,
                'total' => $delivery->order?->total,
                'restaurant' => $delivery->order?->restaurant?->name,
                'customer' => $delivery->order?->customer?->name,
                'address' => $delivery->order?->address?->line1,
            ],
        ]);

        $riders = User::query()
            ->where('role', UserRole::Rider)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'phone']);

        $recentOrders = $this->orderService->listAll(10)->through(fn (Order $order) => [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'status' => $order->status?->value ?? $order->status,
            'total' => $order->total,
            'restaurant' => $order->restaurant ? [
                'name' => $order->restaurant->name,
            ] : null,
            'customer' => $order->customer ? [
                'name' => $order->customer->name,
            ] : null,
        ]);

        return Inertia::render('Admin/Dashboard', [
            'pendingDeliveries' => $pending,
            'riders' => $riders,
            'recentOrders' => $recentOrders,
        ]);
    }

    public function assignRider(Request $request, int $delivery): RedirectResponse
    {
        if ($request->user()->role !== UserRole::Admin) {
            abort(403);
        }

        $data = $request->validate([
            'rider_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $model = Delivery::query()->findOrFail($delivery);
        $this->authorize('assign', $model);

        try {
            $this->deliveryService->assignRider($delivery, (int) $data['rider_id']);
        } catch (\InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Rider assigned. Order stays Ready until the rider picks up.');
    }
}
