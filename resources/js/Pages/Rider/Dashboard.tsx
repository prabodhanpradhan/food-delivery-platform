import { router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';

type DeliveryRow = {
    id: number;
    status: string;
    order?: {
        order_number?: string;
        restaurant?: { name?: string };
        customer?: { name?: string };
        address?: { line1?: string; city?: string };
        total?: string | number;
    } | null;
};

type Props = {
    deliveries: { data: DeliveryRow[] };
};

export default function Dashboard({ deliveries }: Props) {
    return (
        <AppLayout>
            <div className="space-y-6">
                <div>
                    <h1 className="font-[family-name:var(--font-display)] text-3xl font-semibold">
                        Rider dashboard
                    </h1>
                    <p className="mt-1 text-stone-600">Your assigned deliveries.</p>
                </div>

                <div className="overflow-hidden rounded-2xl border border-orange-100 bg-white">
                    <ul className="divide-y divide-stone-200">
                        {deliveries.data.length === 0 && (
                            <li className="p-8 text-center text-stone-500">
                                No deliveries assigned yet.
                            </li>
                        )}
                        {deliveries.data.map((delivery) => (
                            <li key={delivery.id} className="space-y-3 p-4">
                                <div>
                                    <p className="font-semibold">
                                        {delivery.order?.order_number ?? `Delivery #${delivery.id}`}
                                    </p>
                                    <p className="text-sm text-stone-500">
                                        {delivery.order?.restaurant?.name} ·{' '}
                                        {delivery.order?.customer?.name} · {delivery.status}
                                    </p>
                                    <p className="text-sm text-stone-500">
                                        {delivery.order?.address?.line1}
                                        {delivery.order?.address?.city
                                            ? `, ${delivery.order.address.city}`
                                            : ''}
                                    </p>
                                </div>
                                <div className="flex flex-wrap gap-2">
                                    {['picked_up', 'in_transit', 'delivered'].map((status) => (
                                        <button
                                            key={status}
                                            type="button"
                                            onClick={() =>
                                                router.patch(`/rider/deliveries/${delivery.id}/status`, {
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
            </div>
        </AppLayout>
    );
}
