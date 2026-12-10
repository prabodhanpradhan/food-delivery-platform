<?php

namespace App\Modules\Ordering\Repositories\Eloquent;

use App\Modules\Ordering\Contracts\Repositories\OrderRepositoryInterface;
use App\Modules\Ordering\Models\Order;
use App\Modules\Shared\Repositories\Eloquent\BaseRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;

class OrderRepository extends BaseRepository implements OrderRepositoryInterface
{
    private const LIST_COLUMNS = [
        'id',
        'order_number',
        'customer_id',
        'restaurant_id',
        'status',
        'total',
        'placed_at',
        'created_at',
    ];

    public function __construct(Order $model)
    {
        parent::__construct($model);
    }

    public function paginateForCustomer(int $customerId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->select(self::LIST_COLUMNS)
            ->where('customer_id', $customerId)
            ->with(['restaurant:id,name'])
            ->latest()
            ->paginate($perPage);
    }

    public function paginateForRestaurant(int $restaurantId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->select(self::LIST_COLUMNS)
            ->where('restaurant_id', $restaurantId)
            ->with(['customer:id,name'])
            ->latest()
            ->paginate($perPage);
    }

    public function paginateAll(int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->select(self::LIST_COLUMNS)
            ->with([
                'customer:id,name',
                'restaurant:id,name',
            ])
            ->latest()
            ->paginate($perPage);
    }

    public function findWithRelations(int $id): Model
    {
        return $this->model->newQuery()
            ->with([
                'restaurant:id,name,city',
                'items:id,order_id,name,quantity,unit_price,line_total',
                'address:id,label,line1,city',
                'delivery:id,order_id,rider_id,status,assigned_at,picked_up_at,delivered_at',
                'delivery.rider:id,name,phone',
                'payments:id,order_id,amount,method,status,transaction_ref',
                'customer:id,name,email,phone',
            ])
            ->findOrFail($id);
    }
}
