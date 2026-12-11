<?php

namespace App\Modules\Ordering\Policies;

use App\Models\User;
use App\Modules\Ordering\Models\Order;
use App\Modules\Shared\Enums\UserRole;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Order $order): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        if ($user->role === UserRole::Customer) {
            return (int) $order->customer_id === (int) $user->id;
        }

        if ($user->role === UserRole::RestaurantOwner) {
            return $this->ownsRestaurantOrder($user, $order);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, [UserRole::Customer, UserRole::Admin], true);
    }

    public function updateStatus(User $user, Order $order): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        if ($user->role === UserRole::RestaurantOwner) {
            return $this->ownsRestaurantOrder($user, $order);
        }

        return false;
    }

    private function ownsRestaurantOrder(User $user, Order $order): bool
    {
        if ($order->relationLoaded('restaurant') && $order->restaurant) {
            return (int) $order->restaurant->owner_id === (int) $user->id;
        }

        return $order->restaurant()
            ->where('owner_id', $user->id)
            ->exists();
    }
}
