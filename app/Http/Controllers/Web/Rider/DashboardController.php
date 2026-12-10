<?php

namespace App\Http\Controllers\Web\Rider;

use App\Http\Controllers\Controller;
use App\Modules\Delivery\Models\Delivery;
use App\Modules\Delivery\Services\DeliveryService;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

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
            'deliveries' => $deliveries->through(fn (Delivery $delivery) => [
                'id' => $delivery->id,
                'status' => $delivery->status?->value ?? $delivery->status,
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
            ]),
        ]);
    }

    public function updateStatus(Request $request, int $delivery): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'string'],
        ]);

        $model = $this->deliveryService->getById($delivery);
        $this->authorize('updateStatus', $model);

        $this->deliveryService->updateStatus($delivery, $data['status']);

        return back()->with('success', 'Delivery status updated.');
    }
}
