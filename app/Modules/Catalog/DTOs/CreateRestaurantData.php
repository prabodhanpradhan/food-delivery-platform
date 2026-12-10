<?php

namespace App\Modules\Catalog\DTOs;

final readonly class CreateRestaurantData
{
    public function __construct(
        public string $name,
        public string $slug = '',
        public ?string $description = null,
        public ?int $ownerId = null,
        public ?string $phone = null,
        public ?string $email = null,
        public ?string $addressLine = null,
        public ?string $city = null,
        public bool $isActive = true,
        public float $deliveryFee = 0,
        public float $minOrderAmount = 0,
        public int $deliveryTimeMinutes = 30,
    ) {}

    public static function fromArray(array $payload): self
    {
        return new self(
            name: $payload['name'],
            slug: $payload['slug'] ?? '',
            description: $payload['description'] ?? null,
            ownerId: isset($payload['owner_id']) ? (int) $payload['owner_id'] : null,
            phone: $payload['phone'] ?? null,
            email: $payload['email'] ?? null,
            addressLine: $payload['address_line'] ?? null,
            city: $payload['city'] ?? null,
            isActive: (bool) ($payload['is_active'] ?? true),
            deliveryFee: (float) ($payload['delivery_fee'] ?? 0),
            minOrderAmount: (float) ($payload['min_order_amount'] ?? 0),
            deliveryTimeMinutes: (int) ($payload['delivery_time_minutes'] ?? 30),
        );
    }

    public function toArray(): array
    {
        return [
            'owner_id' => $this->ownerId,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'phone' => $this->phone,
            'email' => $this->email,
            'address_line' => $this->addressLine,
            'city' => $this->city,
            'is_active' => $this->isActive,
            'delivery_fee' => $this->deliveryFee,
            'min_order_amount' => $this->minOrderAmount,
            'delivery_time_minutes' => $this->deliveryTimeMinutes,
        ];
    }
}
