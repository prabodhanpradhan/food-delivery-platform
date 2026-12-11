<?php

namespace App\Modules\Delivery\Services;

use App\Models\User;
use App\Modules\Delivery\Contracts\Repositories\DeliveryRepositoryInterface;
use App\Modules\Ordering\Models\Order;
use App\Modules\Payments\Services\PaymentService;
use App\Modules\Shared\Enums\DeliveryStatus;
use App\Modules\Shared\Enums\OrderStatus;
use App\Modules\Shared\Enums\UserRole;
use App\Notifications\OrderStatusUpdated;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DeliveryService
{
    public function __construct(
        private readonly DeliveryRepositoryInterface $deliveries,
        private readonly PaymentService $payments,
    ) {}

    public function getById(int $id): Model
    {
        return $this->deliveries->findOrFail($id);
    }

    public function getByOrderId(int $orderId): Model
    {
        $delivery = $this->deliveries->findByOrderId($orderId);

        if ($delivery === null) {
            throw new InvalidArgumentException("Delivery for order [{$orderId}] not found.");
        }

        return $delivery;
    }

    public function pendingUnassigned(?int $restaurantId = null): Collection
    {
        return $this->deliveries->pendingUnassigned($restaurantId);
    }

    public function listForRider(int $riderId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->deliveries->paginateForRider($riderId, $perPage);
    }

    public function assignRider(int $id, int $riderId): Model
    {
        return DB::transaction(function () use ($id, $riderId) {
            $delivery = $this->deliveries->findOrFail($id);
            $order = Order::query()
                ->with(['customer:id,name,email,phone', 'restaurant:id,name', 'delivery.rider:id,name,phone'])
                ->findOrFail($delivery->order_id);

            if ($order->status !== OrderStatus::Ready) {
                throw new InvalidArgumentException('Assign a rider only after the kitchen marks the order ready.');
            }

            if ($delivery->rider_id !== null) {
                throw new InvalidArgumentException('A rider is already assigned to this delivery.');
            }

            $rider = User::query()->findOrFail($riderId);
            if ($rider->role !== UserRole::Rider) {
                throw new InvalidArgumentException('Selected user is not a rider.');
            }

            $delivery = $this->deliveries->update($id, [
                'rider_id' => $riderId,
                'status' => DeliveryStatus::Assigned,
                'assigned_at' => now(),
            ]);

            $order->load(['customer:id,name,email,phone', 'restaurant:id,name', 'delivery.rider:id,name,phone']);

            if ($order->customer) {
                $order->customer->notify(new OrderStatusUpdated($order, OrderStatus::Ready, [
                    'extra' => 'Rider '.$rider->name.' has been assigned and will pick up soon.',
                ]));
            }

            return $delivery;
        });
    }

    public function updateStatus(int $id, string $status): Model
    {
        $deliveryStatus = DeliveryStatus::from($status);

        return DB::transaction(function () use ($id, $deliveryStatus) {
            $current = $this->deliveries->findOrFail($id);
            $this->assertDeliveryTransition($current->status, $deliveryStatus);

            $payload = ['status' => $deliveryStatus];

            if ($deliveryStatus === DeliveryStatus::PickedUp) {
                $payload['picked_up_at'] = now();
            }

            if ($deliveryStatus === DeliveryStatus::Delivered) {
                $payload['delivered_at'] = now();
            }

            $delivery = $this->deliveries->update($id, $payload);

            $orderStatus = null;

            if (in_array($deliveryStatus, [DeliveryStatus::PickedUp, DeliveryStatus::InTransit], true)) {
                $orderStatus = OrderStatus::OutForDelivery;
                Order::query()->whereKey($delivery->order_id)->update([
                    'status' => $orderStatus,
                ]);
            }

            if ($deliveryStatus === DeliveryStatus::Delivered) {
                $orderStatus = OrderStatus::Delivered;
                Order::query()->whereKey($delivery->order_id)->update([
                    'status' => $orderStatus,
                ]);

                $this->payments->markCodPaidForOrder((int) $delivery->order_id);
            }

            if ($orderStatus !== null) {
                $order = Order::query()
                    ->with(['customer:id,name,email,phone', 'restaurant:id,name', 'delivery.rider:id,name,phone'])
                    ->find($delivery->order_id);

                if ($order?->customer) {
                    $order->customer->notify(new OrderStatusUpdated($order, $orderStatus));
                }
            }

            return $this->deliveries->findOrFail($id);
        });
    }

    private function assertDeliveryTransition(mixed $current, DeliveryStatus $next): void
    {
        $currentValue = $current instanceof DeliveryStatus ? $current : DeliveryStatus::tryFrom((string) $current);

        $allowed = match ($currentValue) {
            DeliveryStatus::Assigned => [DeliveryStatus::PickedUp],
            DeliveryStatus::PickedUp => [DeliveryStatus::InTransit],
            DeliveryStatus::InTransit => [DeliveryStatus::Delivered],
            default => [],
        };

        if (! in_array($next, $allowed, true)) {
            throw new InvalidArgumentException(
                'Invalid delivery status move from '.($currentValue?->value ?? 'unknown').' to '.$next->value.'.',
            );
        }
    }
}
