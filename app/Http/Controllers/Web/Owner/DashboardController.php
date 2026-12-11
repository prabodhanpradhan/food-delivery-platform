<?php

namespace App\Http\Controllers\Web\Owner;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Catalog\Models\Restaurant;
use App\Modules\Delivery\Models\Delivery;
use App\Modules\Delivery\Services\DeliveryService;
use App\Modules\Ordering\Models\Order;
use App\Modules\Ordering\Models\WhatsAppMessage;
use App\Modules\Shared\Enums\OrderStatus;
use App\Modules\Shared\Enums\UserRole;
use App\Notifications\OrderStatusUpdated;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class DashboardController extends Controller
{
    /**
     * Kitchen can advance only through ready. Rider owns the rest.
     *
     * @var list<string>
     */
    private const KITCHEN_FLOW = [
        'pending',
        'confirmed',
        'preparing',
        'ready',
    ];

    public function __construct(
        private readonly DeliveryService $deliveryService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        if (! in_array($user->role, [UserRole::RestaurantOwner, UserRole::Admin], true)) {
            abort(403);
        }

        $restaurant = $this->resolveRestaurant($user);

        if ($restaurant === null) {
            return Inertia::render('Owner/Dashboard', [
                'restaurant' => null,
                'orders' => [],
                'riders' => [],
                'notifications' => [],
                'emailInboxUrl' => $this->emailInboxUrl(),
                'flowHint' => 'No restaurant linked to this account yet.',
            ]);
        }

        $orders = Order::query()
            ->select([
                'id',
                'order_number',
                'customer_id',
                'restaurant_id',
                'address_id',
                'status',
                'subtotal',
                'delivery_fee',
                'tax',
                'total',
                'notes',
                'placed_at',
            ])
            ->where('restaurant_id', $restaurant['id'])
            ->with([
                'customer:id,name,phone',
                'address:id,label,line1,city',
                'items:id,order_id,name,quantity,unit_price,line_total',
                'delivery:id,order_id,rider_id,status,assigned_at',
                'delivery.rider:id,name,phone',
                'payments:id,order_id,method,status,amount',
            ])
            ->latest('id')
            ->limit(20)
            ->get()
            ->map(fn (Order $order) => $this->transformOrder($order))
            ->values()
            ->all();

        $riders = User::query()
            ->where('role', UserRole::Rider)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'phone']);

        $orderIds = collect($orders)->pluck('id');
        $notifications = $orderIds->isEmpty()
            ? []
            : WhatsAppMessage::query()
                ->whereIn('order_id', $orderIds)
                ->latest('id')
                ->limit(12)
                ->get(['id', 'to_name', 'to_phone', 'status', 'body', 'created_at', 'order_id'])
                ->map(fn (WhatsAppMessage $message) => [
                    'id' => $message->id,
                    'to_name' => $message->to_name,
                    'to_phone' => $message->to_phone,
                    'status' => $message->status,
                    'body' => $message->body,
                    'order_id' => $message->order_id,
                    'created_at' => $message->created_at?->toIso8601String(),
                ])
                ->values()
                ->all();

        return Inertia::render('Owner/Dashboard', [
            'restaurant' => $restaurant,
            'orders' => $orders,
            'riders' => $riders,
            'notifications' => $notifications,
            'emailInboxUrl' => $this->emailInboxUrl(),
            'flowHint' => '1) Advance kitchen to Ready → 2) Assign a rider → 3) Rider picks up and delivers.',
        ]);
    }

    public function updateOrderStatus(Request $request, int $order): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'string', Rule::in(self::KITCHEN_FLOW)],
        ]);

        $model = Order::query()
            ->select(['id', 'order_number', 'restaurant_id', 'customer_id', 'status'])
            ->with([
                'restaurant:id,owner_id,name',
                'customer:id,name,email,phone',
            ])
            ->findOrFail($order);

        $this->authorize('updateStatus', $model);

        $status = OrderStatus::from($data['status']);
        $current = $model->status instanceof OrderStatus
            ? $model->status->value
            : (string) $model->status;

        if ($this->nextStatus($current) !== $status->value) {
            return response()->json([
                'message' => 'Please follow the kitchen steps in order. Next allowed status is '.($this->nextStatus($current) ?? 'none').'.',
            ], 422);
        }

        Order::query()->whereKey($order)->update(['status' => $status]);
        $model->status = $status;

        if ($model->customer) {
            $model->customer->notify(new OrderStatusUpdated($model, $status));
        }

        $fresh = Order::query()
            ->with([
                'customer:id,name,phone',
                'address:id,label,line1,city',
                'items:id,order_id,name,quantity,unit_price,line_total',
                'delivery:id,order_id,rider_id,status,assigned_at',
                'delivery.rider:id,name,phone',
                'payments:id,order_id,method,status,amount',
            ])
            ->findOrFail($order);

        $whatsapp = WhatsAppMessage::query()
            ->where('order_id', $order)
            ->latest('id')
            ->first();

        return response()->json([
            'order' => $this->transformOrder($fresh),
            'notified' => $model->customer !== null,
            'whatsapp' => $whatsapp ? [
                'id' => $whatsapp->id,
                'to_name' => $whatsapp->to_name,
                'to_phone' => $whatsapp->to_phone,
                'status' => $whatsapp->status,
                'body' => $whatsapp->body,
                'order_id' => $whatsapp->order_id,
                'created_at' => $whatsapp->created_at?->toIso8601String(),
            ] : null,
        ]);
    }

    public function assignRider(Request $request, int $delivery): JsonResponse
    {
        $data = $request->validate([
            'rider_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $model = Delivery::query()
            ->with(['order.restaurant:id,owner_id', 'order:id,restaurant_id,status'])
            ->findOrFail($delivery);

        $this->authorize('assign', $model);

        try {
            $this->deliveryService->assignRider($delivery, (int) $data['rider_id']);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        $order = Order::query()
            ->with([
                'customer:id,name,phone',
                'address:id,label,line1,city',
                'items:id,order_id,name,quantity,unit_price,line_total',
                'delivery:id,order_id,rider_id,status,assigned_at',
                'delivery.rider:id,name,phone',
                'payments:id,order_id,method,status,amount',
            ])
            ->findOrFail($model->order_id);

        return response()->json([
            'order' => $this->transformOrder($order),
            'message' => 'Rider assigned. They can now pick up from the kitchen.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function transformOrder(Order $order): array
    {
        $status = $order->status?->value ?? (string) $order->status;

        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'status' => $status,
            'next_status' => $this->nextStatus($status),
            'subtotal' => $order->subtotal,
            'delivery_fee' => $order->delivery_fee,
            'tax' => $order->tax,
            'total' => $order->total,
            'notes' => $order->notes,
            'placed_at' => $order->placed_at?->toIso8601String(),
            'customer' => $order->customer ? [
                'name' => $order->customer->name,
                'phone' => $order->customer->phone,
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
            ])->values()->all(),
            'delivery' => $order->delivery ? [
                'id' => $order->delivery->id,
                'status' => $order->delivery->status?->value ?? $order->delivery->status,
                'rider' => $order->delivery->rider ? [
                    'id' => $order->delivery->rider->id,
                    'name' => $order->delivery->rider->name,
                    'phone' => $order->delivery->rider->phone,
                ] : null,
                'assigned_at' => $order->delivery->assigned_at?->toIso8601String(),
            ] : null,
            'payments' => $order->payments->map(fn ($payment) => [
                'method' => $payment->method,
                'status' => $payment->status?->value ?? $payment->status,
                'amount' => $payment->amount,
            ])->values()->all(),
            'can_assign_rider' => $status === OrderStatus::Ready->value
                && $order->delivery
                && $order->delivery->rider_id === null,
        ];
    }

    private function nextStatus(?string $current): ?string
    {
        if ($current === null) {
            return self::KITCHEN_FLOW[0];
        }

        $index = array_search($current, self::KITCHEN_FLOW, true);
        if ($index === false) {
            return null;
        }

        return self::KITCHEN_FLOW[$index + 1] ?? null;
    }

    private function emailInboxUrl(): string
    {
        $parts = parse_url((string) config('app.url'));
        $scheme = $parts['scheme'] ?? 'http';
        $host = $parts['host'] ?? 'localhost';

        return "{$scheme}://{$host}:8025";
    }

    /**
     * @return array{id: int, name: string}|null
     */
    private function resolveRestaurant($user): ?array
    {
        $cacheKey = $user->role === UserRole::RestaurantOwner
            ? "owner.restaurant.v2.{$user->id}"
            : 'owner.restaurant.v2.admin.first';

        /** @var array{id: int, name: string}|null $cached */
        $cached = Cache::remember($cacheKey, 300, function () use ($user) {
            $restaurant = Restaurant::query()
                ->select(['id', 'name'])
                ->when($user->role === UserRole::RestaurantOwner, fn ($q) => $q->where('owner_id', $user->id))
                ->orderBy('name')
                ->first();

            if ($restaurant === null) {
                return null;
            }

            return [
                'id' => (int) $restaurant->id,
                'name' => (string) $restaurant->name,
            ];
        });

        return $cached;
    }
}
