import { apiFetch } from '@/lib/http';

export type CartResponse = {
    cart: {
        restaurant_id?: number | null;
        restaurant?: { id: number; name: string; min_order_amount?: number; delivery_fee?: number } | null;
        items: Array<{
            menu_item_id: number;
            name: string;
            unit_price: number;
            quantity: number;
            line_total: number;
        }>;
        subtotal: number;
        delivery_fee: number;
        tax: number;
        total: number;
        min_order_amount: number;
        meets_minimum: boolean;
        count: number;
    };
    message?: string;
};

export function addToCart(menuItemId: number, quantity = 1): Promise<CartResponse> {
    return apiFetch<CartResponse>('/cart/items', {
        method: 'POST',
        body: JSON.stringify({ menu_item_id: menuItemId, quantity }),
    });
}

export function updateCartItem(menuItemId: number, quantity: number): Promise<CartResponse> {
    return apiFetch<CartResponse>(`/cart/items/${menuItemId}`, {
        method: 'PATCH',
        body: JSON.stringify({ quantity }),
    });
}

export function removeCartItem(menuItemId: number): Promise<CartResponse> {
    return apiFetch<CartResponse>(`/cart/items/${menuItemId}`, {
        method: 'DELETE',
    });
}

export function clearCart(): Promise<CartResponse> {
    return apiFetch<CartResponse>('/cart', {
        method: 'DELETE',
    });
}
