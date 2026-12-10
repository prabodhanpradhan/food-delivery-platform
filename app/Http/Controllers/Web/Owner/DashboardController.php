<?php

namespace App\Http\Controllers\Web\Owner;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Restaurant;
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
        private readonly OrderService $orderService,
    ) {}

    public function index(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if (! in_array($user->role, [UserRole::RestaurantOwner, UserRole::Admin], true)) {
            abort(403);
        }

        $restaurant = Restaurant::query()
            ->select(['id', 'name', 'owner_id'])
            ->when($user->role === UserRole::RestaurantOwner, fn ($q) => $q->where('owner_id', $user->id))
            ->orderBy('name')
            ->first();

        if ($restaurant === null) {
            return Inertia::render('Owner/Dashboard', [
                'restaurant' => null,
                'orders' => ['data' => []],
            ]);
        }

        $orders = $this->orderService->listForRestaurant($restaurant->id);

        return Inertia::render('Owner/Dashboard', [
            'restaurant' => [
                'id' => $restaurant->id,
                'name' => $restaurant->name,
            ],
            'orders' => $orders->through(fn (Order $order) => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status?->value ?? $order->status,
                'total' => $order->total,
                'customer' => $order->customer ? [
                    'name' => $order->customer->name,
                ] : null,
            ]),
        ]);
    }

    public function updateOrderStatus(Request $request, int $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'string'],
        ]);

        $model = $this->orderService->getById($order);
        $this->authorize('updateStatus', $model);

        $this->orderService->updateStatus($order, $data['status']);

        return back()->with('success', 'Order status updated.');
    }
}
