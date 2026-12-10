<?php

namespace App\Modules\Shared\Enums;

enum UserRole: string
{
    case Customer = 'customer';
    case RestaurantOwner = 'restaurant_owner';
    case Rider = 'rider';
    case Admin = 'admin';
}
