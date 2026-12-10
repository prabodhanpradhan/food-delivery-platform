import { FormEvent } from 'react';
import { router, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';

type Address = {
    id: number;
    label: string;
    line1: string;
    line2?: string | null;
    city: string;
    state?: string | null;
    postal_code?: string | null;
    is_default: boolean;
};

type Props = {
    addresses: Address[];
};

export default function Index({ addresses }: Props) {
    const { data, setData, post, processing, errors, reset } = useForm({
        label: 'home',
        line1: '',
        line2: '',
        city: 'Pune',
        state: 'MH',
        postal_code: '',
        is_default: false,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        post('/addresses', {
            onSuccess: () => reset('line1', 'line2', 'postal_code'),
        });
    };

    return (
        <AppLayout>
            <div className="grid gap-6 lg:grid-cols-[1fr_1fr]">
                <section className="space-y-4">
                    <h1 className="font-[family-name:var(--font-display)] text-3xl font-semibold">
                        Addresses
                    </h1>
                    <div className="space-y-3">
                        {addresses.map((address) => (
                            <div
                                key={address.id}
                                className="flex items-start justify-between gap-3 rounded-2xl border border-orange-100 bg-white p-4"
                            >
                                <div>
                                    <p className="font-semibold capitalize">
                                        {address.label}
                                        {address.is_default && (
                                            <span className="ml-2 text-xs font-medium text-orange-700">
                                                Default
                                            </span>
                                        )}
                                    </p>
                                    <p className="text-sm text-stone-600">
                                        {address.line1}
                                        {address.line2 ? `, ${address.line2}` : ''}
                                        <br />
                                        {address.city}
                                        {address.state ? `, ${address.state}` : ''}{' '}
                                        {address.postal_code}
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => router.delete(`/addresses/${address.id}`)}
                                    className="text-sm text-stone-500 hover:text-red-600"
                                >
                                    Delete
                                </button>
                            </div>
                        ))}
                        {addresses.length === 0 && (
                            <p className="rounded-xl border border-dashed border-stone-300 bg-white p-6 text-stone-500">
                                No addresses yet.
                            </p>
                        )}
                    </div>
                </section>

                <form onSubmit={submit} className="h-fit space-y-3 rounded-2xl border border-orange-100 bg-white p-5">
                    <h2 className="text-lg font-semibold">Add address</h2>
                    <input
                        value={data.label}
                        onChange={(e) => setData('label', e.target.value)}
                        placeholder="Label (home/office)"
                        className="w-full rounded-md border border-stone-300 px-3 py-2"
                    />
                    <input
                        value={data.line1}
                        onChange={(e) => setData('line1', e.target.value)}
                        placeholder="Address line"
                        className="w-full rounded-md border border-stone-300 px-3 py-2"
                    />
                    {errors.line1 && <p className="text-sm text-red-600">{errors.line1}</p>}
                    <input
                        value={data.city}
                        onChange={(e) => setData('city', e.target.value)}
                        placeholder="City"
                        className="w-full rounded-md border border-stone-300 px-3 py-2"
                    />
                    <input
                        value={data.state}
                        onChange={(e) => setData('state', e.target.value)}
                        placeholder="State"
                        className="w-full rounded-md border border-stone-300 px-3 py-2"
                    />
                    <input
                        value={data.postal_code}
                        onChange={(e) => setData('postal_code', e.target.value)}
                        placeholder="Postal code"
                        className="w-full rounded-md border border-stone-300 px-3 py-2"
                    />
                    <label className="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            checked={data.is_default}
                            onChange={(e) => setData('is_default', e.target.checked)}
                        />
                        Set as default
                    </label>
                    <button
                        type="submit"
                        disabled={processing}
                        className="w-full rounded-md bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-500 disabled:opacity-60"
                    >
                        Save address
                    </button>
                </form>
            </div>
        </AppLayout>
    );
}
