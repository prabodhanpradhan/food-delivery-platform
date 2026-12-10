import { FormEvent } from 'react';
import { Link, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';

type Address = {
    id: number;
    label: string;
    line1: string;
    city: string;
    is_default: boolean;
};

type Props = {
    cart: {
        restaurant?: { name: string } | null;
        items: Array<{ name: string; quantity: number; line_total: number }>;
        subtotal: number;
        delivery_fee: number;
        tax: number;
        total: number;
    };
    addresses: Address[];
    paymentOptions: {
        razorpay_enabled: boolean;
        razorpay_mock: boolean;
        stripe_enabled: boolean;
        card_enabled: boolean;
        driver: string;
        test_mode: boolean;
    };
};

export default function Index({ cart, addresses, paymentOptions }: Props) {
    const defaultAddress = addresses.find((a) => a.is_default)?.id ?? addresses[0]?.id ?? '';
    const { data, setData, post, processing, errors } = useForm({
        address_id: String(defaultAddress),
        payment_method: 'cod',
        notes: '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        post('/checkout');
    };

    const cardLabel = paymentOptions.razorpay_mock
        ? 'Online payment (Beeceptor Razorpay sandbox)'
        : paymentOptions.razorpay_enabled
          ? 'Card / UPI / wallets (Razorpay test)'
          : paymentOptions.stripe_enabled
            ? 'Card (Stripe test)'
            : 'Online payment (add Razorpay keys)';

    return (
        <AppLayout>
            <div className="mx-auto max-w-3xl space-y-6">
                <div>
                    <h1 className="font-[family-name:var(--font-display)] text-3xl font-semibold">Checkout</h1>
                    <p className="mt-1 text-stone-600">
                        {cart.restaurant?.name ? `Ordering from ${cart.restaurant.name}` : 'Complete your order'}
                    </p>
                </div>

                {addresses.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-stone-300 bg-white p-8 text-center">
                        <p className="text-stone-600">Add a delivery address before checkout.</p>
                        <Link
                            href="/addresses"
                            className="mt-4 inline-flex rounded-md bg-orange-600 px-4 py-2 text-sm font-semibold text-white"
                        >
                            Manage addresses
                        </Link>
                    </div>
                ) : (
                    <form onSubmit={submit} className="grid gap-6 lg:grid-cols-[1.2fr_0.8fr]">
                        <div className="space-y-4 rounded-2xl border border-orange-100 bg-white p-5">
                            <h2 className="font-semibold">Delivery address</h2>
                            <div className="space-y-3">
                                {addresses.map((address) => (
                                    <label
                                        key={address.id}
                                        className="flex cursor-pointer gap-3 rounded-xl border border-stone-200 p-3 hover:border-orange-300"
                                    >
                                        <input
                                            type="radio"
                                            name="address_id"
                                            value={address.id}
                                            checked={String(data.address_id) === String(address.id)}
                                            onChange={() => setData('address_id', String(address.id))}
                                        />
                                        <span>
                                            <span className="block font-medium capitalize">{address.label}</span>
                                            <span className="text-sm text-stone-600">
                                                {address.line1}, {address.city}
                                            </span>
                                        </span>
                                    </label>
                                ))}
                            </div>
                            {errors.address_id && (
                                <p className="text-sm text-red-600">{errors.address_id}</p>
                            )}

                            <div>
                                <label className="mb-1 block text-sm font-medium">Payment</label>
                                <select
                                    value={data.payment_method}
                                    onChange={(e) => setData('payment_method', e.target.value)}
                                    className="w-full rounded-md border border-stone-300 px-3 py-2"
                                >
                                    <option value="cod">Cash on delivery</option>
                                    <option value="card">{cardLabel}</option>
                                </select>
                                {data.payment_method === 'card' && (
                                    <p className="mt-2 text-xs text-stone-500">
                                        {paymentOptions.razorpay_mock
                                            ? 'Next step: Beeceptor Razorpay sandbox payment (no real keys / no real money).'
                                            : paymentOptions.razorpay_enabled
                                              ? 'Next step: Razorpay Checkout (free test mode) — cards, UPI, wallets.'
                                              : paymentOptions.stripe_enabled
                                                ? 'Next step: Stripe Payment Element (test mode).'
                                                : 'Enable RAZORPAY_MOCK or add RAZORPAY_KEY / RAZORPAY_SECRET.'}
                                    </p>
                                )}
                                {data.payment_method === 'card' && !paymentOptions.card_enabled && (
                                    <p className="mt-1 text-xs font-medium text-red-600">
                                        Online payment is disabled until a gateway/sandbox is configured.
                                    </p>
                                )}
                            </div>

                            <div>
                                <label className="mb-1 block text-sm font-medium">Notes</label>
                                <textarea
                                    value={data.notes}
                                    onChange={(e) => setData('notes', e.target.value)}
                                    className="min-h-24 w-full rounded-md border border-stone-300 px-3 py-2"
                                    placeholder="Landmark, gate code, spice level..."
                                />
                            </div>
                        </div>

                        <aside className="h-fit space-y-4 rounded-2xl border border-orange-100 bg-white p-5">
                            <h2 className="font-semibold">Order summary</h2>
                            <ul className="space-y-2 text-sm">
                                {cart.items.map((item, index) => (
                                    <li key={index} className="flex justify-between gap-3">
                                        <span>
                                            {item.name} × {item.quantity}
                                        </span>
                                        <span>₹{item.line_total}</span>
                                    </li>
                                ))}
                            </ul>
                            <dl className="space-y-2 border-t border-stone-200 pt-3 text-sm">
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
                                <div className="flex justify-between text-base font-semibold">
                                    <dt>Total</dt>
                                    <dd>₹{cart.total}</dd>
                                </div>
                            </dl>
                            <button
                                type="submit"
                                disabled={processing || (data.payment_method === 'card' && !paymentOptions.card_enabled)}
                                className="w-full rounded-md bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-500 disabled:opacity-60"
                            >
                                {processing
                                    ? 'Placing order…'
                                    : data.payment_method === 'card'
                                      ? 'Continue to payment'
                                      : 'Place order'}
                            </button>
                        </aside>
                    </form>
                )}
            </div>
        </AppLayout>
    );
}
