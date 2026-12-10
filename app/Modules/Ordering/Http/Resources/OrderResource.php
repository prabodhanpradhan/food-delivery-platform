<?php

namespace App\Modules\Ordering\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'customer_id' => $this->customer_id,
            'restaurant_id' => $this->restaurant_id,
            'restaurant' => $this->whenLoaded('restaurant', fn () => [
                'id' => $this->restaurant->id,
                'name' => $this->restaurant->name,
                'slug' => $this->restaurant->slug,
            ]),
            'address_id' => $this->address_id,
            'status' => $this->status?->value ?? $this->status,
            'subtotal' => $this->subtotal,
            'delivery_fee' => $this->delivery_fee,
            'tax' => $this->tax,
            'total' => $this->total,
            'notes' => $this->notes,
            'placed_at' => $this->placed_at?->toIso8601String(),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'delivery' => $this->whenLoaded('delivery', fn () => [
                'id' => $this->delivery?->id,
                'status' => $this->delivery?->status?->value,
                'rider_id' => $this->delivery?->rider_id,
            ]),
            'payments' => $this->whenLoaded('payments', fn () => $this->payments->map(fn ($payment) => [
                'id' => $payment->id,
                'amount' => $payment->amount,
                'method' => $payment->method,
                'status' => $payment->status?->value ?? $payment->status,
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
