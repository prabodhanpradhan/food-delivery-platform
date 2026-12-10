import { FormEvent, useEffect, useState } from 'react';
import { useForm, usePage } from '@inertiajs/react';
import SignupDrawer from '@/Components/Auth/SignupDrawer';
import AppLayout from '@/Layouts/AppLayout';
import { PageProps } from '@/Types';

type LoginPageProps = PageProps<{
    openSignup?: boolean;
}>;

export default function Login() {
    const { openSignup = false, errors } = usePage<LoginPageProps>().props;
    const [signupOpen, setSignupOpen] = useState(Boolean(openSignup));

    useEffect(() => {
        if (openSignup) {
            setSignupOpen(true);
        }
    }, [openSignup]);

    useEffect(() => {
        const signupFields = ['name', 'phone', 'role', 'password_confirmation'];
        if (signupFields.some((field) => errors[field])) {
            setSignupOpen(true);
        }
    }, [errors]);

    const { data, setData, post, processing, errors: loginErrors } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        post('/login');
    };

    return (
        <AppLayout>
            <div className="mx-auto max-w-md space-y-6">
                <div className="space-y-2">
                    <h1 className="font-[family-name:var(--font-display)] text-3xl font-semibold tracking-tight">
                        Sign in
                    </h1>
                    <p className="text-stone-600">
                        Welcome back. Use your account to order from nearby kitchens.
                    </p>
                </div>

                <form
                    onSubmit={submit}
                    className="space-y-4 rounded-2xl border border-orange-100 bg-white p-6 shadow-sm"
                >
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
                            autoComplete="email"
                        />
                        {loginErrors.email && (
                            <p className="mt-1 text-sm text-red-600">{loginErrors.email}</p>
                        )}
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
                            autoComplete="current-password"
                        />
                        {loginErrors.password && (
                            <p className="mt-1 text-sm text-red-600">{loginErrors.password}</p>
                        )}
                    </div>

                    <label className="flex items-center gap-2 text-sm text-stone-600">
                        <input
                            type="checkbox"
                            checked={data.remember}
                            onChange={(e) => setData('remember', e.target.checked)}
                        />
                        Remember me
                    </label>

                    <button
                        type="submit"
                        disabled={processing}
                        className="w-full rounded-md bg-orange-600 px-4 py-2.5 font-semibold text-white hover:bg-orange-500 disabled:opacity-60"
                    >
                        {processing ? 'Signing in…' : 'Sign in'}
                    </button>
                </form>

                <p className="text-sm text-stone-600">
                    New here?{' '}
                    <button
                        type="button"
                        onClick={() => setSignupOpen(true)}
                        className="font-semibold text-orange-700 hover:underline"
                    >
                        Create an account
                    </button>
                </p>
            </div>

            <SignupDrawer open={signupOpen} onClose={() => setSignupOpen(false)} />
        </AppLayout>
    );
}
