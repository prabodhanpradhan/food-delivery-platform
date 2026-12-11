<?php

namespace App\Modules\Ordering\Services;

use App\Modules\Catalog\Contracts\Repositories\MenuItemRepositoryInterface;
use App\Modules\Catalog\Contracts\Repositories\RestaurantRepositoryInterface;
use App\Modules\Delivery\Contracts\Repositories\DeliveryRepositoryInterface;
use App\Modules\Ordering\Contracts\Repositories\OrderRepositoryInterface;
use App\Modules\Ordering\Models\Order;
use App\Modules\Ordering\Models\OrderItem;
use App\Modules\Payments\Services\PaymentService;
use App\Modules\Shared\Enums\DeliveryStatus;
use App\Modules\Shared\Enums\OrderStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class OrderService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly RestaurantRepositoryInterface $restaurants,
        private readonly MenuItemRepositoryInterface $menuItems,
        private readonly DeliveryRepositoryInterface $deliveries,
        private readonly PaymentService $payments,
    ) {}

    public function listForCustomer(int $customerId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->orders->paginateForCustomer($customerId, $perPage);
    }

    public function listForRestaurant(int $restaurantId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->orders->paginateForRestaurant($restaurantId, $perPage);
    }

    public function listAll(int $perPage = 15): LengthAwarePaginator
    {
        return $this->orders->paginateAll($perPage);
    }

    public function getById(int $id): Model
    {
        return $this->orders->findWithRelations($id);
    }

    public function create(array $data): Model
    {
        $restaurant = $this->restaurants->findOrFail($data['restaurant_id']);

        if (! $restaurant->is_active) {
            throw new InvalidArgumentException('Restaurant is not active.');
        }

        $lines = [];
        $subtotal = 0.0;

        foreach ($data['items'] as $item) {
            $menuItem = $this->menuItems->findAvailable((int) $item['menu_item_id']);

            if ($menuItem === null || (int) $menuItem->restaurant_id !== (int) $restaurant->id) {
                throw new InvalidArgumentException("Menu item [{$item['menu_item_id']}] is unavailable.");
            }

            $quantity = (int) $item['quantity'];
            $unitPrice = (float) $menuItem->price;
            $lineTotal = round($unitPrice * $quantity, 2);
            $subtotal += $lineTotal;

            $lines[] = [
                'menu_item_id' => $menuItem->id,
                'name' => $menuItem->name,
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
                'line_total' => $lineTotal,
            ];
        }

        if ($subtotal < (float) $restaurant->min_order_amount) {
            throw new InvalidArgumentException('Order is below the restaurant minimum amount.');
        }

        $deliveryFee = (float) $restaurant->delivery_fee;
        $tax = round($subtotal * 0.05, 2);
        $total = round($subtotal + $deliveryFee + $tax, 2);

        return DB::transaction(function () use ($data, $restaurant, $lines, $subtotal, $deliveryFee, $tax, $total) {
            $order = $this->orders->create([
                'order_number' => 'ORD-'.Str::upper(Str::random(10)),
                'customer_id' => $data['customer_id'],
                'restaurant_id' => $restaurant->id,
                'address_id' => $data['address_id'] ?? null,
                'status' => OrderStatus::Pending,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'tax' => $tax,
                'total' => $total,
                'notes' => $data['notes'] ?? null,
                'placed_at' => now(),
            ]);

            foreach ($lines as $line) {
                OrderItem::query()->create([
                    'order_id' => $order->id,
                    ...$line,
                ]);
            }

            $this->deliveries->create([
                'order_id' => $order->id,
                'status' => DeliveryStatus::Pending,
            ]);

            $method = $data['payment_method'] ?? 'cod';
            $this->payments->createForOrder($order, $method);

            return $this->orders->findWithRelations($order->id);
        });
    }

    public function updateStatus(int $id, string $status): Model
    {
        $orderStatus = OrderStatus::from($status);

        return DB::transaction(function () use ($id, $orderStatus) {
            $affected = Order::query()
                ->whereKey($id)
                ->update(['status' => $orderStatus]);

            if ($affected === 0) {
                throw new InvalidArgumentException("Order [{$id}] was not found.");
            }

            if (in_array($orderStatus, [OrderStatus::OutForDelivery, OrderStatus::Delivered], true)) {
                $delivery = $this->deliveries->findByOrderId($id);

                if ($delivery && $orderStatus === OrderStatus::OutForDelivery && $delivery->status === DeliveryStatus::Assigned) {
                    $delivery->update(['status' => DeliveryStatus::InTransit]);
                }

                if ($delivery && $orderStatus === OrderStatus::Delivered) {
                    $delivery->update([
                        'status' => DeliveryStatus::Delivered,
                        'delivered_at' => now(),
                    ]);
                    $this->payments->markCodPaidForOrder($id);
                }
            }

            return Order::query()
                ->select(['id', 'order_number', 'status', 'restaurant_id', 'customer_id', 'total'])
                ->findOrFail($id);
        });
    }
}
