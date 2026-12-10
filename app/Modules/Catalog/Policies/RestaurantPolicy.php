<?php

namespace App\Modules\Catalog\Policies;

use App\Models\User;
use App\Modules\Catalog\Models\Restaurant;
use App\Modules\Shared\Enums\UserRole;

class RestaurantPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Restaurant $restaurant): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, [UserRole::Admin, UserRole::RestaurantOwner], true);
    }

    public function update(User $user, Restaurant $restaurant): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        return $user->role === UserRole::RestaurantOwner
            && (int) $restaurant->owner_id === (int) $user->id;
    }

    public function delete(User $user, Restaurant $restaurant): bool
    {
        return $this->update($user, $restaurant);
    }

    public function manageMenu(User $user, Restaurant $restaurant): bool
    {
        return $this->update($user, $restaurant);
    }
}
