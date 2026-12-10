<?php

namespace App\Modules\Ordering\Services;

use App\Modules\Catalog\Contracts\Repositories\MenuItemRepositoryInterface;
use App\Modules\Catalog\Contracts\Repositories\RestaurantRepositoryInterface;
use Illuminate\Support\Facades\Session;
use InvalidArgumentException;

class CartService
{
    private const SESSION_KEY = 'cart';

    public function __construct(
        private readonly MenuItemRepositoryInterface $menuItems,
        private readonly RestaurantRepositoryInterface $restaurants,
    ) {}

    public function get(): array
    {
        $cart = Session::get(self::SESSION_KEY, [
            'restaurant_id' => null,
            'items' => [],
        ]);

        return $this->withTotals($cart);
    }

    public function itemCount(): int
    {
        return collect($this->raw()['items'] ?? [])->sum(
            fn (array $item) => (int) ($item['quantity'] ?? 0),
        );
    }

    public function add(int $menuItemId, int $quantity = 1): array
    {
        $menuItem = $this->menuItems->findAvailable($menuItemId);

        if ($menuItem === null) {
            throw new InvalidArgumentException('Menu item is unavailable.');
        }

        $cart = $this->raw();

        if ($cart['restaurant_id'] !== null && (int) $cart['restaurant_id'] !== (int) $menuItem->restaurant_id) {
            throw new InvalidArgumentException('Clear your cart before ordering from another restaurant.');
        }

        $cart['restaurant_id'] = (int) $menuItem->restaurant_id;
        $existingQty = (int) ($cart['items'][$menuItemId]['quantity'] ?? 0);
        $cart['items'][$menuItemId] = [
            'menu_item_id' => $menuItem->id,
            'name' => $menuItem->name,
            'unit_price' => (float) $menuItem->price,
            'quantity' => $existingQty + max(1, $quantity),
        ];

        Session::put(self::SESSION_KEY, $cart);

        return $this->get();
    }

    public function update(int $menuItemId, int $quantity): array
    {
        $cart = $this->raw();

        if (! isset($cart['items'][$menuItemId])) {
            throw new InvalidArgumentException('Item is not in the cart.');
        }

        if ($quantity <= 0) {
            unset($cart['items'][$menuItemId]);
        } else {
            $cart['items'][$menuItemId]['quantity'] = $quantity;
        }

        if ($cart['items'] === []) {
            $cart['restaurant_id'] = null;
        }

        Session::put(self::SESSION_KEY, $cart);

        return $this->get();
    }

    public function remove(int $menuItemId): array
    {
        return $this->update($menuItemId, 0);
    }

    public function clear(): void
    {
        Session::forget(self::SESSION_KEY);
    }

    public function toOrderPayload(int $customerId, ?int $addressId, ?string $notes, string $paymentMethod): array
    {
        $cart = $this->get();

        if (empty($cart['items']) || empty($cart['restaurant_id'])) {
            throw new InvalidArgumentException('Your cart is empty.');
        }

        return [
            'customer_id' => $customerId,
            'restaurant_id' => $cart['restaurant_id'],
            'address_id' => $addressId,
            'notes' => $notes,
            'payment_method' => $paymentMethod,
            'items' => collect($cart['items'])
                ->map(fn (array $item) => [
                    'menu_item_id' => $item['menu_item_id'],
                    'quantity' => $item['quantity'],
                ])
                ->values()
                ->all(),
        ];
    }

    private function raw(): array
    {
        return Session::get(self::SESSION_KEY, [
            'restaurant_id' => null,
            'items' => [],
        ]);
    }

    private function withTotals(array $cart): array
    {
        $items = collect($cart['items'] ?? [])
            ->map(function (array $item) {
                $lineTotal = round(((float) $item['unit_price']) * ((int) $item['quantity']), 2);

                return [
                    ...$item,
                    'line_total' => $lineTotal,
                ];
            })
            ->values();

        $subtotal = round($items->sum('line_total'), 2);
        $restaurant = null;
        $deliveryFee = 0.0;
        $minOrderAmount = 0.0;

        if (! empty($cart['restaurant_id'])) {
            $restaurantModel = $this->restaurants->find((int) $cart['restaurant_id']);
            if ($restaurantModel) {
                $restaurant = [
                    'id' => $restaurantModel->id,
                    'name' => $restaurantModel->name,
                    'min_order_amount' => $restaurantModel->min_order_amount,
                    'delivery_fee' => $restaurantModel->delivery_fee,
                ];
                $deliveryFee = (float) $restaurantModel->delivery_fee;
                $minOrderAmount = (float) $restaurantModel->min_order_amount;
            }
        }

        $tax = round($subtotal * 0.05, 2);
        $total = round($subtotal + $deliveryFee + $tax, 2);

        return [
            'restaurant_id' => $cart['restaurant_id'] ?? null,
            'restaurant' => $restaurant,
            'items' => $items->all(),
            'subtotal' => $subtotal,
            'delivery_fee' => $deliveryFee,
            'tax' => $tax,
            'total' => $total,
            'min_order_amount' => $minOrderAmount,
            'meets_minimum' => $subtotal >= $minOrderAmount,
            'count' => $items->sum('quantity'),
        ];
    }
}
