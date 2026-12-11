<?php

namespace App\Modules\Delivery\Policies;

use App\Models\User;
use App\Modules\Delivery\Models\Delivery;
use App\Modules\Shared\Enums\UserRole;

class DeliveryPolicy
{
    public function view(User $user, Delivery $delivery): bool
    {
        if (in_array($user->role, [UserRole::Admin, UserRole::Rider], true)) {
            return true;
        }

        if ($user->role === UserRole::Customer) {
            return (int) $delivery->order?->customer_id === (int) $user->id
                || (int) $delivery->order()->value('customer_id') === (int) $user->id;
        }

        return false;
    }

    public function assign(User $user, ?Delivery $delivery = null): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        if ($user->role !== UserRole::RestaurantOwner || $delivery === null) {
            return false;
        }

        $ownerId = $delivery->order?->restaurant?->owner_id
            ?? $delivery->order()?->restaurant()?->value('owner_id');

        return (int) $ownerId === (int) $user->id;
    }

    public function updateStatus(User $user, Delivery $delivery): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        return $user->role === UserRole::Rider
            && (int) $delivery->rider_id === (int) $user->id;
    }
}
