<?php

namespace App\Modules\Catalog\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RestaurantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'owner_id' => $this->owner_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'cover_image' => $this->cover_image,
            'phone' => $this->phone,
            'email' => $this->email,
            'address_line' => $this->address_line,
            'city' => $this->city,
            'delivery_time_minutes' => $this->delivery_time_minutes,
            'delivery_fee' => $this->delivery_fee,
            'min_order_amount' => $this->min_order_amount,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
