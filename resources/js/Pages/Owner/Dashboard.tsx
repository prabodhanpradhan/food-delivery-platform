import { useEffect, useState } from 'react';
import AppLayout from '@/Layouts/AppLayout';
import { apiFetch } from '@/Lib/http';

type OrderItem = {
    id: number;
    name: string;
    quantity: number;
    line_total: string | number;
};

type OrderRow = {
    id: number;
    order_number: string;
    status: string;
    next_status?: string | null;
    total: string | number;
    notes?: string | null;
    can_assign_rider?: boolean;
    customer?: { name: string; phone?: string | null } | null;
    address?: { label?: string; line1?: string; city?: string } | null;
    items: OrderItem[];
    delivery?: {
        id: number;
        status?: string | null;
        rider?: { id: number; name: string; phone?: string | null } | null;
    } | null;
    payments: Array<{ method: string; status: string; amount: string | number }>;
};

type Rider = { id: number; name: string; phone?: string | null };

type WhatsAppRow = {
    id: number;
    to_name?: string | null;
    to_phone?: string | null;
    status?: string | null;
    body: string;
    order_id?: number | null;
    created_at?: string | null;
};

type Props = {
    restaurant: { id: number; name: string } | null;
    orders: OrderRow[];
    riders: Rider[];
    notifications: WhatsAppRow[];
    emailInboxUrl: string;
    flowHint?: string;
};

const KITCHEN_FLOW = ['pending', 'confirmed', 'preparing', 'ready'] as const;

const STATUS_LABELS: Record<string, string> = {
    pending: 'Pending',
    confirmed: 'Confirmed',
    preparing: 'Preparing',
    ready: 'Ready',
    out_for_delivery: 'Out for delivery',
    delivered: 'Delivered',
    cancelled: 'Cancelled',
    assigned: 'Assigned',
    picked_up: 'Picked up',
    in_transit: 'In transit',
};

function labelFor(status: string): string {
    return STATUS_LABELS[status] ?? status.replaceAll('_', ' ');
}

