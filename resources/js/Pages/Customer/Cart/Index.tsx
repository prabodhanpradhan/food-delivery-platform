import { useState } from 'react';
import { Link } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { useCartCount } from '@/Contexts/CartCountContext';
import { clearCart, updateCartItem } from '@/lib/cartApi';

type CartItem = {
    menu_item_id: number;
    name: string;
    unit_price: number;
    quantity: number;
    line_total: number;
};

type CartState = {
    restaurant?: { id: number; name: string } | null;
    items: CartItem[];
    subtotal: number;
    delivery_fee: number;
    tax: number;
    total: number;
    meets_minimum: boolean;
    min_order_amount: number;
    count: number;
};

type Props = {
    cart: CartState;
};

export default function Index({ cart: initialCart }: Props) {
    const [cart, setCart] = useState(initialCart);
    const [busyKey, setBusyKey] = useState<string | null>(null);
    const [error, setError] = useState<string | null>(null);
    const { setCartCount } = useCartCount();

    const applyCart = (next: CartState) => {
        setCart(next);
        setCartCount(next.count);
    };

    const changeQty = async (menuItemId: number, quantity: number) => {
        setBusyKey(`item-${menuItemId}`);
        setError(null);
        try {
            const result = await updateCartItem(menuItemId, quantity);
            applyCart(result.cart as CartState);
        } catch (err) {
            setError(err instanceof Error ? err.message : 'Could not update cart.');
        } finally {
            setBusyKey(null);
        }
    };

    const onClear = async () => {
        setBusyKey('clear');
        setError(null);
        try {
            const result = await clearCart();
            applyCart(result.cart as CartState);
        } catch (err) {
            setError(err instanceof Error ? err.message : 'Could not clear cart.');
        } finally {
            setBusyKey(null);
        }
    };

    return (
        <AppLayout>
            <div className="space-y-6">
                <div className="flex items-center justify-between gap-3">
                    <div>
                        <h1 className="font-[family-name:var(--font-display)] text-3xl font-semibold">Cart</h1>
                        {cart.restaurant && (
                            <p className="mt-1 text-stone-600">From {cart.restaurant.name}</p>
                        )}
                    </div>
                    {cart.count > 0 && (
                        <button
                            type="button"
                            disabled={busyKey === 'clear'}
                            onClick={onClear}
                            className="text-sm font-medium text-stone-500 hover:text-red-600 disabled:opacity-60"
                        >
                            Clear cart
                        </button>
                    )}
                </div>

                {error && <p className="text-sm font-medium text-red-600">{error}</p>}

                {cart.count < 1 ? (
                    <div className="rounded-2xl border border-dashed border-stone-300 bg-white p-10 text-center">
                        <p className="text-stone-600">Your cart is empty.</p>
                        <Link
                            href="/restaurants"
                            className="mt-4 inline-flex rounded-md bg-orange-600 px-4 py-2 text-sm font-semibold text-white"
                        >
                            Browse restaurants
                        </Link>
                    </div>
                ) : (
                    <div className="grid gap-6 lg:grid-cols-[1.4fr_0.8fr]">
                        <div className="divide-y divide-stone-200 overflow-hidden rounded-2xl border border-orange-100 bg-white">
                            {cart.items.map((item) => (
                                <div key={item.menu_item_id} className="flex items-center justify-between gap-4 p-4">
                                    <div>
                                        <h3 className="font-semibold">{item.name}</h3>
                                        <p className="text-sm text-stone-500">₹{item.unit_price} each</p>
                                    </div>
                                    <div className="flex items-center gap-3">
                                        <button
                                            type="button"
                                            disabled={busyKey === `item-${item.menu_item_id}`}
                                            className="h-8 w-8 rounded-md border border-stone-300 disabled:opacity-60"
                                            onClick={() => changeQty(item.menu_item_id, item.quantity - 1)}
                                        >
                                            −
                                        </button>
                                        <span className="w-6 text-center font-semibold">{item.quantity}</span>
                                        <button
                                            type="button"
                                            disabled={busyKey === `item-${item.menu_item_id}`}
                                            className="h-8 w-8 rounded-md border border-stone-300 disabled:opacity-60"
                                            onClick={() => changeQty(item.menu_item_id, item.quantity + 1)}
                                        >
                                            +
                                        </button>
                                        <p className="w-20 text-right font-semibold">₹{item.line_total}</p>
                                    </div>
                                </div>
                            ))}
                        </div>

                        <aside className="h-fit space-y-4 rounded-2xl border border-orange-100 bg-white p-5">
                            <h2 className="text-lg font-semibold">Summary</h2>
                            <dl className="space-y-2 text-sm">
                                <div className="flex justify-between">
                                    <dt>Subtotal</dt>
                                    <dd>₹{cart.subtotal}</dd>
                                </div>
                                <div className="flex justify-between">
                                    <dt>Delivery</dt>
                                    <dd>₹{cart.delivery_fee}</dd>
                                </div>
                                <div className="flex justify-between">
                                    <dt>Tax</dt>
                                    <dd>₹{cart.tax}</dd>
                                </div>
                                <div className="flex justify-between border-t border-stone-200 pt-2 text-base font-semibold">
                                    <dt>Total</dt>
                                    <dd>₹{cart.total}</dd>
                                </div>
                            </dl>
                            {!cart.meets_minimum && (
                                <p className="text-sm text-red-600">
                                    Minimum order is ₹{cart.min_order_amount}.
                                </p>
                            )}
                            <Link
                                href="/checkout"
                                className={`block rounded-md px-4 py-2.5 text-center text-sm font-semibold text-white ${
                                    cart.meets_minimum
                                        ? 'bg-orange-600 hover:bg-orange-500'
                                        : 'pointer-events-none bg-stone-300'
                                }`}
                            >
                                Proceed to checkout
                            </Link>
                        </aside>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
