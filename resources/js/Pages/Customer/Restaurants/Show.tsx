import { FormEvent, useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { useCartCount } from '@/Contexts/CartCountContext';
import { addToCart as addToCartRequest } from '@/lib/cartApi';
import { MenuItem, PageProps, Restaurant } from '@/Types';

type Props = {
    restaurant: Restaurant;
    menuItems: MenuItem[];
};

export default function Show({ restaurant, menuItems }: Props) {
    const { auth } = usePage<PageProps>().props;
    const { setCartCount } = useCartCount();
    const [pendingId, setPendingId] = useState<number | null>(null);
    const [feedback, setFeedback] = useState<{ type: 'ok' | 'err'; text: string } | null>(null);

    const addToCart = async (event: FormEvent, menuItemId: number) => {
        event.preventDefault();
        if (pendingId !== null) {
            return;
        }

        setPendingId(menuItemId);
        setFeedback(null);
        setCartCount((current) => current + 1);

        try {
            const result = await addToCartRequest(menuItemId, 1);
            setCartCount(result.cart.count);
            setFeedback({ type: 'ok', text: 'Added to cart' });
        } catch (error) {
            setCartCount((current) => Math.max(0, current - 1));
            setFeedback({
                type: 'err',
                text: error instanceof Error ? error.message : 'Could not add to cart.',
            });
        } finally {
            setPendingId(null);
        }
    };

    return (
        <AppLayout>
            <div className="space-y-8">
                <div className="overflow-hidden rounded-3xl bg-white shadow-sm">
                    <div
                        className="h-56 bg-cover bg-center sm:h-72"
                        style={{
                            backgroundImage: `url(${restaurant.cover_image || 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?auto=format&fit=crop&w=1400&q=80'})`,
                        }}
                    />
                    <div className="space-y-3 p-6">
                        <Link
                            href="/restaurants"
                            className="text-sm font-medium text-orange-700 hover:underline"
                        >
                            ← All restaurants
                        </Link>
                        <h1 className="font-[family-name:var(--font-display)] text-3xl font-semibold tracking-tight">
                            {restaurant.name}
                        </h1>
                        <p className="max-w-2xl text-stone-600">
                            {restaurant.description || 'Fresh meals prepared to order.'}
                        </p>
                        <div className="flex flex-wrap gap-4 text-sm text-stone-500">
                            {restaurant.city && <span>{restaurant.city}</span>}
                            <span>{restaurant.delivery_time_minutes} min</span>
                            <span>Delivery ₹{restaurant.delivery_fee}</span>
                            <span>Min order ₹{restaurant.min_order_amount}</span>
                        </div>
                    </div>
                </div>

                <section className="space-y-4">
                    <div className="flex items-center justify-between gap-3">
                        <h2 className="text-xl font-semibold">Menu</h2>
                        {auth.user && (
                            <Link href="/cart" className="text-sm font-semibold text-orange-700 hover:underline">
                                View cart
                            </Link>
                        )}
                    </div>

                    {feedback && (
                        <p
                            className={`text-sm font-medium ${
                                feedback.type === 'ok' ? 'text-emerald-700' : 'text-red-600'
                            }`}
                        >
                            {feedback.text}
                        </p>
                    )}

                    <div className="divide-y divide-stone-200 overflow-hidden rounded-2xl border border-orange-100 bg-white">
                        {menuItems.map((item) => (
                            <div key={item.id} className="flex items-start justify-between gap-4 p-4">
                                <div>
                                    <h3 className="font-semibold text-stone-900">{item.name}</h3>
                                    {item.category && (
                                        <p className="text-xs font-medium uppercase tracking-wide text-orange-700">
                                            {item.category}
                                        </p>
                                    )}
                                    <p className="mt-1 text-sm text-stone-600">
                                        {item.description || 'Chef special.'}
                                    </p>
                                </div>
                                <div className="flex shrink-0 flex-col items-end gap-2">
                                    <p className="text-base font-semibold text-stone-900">₹{item.price}</p>
                                    {auth.user ? (
                                        <form onSubmit={(e) => addToCart(e, item.id)}>
                                            <button
                                                type="submit"
                                                disabled={pendingId === item.id}
                                                className="rounded-md bg-orange-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-orange-500 disabled:opacity-60"
                                            >
                                                {pendingId === item.id ? 'Adding…' : 'Add'}
                                            </button>
                                        </form>
                                    ) : (
                                        <Link
                                            href="/login"
                                            className="text-sm font-semibold text-orange-700 hover:underline"
                                        >
                                            Sign in to add
                                        </Link>
                                    )}
                                </div>
                            </div>
                        ))}
                    </div>
                </section>
            </div>
        </AppLayout>
    );
}
