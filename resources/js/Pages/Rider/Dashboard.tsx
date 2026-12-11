import { useEffect, useState } from 'react';
import AppLayout from '@/Layouts/AppLayout';
import { apiFetch } from '@/Lib/http';

type DeliveryRow = {
    id: number;
    status: string;
    next_status?: string | null;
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
    flowHint?: string;
};

const LABELS: Record<string, string> = {
    assigned: 'Assigned',
    picked_up: 'Picked up',
    in_transit: 'In transit',
    delivered: 'Delivered',
};

function labelFor(status: string): string {
    return LABELS[status] ?? status.replaceAll('_', ' ');
}

export default function Dashboard({ deliveries: initial, flowHint }: Props) {
    const [deliveries, setDeliveries] = useState(initial.data);
    const [pendingId, setPendingId] = useState<number | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [success, setSuccess] = useState<string | null>(null);

    useEffect(() => {
        setDeliveries(initial.data);
    }, [initial.data]);

    const advance = async (deliveryId: number, status: string) => {
        setError(null);
        setSuccess(null);
        setPendingId(deliveryId);

        try {
            const result = await apiFetch<{ delivery: DeliveryRow }>(
                `/rider/deliveries/${deliveryId}/status`,
                {
                    method: 'PATCH',
                    body: JSON.stringify({ status }),
                },
            );

            setDeliveries((current) =>
                current.map((row) => (row.id === deliveryId ? result.delivery : row)),
            );
            setSuccess(`Marked ${labelFor(result.delivery.status)}.`);
        } catch (err) {
            setError(err instanceof Error ? err.message : 'Could not update delivery.');
        } finally {
            setPendingId(null);
        }
    };

    return (
        <AppLayout>
            <div className="space-y-6">
                <div>
                    <h1 className="font-[family-name:var(--font-display)] text-3xl font-semibold">
                        Deliveries
                    </h1>
                    <p className="mt-1 text-stone-600">Your assigned drop-offs.</p>
                    {flowHint && <p className="mt-2 text-sm text-orange-800">{flowHint}</p>}
                </div>

                {error && (
                    <p className="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        {error}
                    </p>
                )}
                {success && (
                    <p className="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        {success}
                    </p>
                )}

                <div className="overflow-hidden rounded-2xl border border-orange-100 bg-white">
                    <ul className="divide-y divide-stone-200">
                        {deliveries.length === 0 && (
                            <li className="p-8 text-center text-stone-500">
                                No deliveries assigned yet. Ask kitchen/admin to assign you after Ready.
                            </li>
                        )}
                        {deliveries.map((delivery) => (
                            <li key={delivery.id} className="space-y-3 p-4">
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <p className="font-semibold">
                                            {delivery.order?.order_number ?? `Delivery #${delivery.id}`}
                                        </p>
                                        <p className="text-sm text-stone-500">
                                            {delivery.order?.restaurant?.name} ·{' '}
                                            {delivery.order?.customer?.name} · ₹{delivery.order?.total}
                                        </p>
                                        <p className="text-sm text-stone-500">
                                            {delivery.order?.address?.line1}
                                            {delivery.order?.address?.city
                                                ? `, ${delivery.order.address.city}`
                                                : ''}
                                        </p>
                                    </div>
                                    <span className="rounded-full bg-orange-100 px-3 py-1 text-xs font-semibold tracking-wide text-orange-900 uppercase">
                                        {labelFor(delivery.status)}
                                    </span>
                                </div>

                                {delivery.next_status ? (
                                    <button
                                        type="button"
                                        disabled={pendingId === delivery.id}
                                        onClick={() => advance(delivery.id, delivery.next_status!)}
                                        className="rounded-xl bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-500 disabled:cursor-wait disabled:opacity-60"
                                    >
                                        {pendingId === delivery.id
                                            ? 'Updating…'
                                            : `Mark as ${labelFor(delivery.next_status)}`}
                                    </button>
                                ) : (
                                    <p className="text-sm font-medium text-emerald-700">Delivery complete</p>
                                )}
                            </li>
                        ))}
                    </ul>
                </div>
            </div>
        </AppLayout>
    );
}
