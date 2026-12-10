import { FormEvent, useEffect, useMemo, useState } from 'react';
import { Link, router } from '@inertiajs/react';
import { Elements, PaymentElement, useElements, useStripe } from '@stripe/react-stripe-js';
import { loadStripe, Stripe } from '@stripe/stripe-js';
import AppLayout from '@/Layouts/AppLayout';
import RazorpayCheckoutModal from '@/Components/RazorpayCheckoutModal';
import { apiFetch } from '@/lib/http';

type RazorpayCheckout = {
    key: string;
    order_id: string;
    amount: number;
    currency: string;
    name: string;
    description: string;
    prefill?: {
        name?: string | null;
        email?: string | null;
        contact?: string | null;
    };
    theme?: { color?: string };
    mode?: string;
    mock?: boolean;
    base_url?: string;
};

type Props = {
    order: {
        id: number;
        order_number: string;
        total: string | number;
    };
    payment: {
        id: number;
        amount: string | number;
        method: string;
        status: string;
    };
    driver: string;
    razorpay: RazorpayCheckout | null;
    stripe: {
        client_secret: string;
        payment_intent_id: string;
        publishable_key: string;
        mode?: string;
    } | null;
    gatewayConfigured: boolean;
    testMode: boolean;
};

declare global {
    interface Window {
        Razorpay?: new (options: Record<string, unknown>) => {
            open: () => void;
            on: (event: string, handler: (response: unknown) => void) => void;
        };
    }
}

function loadRazorpayScript(): Promise<boolean> {
    return new Promise((resolve) => {
        if (window.Razorpay) {
            resolve(true);
            return;
        }

        const script = document.createElement('script');
        script.src = 'https://checkout.razorpay.com/v1/checkout.js';
        script.onload = () => resolve(true);
        script.onerror = () => resolve(false);
        document.body.appendChild(script);
    });
}

function RazorpayMockPayForm({
    orderId,
    razorpay,
}: {
    orderId: number;
    razorpay: RazorpayCheckout;
}) {
    const [open, setOpen] = useState(false);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const completePayment = async () => {
        setBusy(true);
        setError(null);

        try {
            const result = await apiFetch<{ redirect: string }>(`/orders/${orderId}/pay/razorpay/mock`, {
                method: 'POST',
                body: JSON.stringify({}),
            });
            router.visit(result.redirect);
        } catch (err) {
            setError(err instanceof Error ? err.message : 'Mock payment failed.');
            setBusy(false);
        }
    };

    return (
        <>
            <div className="space-y-4">
                <div className="rounded-xl border border-sky-200 bg-sky-50 px-3 py-2 text-xs text-sky-950">
                    Beeceptor Razorpay sandbox is active. Click pay to open a Razorpay-style checkout modal
                    (card / UPI / netbanking / wallet).
                </div>
                {error && !open && <p className="text-sm text-red-600">{error}</p>}
                <button
                    type="button"
                    onClick={() => {
                        setError(null);
                        setOpen(true);
                    }}
                    className="w-full rounded-md bg-[#2b67f6] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#1f54d4]"
                >
                    Pay with Razorpay
                </button>
            </div>

            <RazorpayCheckoutModal
                open={open}
                options={{
                    order_id: razorpay.order_id,
                    amount: razorpay.amount,
                    currency: razorpay.currency,
                    name: razorpay.name,
                    description: razorpay.description,
                    prefill: razorpay.prefill,
                }}
                busy={busy}
                error={error}
                onClose={() => {
                    if (!busy) {
                        setOpen(false);
                    }
                }}
                onSuccess={completePayment}
            />
        </>
    );
}

function RazorpayPayForm({
    orderId,
    razorpay,
    testMode,
}: {
    orderId: number;
    razorpay: RazorpayCheckout;
    testMode: boolean;
}) {
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);

    if (razorpay.mock) {
        return <RazorpayMockPayForm orderId={orderId} razorpay={razorpay} />;
    }

    const pay = async () => {
        setBusy(true);
        setError(null);

        const ready = await loadRazorpayScript();
        if (!ready || !window.Razorpay) {
            setError('Unable to load Razorpay Checkout.');
            setBusy(false);
            return;
        }

        const rzp = new window.Razorpay({
            key: razorpay.key,
            amount: razorpay.amount,
            currency: razorpay.currency,
            name: razorpay.name,
            description: razorpay.description,
            order_id: razorpay.order_id,
            prefill: razorpay.prefill ?? {},
            theme: razorpay.theme ?? { color: '#2b67f6' },
            handler: async (response: {
                razorpay_order_id: string;
                razorpay_payment_id: string;
                razorpay_signature: string;
            }) => {
                try {
                    const result = await apiFetch<{ redirect: string }>(`/orders/${orderId}/pay/razorpay`, {
                        method: 'POST',
                        body: JSON.stringify(response),
                    });
                    router.visit(result.redirect);
                } catch (err) {
                    setError(err instanceof Error ? err.message : 'Payment verification failed.');
                    setBusy(false);
                }
            },
            modal: {
                ondismiss: () => setBusy(false),
            },
        });

        rzp.on('payment.failed', (response: { error?: { description?: string } }) => {
            setError(response?.error?.description ?? 'Payment failed.');
            setBusy(false);
        });

        rzp.open();
    };

    return (
        <div className="space-y-4">
            {testMode && (
                <div className="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-900">
                    Razorpay <strong>test mode</strong> (free). Use Razorpay test cards/UPI from their docs — no real
                    money is charged.
                </div>
            )}
            {error && <p className="text-sm text-red-600">{error}</p>}
            <button
                type="button"
                onClick={pay}
                disabled={busy}
                className="w-full rounded-md bg-[#2b67f6] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#1f54d4] disabled:opacity-60"
            >
                {busy ? 'Opening Razorpay…' : 'Pay with Razorpay'}
            </button>
        </div>
    );
}

