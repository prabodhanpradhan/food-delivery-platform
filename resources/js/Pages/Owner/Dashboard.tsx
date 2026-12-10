import { router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';

type OrderRow = {
    id: number;
    order_number: string;
    status: string;
    total: string | number;
    customer?: { name: string } | null;
};

type Props = {
    restaurant: { id: number; name: string } | null;
    orders: { data: OrderRow[] };
};

const nextStatuses = ['confirmed', 'preparing', 'ready', 'out_for_delivery', 'delivered'];

export default function Dashboard({ restaurant, orders }: Props) {
    return (
        <AppLayout>
            <div className="space-y-6">
                <div>
                    <h1 className="font-[family-name:var(--font-display)] text-3xl font-semibold">
                        Owner dashboard
                    </h1>
                    <p className="mt-1 text-stone-600">
                        {restaurant ? restaurant.name : 'No restaurant linked to this account yet.'}
                    </p>
                </div>

                {restaurant && (
                    <div className="overflow-hidden rounded-2xl border border-orange-100 bg-white">
                        <ul className="divide-y divide-stone-200">
                            {orders.data.length === 0 && (
                                <li className="p-8 text-center text-stone-500">No orders yet.</li>
                            )}
                            {orders.data.map((order) => (
                                <li key={order.id} className="flex flex-wrap items-center justify-between gap-3 p-4">
                                    <div>
                                        <p className="font-semibold">{order.order_number}</p>
                                        <p className="text-sm text-stone-500">
                                            {order.customer?.name ?? 'Customer'} · {order.status} · ₹
                                            {order.total}
                                        </p>
                                    </div>
                                    <div className="flex flex-wrap gap-2">
                                        {nextStatuses.map((status) => (
                                            <button
                                                key={status}
                                                type="button"
                                                onClick={() =>
                                                    router.patch(`/owner/orders/${order.id}/status`, {
                                                        status,
                                                    })
                                                }
                                                className="rounded-md border border-stone-300 px-2.5 py-1 text-xs font-semibold capitalize hover:border-orange-400 hover:text-orange-700"
                                            >
                                                {status.replaceAll('_', ' ')}
                                            </button>
                                        ))}
                                    </div>
                                </li>
                            ))}
                        </ul>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
