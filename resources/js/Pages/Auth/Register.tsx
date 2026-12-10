import { FormEvent } from 'react';
import { Link, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';

export default function Register() {
    const { data, setData, post, processing, errors } = useForm({
        name: '',
        email: '',
        phone: '',
        role: 'customer',
        password: '',
        password_confirmation: '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        post('/register');
    };

    return (
        <AppLayout>
            <div className="mx-auto max-w-md space-y-6">
                <div>
                    <h1 className="text-3xl font-semibold tracking-tight">Create account</h1>
                    <p className="mt-2 text-stone-600">Join as a customer, restaurant owner, or rider.</p>
                </div>

                <form onSubmit={submit} className="space-y-4 rounded-2xl border border-orange-100 bg-white p-6 shadow-sm">
                    <div>
                        <label className="mb-1 block text-sm font-medium" htmlFor="name">
                            Name
                        </label>
                        <input
                            id="name"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            className="w-full rounded-md border border-stone-300 px-3 py-2 outline-none focus:border-orange-500"
                        />
                        {errors.name && <p className="mt-1 text-sm text-red-600">{errors.name}</p>}
                    </div>

                    <div>
                        <label className="mb-1 block text-sm font-medium" htmlFor="email">
                            Email
                        </label>
                        <input
                            id="email"
                            type="email"
                            value={data.email}
                            onChange={(e) => setData('email', e.target.value)}
                            className="w-full rounded-md border border-stone-300 px-3 py-2 outline-none focus:border-orange-500"
                        />
                        {errors.email && <p className="mt-1 text-sm text-red-600">{errors.email}</p>}
                    </div>

                    <div>
                        <label className="mb-1 block text-sm font-medium" htmlFor="phone">
                            Phone
                        </label>
                        <input
                            id="phone"
                            value={data.phone}
                            onChange={(e) => setData('phone', e.target.value)}
                            className="w-full rounded-md border border-stone-300 px-3 py-2 outline-none focus:border-orange-500"
                        />
                        {errors.phone && <p className="mt-1 text-sm text-red-600">{errors.phone}</p>}
                    </div>

                    <div>
                        <label className="mb-1 block text-sm font-medium" htmlFor="role">
                            Role
                        </label>
                        <select
                            id="role"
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
                        <label className="mb-1 block text-sm font-medium" htmlFor="password">
                            Password
                        </label>
                        <input
                            id="password"
                            type="password"
                            value={data.password}
                            onChange={(e) => setData('password', e.target.value)}
                            className="w-full rounded-md border border-stone-300 px-3 py-2 outline-none focus:border-orange-500"
                        />
                        {errors.password && <p className="mt-1 text-sm text-red-600">{errors.password}</p>}
                    </div>

                    <div>
                        <label className="mb-1 block text-sm font-medium" htmlFor="password_confirmation">
                            Confirm password
                        </label>
                        <input
                            id="password_confirmation"
                            type="password"
                            value={data.password_confirmation}
                            onChange={(e) => setData('password_confirmation', e.target.value)}
                            className="w-full rounded-md border border-stone-300 px-3 py-2 outline-none focus:border-orange-500"
                        />
                    </div>

                    <button
                        type="submit"
                        disabled={processing}
                        className="w-full rounded-md bg-orange-600 px-4 py-2.5 font-semibold text-white hover:bg-orange-500 disabled:opacity-60"
                    >
                        {processing ? 'Creating…' : 'Create account'}
                    </button>
                </form>

                <p className="text-sm text-stone-600">
                    Already registered?{' '}
                    <Link href="/login" className="font-medium text-orange-700 hover:underline">
                        Log in
                    </Link>
                </p>
            </div>
        </AppLayout>
    );
}