function StripePayForm({ orderId, testMode }: { orderId: number; testMode: boolean }) {
    const stripe = useStripe();
    const elements = useElements();
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const onSubmit = async (event: FormEvent) => {
        event.preventDefault();
        if (!stripe || !elements) {
            return;
        }

        setBusy(true);
        setError(null);

        const result = await stripe.confirmPayment({
            elements,
            redirect: 'if_required',
            confirmParams: {
                return_url: `${window.location.origin}/orders/${orderId}/pay/return`,
            },
        });

        if (result.error) {
            setError(result.error.message ?? 'Payment failed.');
            setBusy(false);
            return;
        }

        const intentId = result.paymentIntent?.id;
        if (!intentId) {
            setError('Missing payment intent.');
            setBusy(false);
            return;
        }

        router.post(`/orders/${orderId}/pay/stripe`, { payment_intent_id: intentId });
    };

    return (
        <form onSubmit={onSubmit} className="space-y-4">
            {testMode && (
                <div className="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-900">
                    Stripe <strong>test mode</strong>. Use card{' '}
                    <code className="font-mono">4242 4242 4242 4242</code>.
                </div>
            )}
            <PaymentElement options={{ layout: 'tabs' }} />
            {error && <p className="text-sm text-red-600">{error}</p>}
            <button
                type="submit"
                disabled={!stripe || busy}
                className="w-full rounded-md bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-500 disabled:opacity-60"
            >
                {busy ? 'Processing with Stripe…' : 'Pay securely with Stripe'}
            </button>
        </form>
    );
}

function GatewaySetupMissing() {
    return (
        <div className="space-y-3 text-sm text-stone-600">
            <p className="font-semibold text-stone-900">Razorpay is not configured</p>
            <p>Enable the Beeceptor sandbox or add real Razorpay test keys in `.env`.</p>
        </div>
    );
}

export default function Pay({
    order,
    payment,
    driver,
    razorpay,
    stripe,
    gatewayConfigured,
    testMode,
}: Props) {
    const stripePromise = useMemo<Promise<Stripe | null> | null>(() => {
        if (!stripe?.publishable_key) {
            return null;
        }
        return loadStripe(stripe.publishable_key);
    }, [stripe?.publishable_key]);

    useEffect(() => {
        if (driver === 'razorpay' && razorpay && !razorpay.mock) {
            void loadRazorpayScript();
        }
    }, [driver, razorpay]);

    return (
        <AppLayout>
            <div className="mx-auto max-w-lg space-y-6">
                <div>
                    <Link href={`/orders/${order.id}`} className="text-sm font-medium text-orange-700 hover:underline">
                        ← Order details
                    </Link>
                    <h1 className="mt-2 font-[family-name:var(--font-display)] text-3xl font-semibold">
                        Pay for {order.order_number}
                    </h1>
                    <p className="mt-1 text-stone-600">
                        Amount due: <span className="font-semibold text-stone-900">₹{payment.amount}</span>
                        {(testMode || razorpay?.mock) && (
                            <span className="ml-2 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">
                                {razorpay?.mock
                                    ? 'Beeceptor sandbox'
                                    : driver === 'razorpay'
                                      ? 'Razorpay test'
                                      : 'Stripe test'}
                            </span>
                        )}
                    </p>
                </div>

                <section className="rounded-2xl border border-orange-100 bg-white p-5">
                    {!gatewayConfigured ? (
                        <GatewaySetupMissing />
                    ) : driver === 'razorpay' && razorpay ? (
                        <RazorpayPayForm orderId={order.id} razorpay={razorpay} testMode={testMode} />
                    ) : stripe && stripePromise ? (
                        <Elements
                            stripe={stripePromise}
                            options={{
                                clientSecret: stripe.client_secret,
                                appearance: {
                                    theme: 'stripe',
                                    variables: { colorPrimary: '#ea580c' },
                                },
                            }}
                        >
                            <StripePayForm orderId={order.id} testMode={testMode} />
                        </Elements>
                    ) : (
                        <GatewaySetupMissing />
                    )}
                </section>
            </div>
        </AppLayout>
    );
}
