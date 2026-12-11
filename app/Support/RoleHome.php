<?php

namespace App\Support;

use App\Models\User;
use App\Modules\Shared\Enums\UserRole;

class RoleHome
{
    public static function routeName(?User $user): string
    {
        $role = $user?->role;

        return match ($role) {
            UserRole::RestaurantOwner => 'owner.dashboard',
            UserRole::Rider => 'rider.dashboard',
            UserRole::Admin => 'admin.dashboard',
            default => 'restaurants.index',
        };
    }
}
