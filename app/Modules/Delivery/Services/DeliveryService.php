<?php

namespace App\Modules\Delivery\Services;

use App\Modules\Delivery\Contracts\Repositories\DeliveryRepositoryInterface;
use App\Modules\Ordering\Models\Order;
use App\Modules\Payments\Services\PaymentService;
use App\Modules\Shared\Enums\DeliveryStatus;
use App\Modules\Shared\Enums\OrderStatus;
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

    public function pendingUnassigned(): Collection
    {
        return $this->deliveries->pendingUnassigned();
    }

    public function listForRider(int $riderId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->deliveries->paginateForRider($riderId, $perPage);
    }

    public function assignRider(int $id, int $riderId): Model
    {
        return DB::transaction(function () use ($id, $riderId) {
            $delivery = $this->deliveries->update($id, [
                'rider_id' => $riderId,
                'status' => DeliveryStatus::Assigned,
                'assigned_at' => now(),
            ]);

            Order::query()->whereKey($delivery->order_id)->update([
                'status' => OrderStatus::OutForDelivery,
            ]);

            return $this->deliveries->findOrFail($id);
        });
    }

    public function updateStatus(int $id, string $status): Model
    {
        $deliveryStatus = DeliveryStatus::from($status);

        return DB::transaction(function () use ($id, $deliveryStatus) {
            $payload = ['status' => $deliveryStatus];

            if ($deliveryStatus === DeliveryStatus::PickedUp) {
                $payload['picked_up_at'] = now();
            }

            if ($deliveryStatus === DeliveryStatus::Delivered) {
                $payload['delivered_at'] = now();
            }

            $delivery = $this->deliveries->update($id, $payload);

            if ($deliveryStatus === DeliveryStatus::InTransit) {
                Order::query()->whereKey($delivery->order_id)->update([
                    'status' => OrderStatus::OutForDelivery,
                ]);
            }

            if ($deliveryStatus === DeliveryStatus::Delivered) {
                Order::query()->whereKey($delivery->order_id)->update([
                    'status' => OrderStatus::Delivered,
                ]);

                $this->payments->markCodPaidForOrder((int) $delivery->order_id);
            }

            return $this->deliveries->findOrFail($id);
        });
    }
}