export default function Dashboard({
    restaurant,
    orders: initialOrders,
    riders,
    notifications: initialNotifications,
    emailInboxUrl,
    flowHint,
}: Props) {
    const [orders, setOrders] = useState(initialOrders);
    const [notifications, setNotifications] = useState(initialNotifications);
    const [expandedId, setExpandedId] = useState<number | null>(initialOrders[0]?.id ?? null);
    const [selectedRiders, setSelectedRiders] = useState<Record<number, string>>({});
    const [pendingOrderId, setPendingOrderId] = useState<number | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [success, setSuccess] = useState<string | null>(null);

    useEffect(() => {
        setOrders(initialOrders);
    }, [initialOrders]);

    useEffect(() => {
        setNotifications(initialNotifications);
    }, [initialNotifications]);

    const replaceOrder = (order: OrderRow) => {
        setOrders((current) => current.map((row) => (row.id === order.id ? order : row)));
    };

    const updateStatus = async (orderId: number, status: string) => {
        setError(null);
        setSuccess(null);
        setPendingOrderId(orderId);

        try {
            const result = await apiFetch<{
                order: OrderRow;
                notified: boolean;
                whatsapp: WhatsAppRow | null;
            }>(`/owner/orders/${orderId}/status`, {
                method: 'PATCH',
                body: JSON.stringify({ status }),
            });

            replaceOrder(result.order);
            if (result.whatsapp) {
                setNotifications((current) => [result.whatsapp!, ...current].slice(0, 12));
            }
            setSuccess(
                result.order.status === 'ready'
                    ? 'Kitchen marked Ready. Assign a rider to continue delivery.'
                    : `Updated to ${labelFor(result.order.status)}.`,
            );
        } catch (err) {
            setError(err instanceof Error ? err.message : 'Could not update order status.');
        } finally {
            setPendingOrderId(null);
        }
    };

    const assignRider = async (deliveryId: number, orderId: number) => {
        const riderId = selectedRiders[orderId];
        if (!riderId) {
            setError('Select a rider first.');
            return;
        }

        setError(null);
        setSuccess(null);
        setPendingOrderId(orderId);

        try {
            const result = await apiFetch<{ order: OrderRow; message: string }>(
                `/owner/deliveries/${deliveryId}/assign`,
                {
                    method: 'POST',
                    body: JSON.stringify({ rider_id: Number(riderId) }),
                },
            );
            replaceOrder(result.order);
            setSuccess(result.message);
        } catch (err) {
            setError(err instanceof Error ? err.message : 'Could not assign rider.');
        } finally {
            setPendingOrderId(null);
        }
    };

    return (
        <AppLayout>
            <div className="space-y-6">
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 className="font-[family-name:var(--font-display)] text-3xl font-semibold">
                            Kitchen
                        </h1>
                        <p className="mt-1 text-stone-600">
                            {restaurant ? restaurant.name : 'No restaurant linked yet.'}
                        </p>
                        {flowHint && <p className="mt-2 text-sm text-orange-800">{flowHint}</p>}
                    </div>
                    <a
                        href={emailInboxUrl}
                        target="_blank"
                        rel="noreferrer"
                        className="rounded-xl border border-orange-100 bg-white px-4 py-2 text-sm font-semibold text-orange-800 shadow-sm hover:border-orange-200"
                    >
                        Open email inbox
                    </a>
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

                {restaurant && (
                    <div className="grid gap-6 lg:grid-cols-[minmax(0,1.45fr)_minmax(18rem,0.9fr)]">
                        <div className="overflow-hidden rounded-2xl border border-orange-100 bg-white">
                            <ul className="divide-y divide-stone-200">
                                {orders.length === 0 && (
                                    <li className="p-8 text-center text-stone-500">
                                        No orders yet. Place one as customer@food.test first.
                                    </li>
                                )}
                                {orders.map((order) => {
                                    const open = expandedId === order.id;
                                    const kitchenIndex = KITCHEN_FLOW.indexOf(
                                        order.status as (typeof KITCHEN_FLOW)[number],
                                    );
                                    const afterKitchen = !KITCHEN_FLOW.includes(
                                        order.status as (typeof KITCHEN_FLOW)[number],
                                    );

                                    return (
                                        <li key={order.id} className="p-4 sm:p-5">
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    setExpandedId((current) =>
                                                        current === order.id ? null : order.id,
                                                    )
                                                }
                                                className="flex w-full items-start justify-between gap-3 text-left"
                                            >
                                                <div>
                                                    <p className="font-semibold text-stone-900">
                                                        {order.order_number}
                                                    </p>
                                                    <p className="mt-1 text-sm text-stone-500">
                                                        {order.customer?.name ?? 'Customer'} · ₹
                                                        {order.total}
                                                    </p>
                                                </div>
                                                <span className="rounded-full bg-orange-100 px-3 py-1 text-xs font-semibold tracking-wide text-orange-900 uppercase">
                                                    {labelFor(order.status)}
                                                </span>
                                            </button>

                                            {open && (
                                                <div className="mt-4 space-y-4">
                                                    <ol className="grid grid-cols-2 gap-2 sm:grid-cols-4">
                                                        {KITCHEN_FLOW.map((step, index) => {
                                                            const done =
                                                                afterKitchen || kitchenIndex >= index;
                                                            const active = order.status === step;
                                                            return (
                                                                <li
                                                                    key={step}
                                                                    className={`rounded-lg px-2 py-2 text-center text-[11px] font-semibold ${
                                                                        active
                                                                            ? 'bg-orange-600 text-white'
                                                                            : done
                                                                              ? 'bg-orange-50 text-orange-800'
                                                                              : 'bg-stone-50 text-stone-400'
                                                                    }`}
                                                                >
                                                                    {labelFor(step)}
                                                                </li>
                                                            );
                                                        })}
                                                    </ol>

                                                    <div className="grid gap-4 rounded-xl bg-stone-50 p-4 sm:grid-cols-2">
                                                        <div>
                                                            <p className="text-xs font-semibold tracking-wide text-stone-500 uppercase">
                                                                Items
                                                            </p>
                                                            <ul className="mt-2 space-y-1 text-sm text-stone-700">
                                                                {order.items.map((item) => (
                                                                    <li
                                                                        key={item.id}
                                                                        className="flex justify-between gap-2"
                                                                    >
                                                                        <span>
                                                                            {item.name} × {item.quantity}
                                                                        </span>
                                                                        <span>₹{item.line_total}</span>
                                                                    </li>
                                                                ))}
                                                            </ul>
                                                        </div>
                                                        <div className="space-y-2 text-sm text-stone-700">
                                                            <p>
                                                                <span className="font-semibold">Customer:</span>{' '}
                                                                {order.customer?.name}
                                                                {order.customer?.phone
                                                                    ? ` · ${order.customer.phone}`
                                                                    : ''}
                                                            </p>
                                                            <p>
                                                                <span className="font-semibold">Address:</span>{' '}
                                                                {order.address
                                                                    ? `${order.address.line1}, ${order.address.city}`
                                                                    : '—'}
                                                            </p>
                                                            <p>
                                                                <span className="font-semibold">Payment:</span>{' '}
                                                                {order.payments[0]
                                                                    ? `${order.payments[0].method} · ${order.payments[0].status}`
                                                                    : '—'}
                                                            </p>
                                                            {order.notes && (
                                                                <p>
                                                                    <span className="font-semibold">Notes:</span>{' '}
                                                                    {order.notes}
                                                                </p>
                                                            )}
                                                            <p>
                                                                <span className="font-semibold">Delivery:</span>{' '}
                                                                {order.delivery?.rider
                                                                    ? `${order.delivery.rider.name} (${labelFor(order.delivery.status || 'assigned')})`
                                                                    : labelFor(
                                                                          order.delivery?.status ||
                                                                              'pending',
                                                                      )}
                                                            </p>
                                                        </div>
                                                    </div>

                                                    <div className="flex flex-wrap items-center gap-2">
                                                        {order.next_status ? (
                                                            <button
                                                                type="button"
                                                                disabled={pendingOrderId === order.id}
                                                                onClick={() =>
                                                                    updateStatus(
                                                                        order.id,
                                                                        order.next_status!,
                                                                    )
                                                                }
                                                                className="rounded-xl bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-500 disabled:cursor-wait disabled:opacity-60"
                                                            >
                                                                {pendingOrderId === order.id
                                                                    ? 'Updating…'
                                                                    : `Mark as ${labelFor(order.next_status)}`}
                                                            </button>
                                                        ) : order.can_assign_rider && order.delivery ? (
                                                            <div className="flex flex-wrap items-center gap-2">
                                                                <select
                                                                    value={selectedRiders[order.id] ?? ''}
                                                                    onChange={(e) =>
                                                                        setSelectedRiders((prev) => ({
                                                                            ...prev,
                                                                            [order.id]: e.target.value,
                                                                        }))
                                                                    }
                                                                    className="rounded-xl border border-stone-300 bg-white px-3 py-2.5 text-sm"
                                                                >
                                                                    <option value="">Select rider</option>
                                                                    {riders.map((rider) => (
                                                                        <option
                                                                            key={rider.id}
                                                                            value={rider.id}
                                                                        >
                                                                            {rider.name}
                                                                        </option>
                                                                    ))}
                                                                </select>
                                                                <button
                                                                    type="button"
                                                                    disabled={pendingOrderId === order.id}
                                                                    onClick={() =>
                                                                        assignRider(
                                                                            order.delivery!.id,
                                                                            order.id,
                                                                        )
                                                                    }
                                                                    className="rounded-xl bg-stone-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-stone-800 disabled:cursor-wait disabled:opacity-60"
                                                                >
                                                                    Assign rider
                                                                </button>
                                                            </div>
                                                        ) : order.delivery?.rider ? (
                                                            <p className="text-sm font-medium text-emerald-700">
                                                                Rider {order.delivery.rider.name} assigned —
                                                                waiting for pickup/delivery.
                                                            </p>
                                                        ) : afterKitchen ? (
                                                            <p className="text-sm font-medium text-emerald-700">
                                                                Handed off to delivery (
                                                                {labelFor(order.status)}).
                                                            </p>
                                                        ) : null}
                                                    </div>
                                                </div>
                                            )}
                                        </li>
                                    );
                                })}
                            </ul>
                        </div>

                        <aside className="space-y-3 rounded-2xl border border-orange-100 bg-white p-4">
                            <div>
                                <h2 className="text-sm font-semibold tracking-[0.12em] text-stone-500 uppercase">
                                    WhatsApp messages
                                </h2>
                                <p className="mt-1 text-sm text-stone-600">
                                    Customer status updates sent by email and WhatsApp.
                                </p>
                            </div>
                            <ul className="max-h-[34rem] space-y-3 overflow-y-auto">
                                {notifications.length === 0 && (
                                    <li className="rounded-xl bg-stone-50 px-3 py-6 text-center text-sm text-stone-500">
                                        Status updates will appear here.
                                    </li>
                                )}
                                {notifications.map((item) => (
                                    <li
                                        key={item.id}
                                        className="rounded-xl border border-emerald-100 bg-emerald-50/60 px-3 py-3"
                                    >
                                        <div className="mb-1 flex items-center justify-between gap-2">
                                            <p className="text-xs font-semibold text-emerald-900">
                                                To {item.to_name || item.to_phone || 'customer'}
                                            </p>
                                            {item.status && (
                                                <span className="text-[10px] font-bold tracking-wide text-emerald-800 uppercase">
                                                    {labelFor(item.status)}
                                                </span>
                                            )}
                                        </div>
                                        <p className="text-sm leading-relaxed text-stone-700">
                                            {item.body}
                                        </p>
                                    </li>
                                ))}
                            </ul>
                        </aside>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
