import { Link, router } from '@inertiajs/react';
import { useEffect } from 'react';
import AppLayout from '@/Layouts/AppLayout';

type Props = {
    order: {
        id: number;
        order_number: string;
        status: string;
        subtotal: string | number;
        delivery_fee: string | number;
        tax: string | number;
        total: string | number;
        notes?: string | null;
        restaurant?: { id: number; name: string } | null;
        address?: { label: string; line1: string; city: string } | null;
        items: Array<{ name: string; quantity: number; line_total: string | number }>;
        delivery?: {
            status?: string;
            rider?: { name: string; phone?: string | null } | null;
            assigned_at?: string | null;
            picked_up_at?: string | null;
            delivered_at?: string | null;
        } | null;
        payments: Array<{ method: string; status: string; amount: string | number }>;
    };
};

const steps = ['pending', 'confirmed', 'preparing', 'ready', 'out_for_delivery', 'delivered'];

export default function Show({ order }: Props) {
    const currentIndex = Math.max(0, steps.indexOf(order.status));
    const isOpen = !['delivered', 'cancelled'].includes(order.status);

    useEffect(() => {
        if (!isOpen) {
            return;
        }

        const timer = window.setInterval(() => {
            router.reload({ only: ['order'], preserveScroll: true });
        }, 8000);

        return () => window.clearInterval(timer);
    }, [isOpen, order.id]);

    return (
        <AppLayout>
            <div className="space-y-6">
                <div>
                    <Link href="/orders" className="text-sm font-medium text-orange-700 hover:underline">
                        ← All orders
                    </Link>
                    <h1 className="mt-2 font-[family-name:var(--font-display)] text-3xl font-semibold">
                        {order.order_number}
                    </h1>
                    <p className="text-stone-600">
                        {order.restaurant?.name} · Status:{' '}
                        <span className="font-semibold">{order.status.replaceAll('_', ' ')}</span>
                    </p>
                    {isOpen && (
                        <p className="mt-1 text-xs text-stone-500">Live tracking refreshes every few seconds.</p>
                    )}
                </div>

                <section className="rounded-2xl border border-orange-100 bg-white p-5">
                    <h2 className="mb-4 font-semibold">Tracking</h2>
                    <ol className="grid gap-2 sm:grid-cols-3 lg:grid-cols-6">
                        {steps.map((step, index) => (
                            <li
                                key={step}
                                className={`rounded-lg px-2 py-3 text-center text-xs font-semibold capitalize ${
                                    index <= currentIndex
                                        ? 'bg-orange-500 text-white'
                                        : 'bg-stone-100 text-stone-500'
                                }`}
                            >
                                {step.replaceAll('_', ' ')}
                            </li>
                        ))}
                    </ol>
                    {order.delivery && (
                        <div className="mt-4 space-y-1 text-sm text-stone-600">
                            <p>Delivery: {order.delivery.status ?? 'pending'}</p>
                            {order.delivery.rider && (
                                <p>
                                    Rider: {order.delivery.rider.name}
                                    {order.delivery.rider.phone ? ` · ${order.delivery.rider.phone}` : ''}
                                </p>
                            )}
                        </div>
                    )}
                </section>

                <div className="grid gap-6 lg:grid-cols-2">
                    <section className="rounded-2xl border border-orange-100 bg-white p-5">
                        <h2 className="mb-3 font-semibold">Items</h2>
                        <ul className="space-y-2 text-sm">
                            {order.items.map((item, index) => (
                                <li key={index} className="flex justify-between gap-3">
                                    <span>
                                        {item.name} × {item.quantity}
                                    </span>
                                    <span>₹{item.line_total}</span>
                                </li>
                            ))}
                        </ul>
                        <dl className="mt-4 space-y-1 border-t border-stone-200 pt-3 text-sm">
                            <div className="flex justify-between">
                                <dt>Subtotal</dt>
                                <dd>₹{order.subtotal}</dd>
                            </div>
                            <div className="flex justify-between">
                                <dt>Delivery</dt>
                                <dd>₹{order.delivery_fee}</dd>
                            </div>
                            <div className="flex justify-between">
                                <dt>Tax</dt>
                                <dd>₹{order.tax}</dd>
                            </div>
                            <div className="flex justify-between font-semibold">
                                <dt>Total</dt>
                                <dd>₹{order.total}</dd>
                            </div>
                        </dl>
                    </section>

                    <section className="space-y-4">
                        <div className="rounded-2xl border border-orange-100 bg-white p-5">
                            <h2 className="mb-2 font-semibold">Delivery address</h2>
                            {order.address ? (
                                <p className="text-sm text-stone-600">
                                    <span className="font-medium capitalize text-stone-900">
                                        {order.address.label}
                                    </span>
                                    <br />
                                    {order.address.line1}, {order.address.city}
                                </p>
                            ) : (
                                <p className="text-sm text-stone-500">No address on file.</p>
                            )}
                        </div>
                        <div className="rounded-2xl border border-orange-100 bg-white p-5">
                            <h2 className="mb-2 font-semibold">Payment</h2>
                            {order.payments.map((payment) => (
                                <p key={payment.method + payment.status} className="text-sm text-stone-600">
                                    {payment.method.toUpperCase()} · {payment.status} · ₹{payment.amount}
                                </p>
                            ))}
                            {order.payments.some(
                                (payment) => payment.method === 'card' && payment.status === 'pending',
                            ) && (
                                <Link
                                    href={`/orders/${order.id}/pay`}
                                    className="mt-3 inline-flex rounded-md bg-orange-600 px-3 py-2 text-sm font-semibold text-white hover:bg-orange-500"
                                >
                                    Complete payment
                                </Link>
                            )}
                        </div>
                    </section>
                </div>
            </div>
        </AppLayout>
    );
}
