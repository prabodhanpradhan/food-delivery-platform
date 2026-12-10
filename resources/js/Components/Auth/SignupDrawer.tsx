import { FormEvent, useEffect } from 'react';
import { useForm } from '@inertiajs/react';

type SignupDrawerProps = {
    open: boolean;
    onClose: () => void;
};

export default function SignupDrawer({ open, onClose }: SignupDrawerProps) {
    const { data, setData, post, processing, errors, reset, clearErrors } = useForm({
        name: '',
        email: '',
        phone: '',
        role: 'customer',
        password: '',
        password_confirmation: '',
    });

    useEffect(() => {
        if (!open) {
            return;
        }

        const onKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                onClose();
            }
        };

        document.body.style.overflow = 'hidden';
        window.addEventListener('keydown', onKeyDown);

        return () => {
            document.body.style.overflow = '';
            window.removeEventListener('keydown', onKeyDown);
        };
    }, [open, onClose]);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        post('/register', {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                clearErrors();
                onClose();
            },
        });
    };

    if (!open) {
        return null;
    }

    return (
        <div className="fixed inset-0 z-50 flex justify-end">
            <button
                type="button"
                aria-label="Close signup"
                className="absolute inset-0 bg-stone-950/50 backdrop-blur-[2px] animate-fade-in"
                onClick={onClose}
            />

            <aside className="relative flex h-full w-full max-w-md flex-col bg-white text-stone-900 shadow-2xl animate-drawer-in">
                <div className="flex items-center justify-between border-b border-stone-200 px-5 py-4">
                    <div>
                        <h2 className="font-[family-name:var(--font-display)] text-2xl font-semibold tracking-tight">
                            Create account
                        </h2>
                        <p className="mt-1 text-sm text-stone-500">Join and start ordering in minutes.</p>
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        className="rounded-md px-2 py-1 text-2xl leading-none text-stone-500 hover:bg-stone-100 hover:text-stone-800"
                        aria-label="Close"
                    >
                        ×
                    </button>
                </div>

                <form onSubmit={submit} className="flex flex-1 flex-col gap-4 overflow-y-auto px-5 py-5">
                    <div>
                        <label className="mb-1 block text-sm font-medium" htmlFor="signup-name">
                            Name
                        </label>
                        <input
                            id="signup-name"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            className="w-full rounded-md border border-stone-300 px-3 py-2 outline-none focus:border-orange-500"
                        />
                        {errors.name && <p className="mt-1 text-sm text-red-600">{errors.name}</p>}
                    </div>

                    <div>
                        <label className="mb-1 block text-sm font-medium" htmlFor="signup-email">
                            Email
                        </label>
                        <input
                            id="signup-email"
                            type="email"
                            value={data.email}
                            onChange={(e) => setData('email', e.target.value)}
                            className="w-full rounded-md border border-stone-300 px-3 py-2 outline-none focus:border-orange-500"
                        />
                        {errors.email && <p className="mt-1 text-sm text-red-600">{errors.email}</p>}
                    </div>

                    <div>
                        <label className="mb-1 block text-sm font-medium" htmlFor="signup-phone">
                            Phone
                        </label>
                        <input
                            id="signup-phone"
                            value={data.phone}
                            onChange={(e) => setData('phone', e.target.value)}
                            className="w-full rounded-md border border-stone-300 px-3 py-2 outline-none focus:border-orange-500"
                        />
                        {errors.phone && <p className="mt-1 text-sm text-red-600">{errors.phone}</p>}
                    </div>

                    <div>
                        <label className="mb-1 block text-sm font-medium" htmlFor="signup-role">
                            I am a
                        </label>
                        <select
                            id="signup-role"
                            value={data.role}
                            onChange={(e) => setData('role', e.target.value)}
                            className="w-full rounded-md border border-stone-300 px-3 py-2 outline-none focus:border-orange-500"
                        >
                            <option value="customer">Customer</option>
                            <option value="restaurant_owner">Restaurant owner</option>
                            <option value="rider">Rider</option>
                        </select>
                        {errors.role && <p className="mt-1 text-sm text-red-600">{errors.role}</p>}
                    </div>

                    <div>
                        <label className="mb-1 block text-sm font-medium" htmlFor="signup-password">
                            Password
                        </label>
                        <input
                            id="signup-password"
                            type="password"
                            value={data.password}
                            onChange={(e) => setData('password', e.target.value)}
                            className="w-full rounded-md border border-stone-300 px-3 py-2 outline-none focus:border-orange-500"
                        />
                        {errors.password && <p className="mt-1 text-sm text-red-600">{errors.password}</p>}
                    </div>

                    <div>
                        <label
                            className="mb-1 block text-sm font-medium"
                            htmlFor="signup-password-confirmation"
                        >
                            Confirm password
                        </label>
                        <input
                            id="signup-password-confirmation"
                            type="password"
                            value={data.password_confirmation}
                            onChange={(e) => setData('password_confirmation', e.target.value)}
                            className="w-full rounded-md border border-stone-300 px-3 py-2 outline-none focus:border-orange-500"
                        />
                    </div>

                    <button
                        type="submit"
                        disabled={processing}
                        className="mt-auto rounded-md bg-orange-600 px-4 py-2.5 font-semibold text-white hover:bg-orange-500 disabled:opacity-60"
                    >
                        {processing ? 'Creating…' : 'Create account'}
                    </button>
                </form>
            </aside>
        </div>
    );
}
