import { FormEvent, useEffect, useState } from 'react';

export type RazorpayModalOptions = {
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
};

type Method = 'card' | 'upi' | 'netbanking' | 'wallet';

type Props = {
    open: boolean;
    options: RazorpayModalOptions;
    busy?: boolean;
    error?: string | null;
    onClose: () => void;
    onSuccess: () => void;
};

const methods: Array<{ id: Method; label: string; hint: string }> = [
    { id: 'card', label: 'Card', hint: 'Visa, Mastercard, RuPay' },
    { id: 'upi', label: 'UPI', hint: 'GPay, PhonePe, Paytm' },
    { id: 'netbanking', label: 'Netbanking', hint: 'All major banks' },
    { id: 'wallet', label: 'Wallet', hint: 'Paytm, Amazon Pay' },
];

function formatAmount(amountPaise: number, currency: string): string {
    const value = (amountPaise / 100).toLocaleString('en-IN', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
    return currency.toUpperCase() === 'INR' ? `₹${value}` : `${currency} ${value}`;
}

export default function RazorpayCheckoutModal({
    open,
    options,
    busy = false,
    error = null,
    onClose,
    onSuccess,
}: Props) {
    const [method, setMethod] = useState<Method>('card');
    const [cardNumber, setCardNumber] = useState('4111 1111 1111 1111');
    const [expiry, setExpiry] = useState('12/30');
    const [cvv, setCvv] = useState('123');
    const [cardName, setCardName] = useState(options.prefill?.name ?? 'Test User');
    const [upiId, setUpiId] = useState('success@razorpay');
    const [bank, setBank] = useState('HDFC');
    const [wallet, setWallet] = useState('paytm');
    const [localError, setLocalError] = useState<string | null>(null);

    useEffect(() => {
        if (!open) {
            return;
        }

        const onKey = (event: KeyboardEvent) => {
            if (event.key === 'Escape' && !busy) {
                onClose();
            }
        };

        document.body.style.overflow = 'hidden';
        window.addEventListener('keydown', onKey);

        return () => {
            document.body.style.overflow = '';
            window.removeEventListener('keydown', onKey);
        };
    }, [open, busy, onClose]);

    if (!open) {
        return null;
    }

    const submit = (event: FormEvent) => {
        event.preventDefault();
        setLocalError(null);

        if (method === 'card') {
            const digits = cardNumber.replace(/\D+/g, '');
            if (digits.length < 15) {
                setLocalError('Enter a valid card number.');
                return;
            }
            if (!/^\d{2}\/\d{2}$/.test(expiry)) {
                setLocalError('Enter expiry as MM/YY.');
                return;
            }
            if (cvv.replace(/\D+/g, '').length < 3) {
                setLocalError('Enter a valid CVV.');
                return;
            }
        }

        if (method === 'upi' && !upiId.includes('@')) {
            setLocalError('Enter a valid UPI ID (e.g. success@razorpay).');
            return;
        }

        onSuccess();
    };

    return (
        <div className="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-6">
            <button
                type="button"
                aria-label="Close payment modal"
                className="absolute inset-0 bg-stone-950/55 backdrop-blur-[2px]"
                disabled={busy}
                onClick={() => !busy && onClose()}
            />

            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="rzp-modal-title"
                className="relative z-10 flex max-h-[92vh] w-full max-w-[440px] flex-col overflow-hidden rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl animate-[rise_220ms_ease-out]"
            >
                <header className="bg-[#072654] px-5 py-4 text-white">
                    <div className="flex items-start justify-between gap-3">
                        <div>
                            <p className="text-[11px] font-semibold uppercase tracking-[0.18em] text-sky-200">
                                Razorpay
                            </p>
                            <h2 id="rzp-modal-title" className="mt-1 text-lg font-semibold">
                                {options.name}
                            </h2>
                            <p className="mt-0.5 text-sm text-sky-100/90">{options.description}</p>
                        </div>
                        <button
                            type="button"
                            disabled={busy}
                            onClick={onClose}
                            className="rounded-md px-2 py-1 text-lg leading-none text-sky-100 hover:bg-white/10 disabled:opacity-50"
                        >
                            ×
                        </button>
                    </div>
                    <div className="mt-4 flex items-end justify-between border-t border-white/15 pt-3">
                        <div>
                            <p className="text-[11px] uppercase tracking-wide text-sky-200">Amount payable</p>
                            <p className="text-2xl font-semibold tracking-tight">
                                {formatAmount(options.amount, options.currency)}
                            </p>
                        </div>
                        <span className="rounded-full bg-amber-400/95 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-stone-900">
                            Test sandbox
                        </span>
                    </div>
                </header>

                <div className="grid grid-cols-4 border-b border-stone-200 bg-stone-50">
                    {methods.map((item) => (
                        <button
                            key={item.id}
                            type="button"
                            disabled={busy}
                            onClick={() => setMethod(item.id)}
                            className={`px-2 py-3 text-center text-xs font-semibold transition ${
                                method === item.id
                                    ? 'border-b-2 border-[#2b67f6] bg-white text-[#2b67f6]'
                                    : 'text-stone-500 hover:text-stone-800'
                            }`}
                        >
                            {item.label}
                        </button>
                    ))}
                </div>

                <form onSubmit={submit} className="flex min-h-0 flex-1 flex-col">
                    <div className="space-y-4 overflow-y-auto px-5 py-4">
                        <p className="text-xs text-stone-500">{methods.find((m) => m.id === method)?.hint}</p>

                        {method === 'card' && (
                            <div className="space-y-3">
                                <label className="block text-sm">
                                    <span className="mb-1 block font-medium text-stone-700">Card number</span>
                                    <input
                                        value={cardNumber}
                                        onChange={(e) => setCardNumber(e.target.value)}
                                        className="w-full rounded-lg border border-stone-300 px-3 py-2.5 font-mono tracking-wider outline-none focus:border-[#2b67f6] focus:ring-2 focus:ring-[#2b67f6]/30"
                                        inputMode="numeric"
                                        autoComplete="cc-number"
                                        placeholder="XXXX XXXX XXXX XXXX"
                                    />
                                </label>
                                <div className="grid grid-cols-2 gap-3">
                                    <label className="block text-sm">
                                        <span className="mb-1 block font-medium text-stone-700">Expiry</span>
                                        <input
                                            value={expiry}
                                            onChange={(e) => setExpiry(e.target.value)}
                                            className="w-full rounded-lg border border-stone-300 px-3 py-2.5 outline-none focus:border-[#2b67f6] focus:ring-2 focus:ring-[#2b67f6]/30"
                                            placeholder="MM/YY"
                                            autoComplete="cc-exp"
                                        />
                                    </label>
                                    <label className="block text-sm">
                                        <span className="mb-1 block font-medium text-stone-700">CVV</span>
                                        <input
                                            value={cvv}
                                            onChange={(e) => setCvv(e.target.value)}
                                            className="w-full rounded-lg border border-stone-300 px-3 py-2.5 outline-none focus:border-[#2b67f6] focus:ring-2 focus:ring-[#2b67f6]/30"
                                            placeholder="CVV"
                                            autoComplete="cc-csc"
                                            type="password"
                                        />
                                    </label>
                                </div>
                                <label className="block text-sm">
                                    <span className="mb-1 block font-medium text-stone-700">Name on card</span>
                                    <input
                                        value={cardName}
                                        onChange={(e) => setCardName(e.target.value)}
                                        className="w-full rounded-lg border border-stone-300 px-3 py-2.5 outline-none focus:border-[#2b67f6] focus:ring-2 focus:ring-[#2b67f6]/30"
                                        autoComplete="cc-name"
                                    />
                                </label>
                            </div>
                        )}

                        {method === 'upi' && (
                            <label className="block text-sm">
                                <span className="mb-1 block font-medium text-stone-700">UPI ID</span>
                                <input
                                    value={upiId}
                                    onChange={(e) => setUpiId(e.target.value)}
                                    className="w-full rounded-lg border border-stone-300 px-3 py-2.5 outline-none focus:border-[#2b67f6] focus:ring-2 focus:ring-[#2b67f6]/30"
                                    placeholder="yourname@upi"
                                />
                                <span className="mt-2 block text-xs text-stone-500">
                                    Sandbox tip: use <code className="font-mono">success@razorpay</code>
                                </span>
                            </label>
                        )}

                        {method === 'netbanking' && (
                            <label className="block text-sm">
                                <span className="mb-1 block font-medium text-stone-700">Select bank</span>
                                <select
                                    value={bank}
                                    onChange={(e) => setBank(e.target.value)}
                                    className="w-full rounded-lg border border-stone-300 px-3 py-2.5 outline-none focus:border-[#2b67f6] focus:ring-2 focus:ring-[#2b67f6]/30"
                                >
                                    <option value="HDFC">HDFC Bank</option>
                                    <option value="ICICI">ICICI Bank</option>
                                    <option value="SBI">State Bank of India</option>
                                    <option value="AXIS">Axis Bank</option>
                                </select>
                            </label>
                        )}

                        {method === 'wallet' && (
                            <label className="block text-sm">
                                <span className="mb-1 block font-medium text-stone-700">Select wallet</span>
                                <select
                                    value={wallet}
                                    onChange={(e) => setWallet(e.target.value)}
                                    className="w-full rounded-lg border border-stone-300 px-3 py-2.5 outline-none focus:border-[#2b67f6] focus:ring-2 focus:ring-[#2b67f6]/30"
                                >
                                    <option value="paytm">Paytm</option>
                                    <option value="amazonpay">Amazon Pay</option>
                                    <option value="phonepe">PhonePe</option>
                                </select>
                            </label>
                        )}

                        {(localError || error) && (
                            <p className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">
                                {localError || error}
                            </p>
                        )}
                    </div>

                    <div className="border-t border-stone-200 bg-white px-5 py-4">
                        <button
                            type="submit"
                            disabled={busy}
                            className="w-full rounded-lg bg-[#2b67f6] px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1f54d4] disabled:opacity-60"
                        >
                            {busy
                                ? 'Processing…'
                                : `Pay ${formatAmount(options.amount, options.currency)}`}
                        </button>
                        <p className="mt-3 text-center text-[11px] text-stone-400">
                            Secured by Razorpay · Beeceptor sandbox · Order {options.order_id}
                        </p>
                    </div>
                </form>
            </div>
        </div>
    );
}
