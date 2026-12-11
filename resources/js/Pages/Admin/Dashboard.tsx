import { FormEvent, useState } from 'react';
import { Link, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';

type Rider = { id: number; name: string; phone?: string | null };

type PendingDelivery = {
    id: number;
    status?: string;
    order?: {
        id?: number;
        order_number?: string;
        total?: string | number;
        restaurant?: string;
        customer?: string;
        address?: string;
    };
};

type Props = {
    pendingDeliveries: PendingDelivery[];
    riders: Rider[];
    recentOrders: {
        data: Array<{
            id: number;
            order_number: string;
            status: string;
            total: string | number;
            restaurant?: { name?: string } | null;
        }>;
    };
};

export default function Dashboard({ pendingDeliveries, riders, recentOrders }: Props) {
    const [selectedRiders, setSelectedRiders] = useState<Record<number, string>>({});

    const assign = (event: FormEvent, deliveryId: number) => {
        event.preventDefault();
        const riderId = selectedRiders[deliveryId];
        if (!riderId) {
            return;
        }
        router.post(`/admin/deliveries/${deliveryId}/assign`, { rider_id: Number(riderId) });
    };

    return (
        <AppLayout>
            <div className="space-y-8">
                <div>
                    <h1 className="font-[family-name:var(--font-display)] text-3xl font-semibold">
                        Admin dashboard
                    </h1>
                    <p className="mt-1 text-stone-600">
                        Assign riders to kitchen-ready orders. Owners can also assign from Kitchen.
                    </p>
                </div>

                <section className="space-y-3">
                    <h2 className="text-xl font-semibold">Ready for rider assignment</h2>
                    <div className="overflow-hidden rounded-2xl border border-orange-100 bg-white">
                        {pendingDeliveries.length === 0 ? (
                            <p className="p-8 text-center text-stone-500">
                                No ready orders waiting for a rider.
                            </p>
                        ) : (
                            <ul className="divide-y divide-stone-200">
                                {pendingDeliveries.map((delivery) => (
                                    <li
                                        key={delivery.id}
                                        className="flex flex-wrap items-center justify-between gap-4 p-4"
                                    >
                                        <div>
                                            <p className="font-semibold">
                                                {delivery.order?.order_number}
                                            </p>
                                            <p className="text-sm text-stone-500">
                                                {delivery.order?.restaurant} · {delivery.order?.customer} · ₹
                                                {delivery.order?.total}
                                            </p>
                                            <p className="text-sm text-stone-500">
                                                {delivery.order?.address}
                                            </p>
                                        </div>
                                        <form
                                            onSubmit={(e) => assign(e, delivery.id)}
                                            className="flex flex-wrap items-center gap-2"
                                        >
                                            <select
                                                value={selectedRiders[delivery.id] ?? ''}
                                                onChange={(e) =>
                                                    setSelectedRiders((prev) => ({
                                                        ...prev,
                                                        [delivery.id]: e.target.value,
                                                    }))
                                                }
                                                className="rounded-md border border-stone-300 px-3 py-2 text-sm"
                                            >
                                                <option value="">Select rider</option>
                                                {riders.map((rider) => (
                                                    <option key={rider.id} value={rider.id}>
                                                        {rider.name}
                                                    </option>
                                                ))}
                                            </select>
                                            <button
                                                type="submit"
                                                className="rounded-md bg-orange-600 px-3 py-2 text-sm font-semibold text-white hover:bg-orange-500"
                                            >
                                                Assign
                                            </button>
                                        </form>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                </section>

                <section className="space-y-3">
                    <h2 className="text-xl font-semibold">Recent orders</h2>
                    <div className="overflow-hidden rounded-2xl border border-orange-100 bg-white">
                        <ul className="divide-y divide-stone-200">
                            {recentOrders.data.map((order) => (
                                <li key={order.id}>
                                    <Link
                                        href={`/orders/${order.id}`}
                                        className="flex items-center justify-between gap-3 p-4 hover:bg-orange-50/40"
                                    >
                                        <span>
                                            <span className="block font-semibold">{order.order_number}</span>
                                            <span className="text-sm text-stone-500">
                                                {order.restaurant?.name} · {order.status}
                                            </span>
                                        </span>
                                        <span className="font-semibold">₹{order.total}</span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </div>
                </section>
            </div>
        </AppLayout>
    );
}
