import { Link } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';

type OrderRow = {
    id: number;
    order_number: string;
    status: string;
    total: string | number;
    placed_at?: string | null;
    restaurant?: { name: string } | null;
};

type Props = {
    orders: {
        data: OrderRow[];
    };
};

export default function Index({ orders }: Props) {
    return (
        <AppLayout>
            <div className="space-y-6">
                <h1 className="font-[family-name:var(--font-display)] text-3xl font-semibold">Your orders</h1>

                <div className="overflow-hidden rounded-2xl border border-orange-100 bg-white">
                    {orders.data.length === 0 ? (
                        <p className="p-8 text-center text-stone-500">No orders yet.</p>
                    ) : (
                        <ul className="divide-y divide-stone-200">
                            {orders.data.map((order) => (
                                <li key={order.id}>
                                    <Link
                                        href={`/orders/${order.id}`}
                                        prefetch
                                        cacheFor="15s"
                                        className="flex flex-wrap items-center justify-between gap-3 p-4 hover:bg-orange-50/50"
                                    >
                                        <div>
                                            <p className="font-semibold">{order.order_number}</p>
                                            <p className="text-sm text-stone-500">
                                                {order.restaurant?.name ?? 'Restaurant'} · {order.status}
                                            </p>
                                        </div>
                                        <p className="font-semibold">₹{order.total}</p>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
