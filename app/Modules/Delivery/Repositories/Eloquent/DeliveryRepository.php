<?php

namespace App\Modules\Delivery\Repositories\Eloquent;

use App\Modules\Delivery\Contracts\Repositories\DeliveryRepositoryInterface;
use App\Modules\Delivery\Models\Delivery;
use App\Modules\Shared\Enums\DeliveryStatus;
use App\Modules\Shared\Enums\OrderStatus;
use App\Modules\Shared\Repositories\Eloquent\BaseRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class DeliveryRepository extends BaseRepository implements DeliveryRepositoryInterface
{
    public function __construct(Delivery $model)
    {
        parent::__construct($model);
    }

    public function findByOrderId(int $orderId): ?Model
    {
        return $this->model->newQuery()
            ->with([
                'order:id,order_number,total,restaurant_id,customer_id,address_id',
                'order.restaurant:id,name',
                'order.customer:id,name',
                'order.address:id,line1,city',
                'rider:id,name,phone',
            ])
            ->where('order_id', $orderId)
            ->first();
    }

    public function pendingUnassigned(?int $restaurantId = null): Collection
    {
        return $this->model->newQuery()
            ->select(['id', 'order_id', 'rider_id', 'status', 'created_at'])
            ->with([
                'order:id,order_number,total,status,restaurant_id,customer_id,address_id',
                'order.restaurant:id,name',
                'order.customer:id,name',
                'order.address:id,line1,city',
            ])
            ->whereNull('rider_id')
            ->where('status', DeliveryStatus::Pending)
            ->whereHas('order', function ($query) use ($restaurantId) {
                $query->where('status', OrderStatus::Ready);
                if ($restaurantId !== null) {
                    $query->where('restaurant_id', $restaurantId);
                }
            })
            ->latest()
            ->limit(30)
            ->get();
    }

    public function paginateForRider(int $riderId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->select(['id', 'order_id', 'rider_id', 'status', 'assigned_at', 'picked_up_at', 'delivered_at', 'created_at'])
            ->with([
                'order:id,order_number,total,restaurant_id,customer_id,address_id',
                'order.restaurant:id,name',
                'order.customer:id,name',
                'order.address:id,line1,city',
            ])
            ->where('rider_id', $riderId)
            ->latest()
            ->paginate($perPage);
    }
}
