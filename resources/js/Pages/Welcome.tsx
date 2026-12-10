import { Link, usePage } from '@inertiajs/react';
import BrandLogo from '@/Components/BrandLogo';
import LandingLayout from '@/Layouts/LandingLayout';
import { PageProps, Restaurant } from '@/Types';

type WelcomeProps = PageProps<{
    featuredRestaurants: Restaurant[];
}>;

export default function Welcome() {
    const { auth, app, featuredRestaurants } = usePage<WelcomeProps>().props;

    return (
        <LandingLayout transparentHeader>
            <section className="relative isolate min-h-[100svh] overflow-hidden">
                <div
                    className="absolute inset-0 scale-105 bg-[url('https://images.unsplash.com/photo-1414235077428-338989a2e8c0?auto=format&fit=crop&w=2000&q=80')] bg-cover bg-center animate-hero-pan"
                    aria-hidden
                />
                <div className="absolute inset-0 bg-[linear-gradient(90deg,rgba(12,10,9,0.88)_0%,rgba(12,10,9,0.55)_48%,rgba(12,10,9,0.25)_100%)]" />
                <div className="absolute inset-0 bg-[radial-gradient(circle_at_20%_20%,rgba(249,115,22,0.22),transparent_40%)]" />

                <div className="relative mx-auto flex min-h-[100svh] max-w-6xl flex-col justify-center px-4 pb-16 pt-28">
                    <div className="max-w-2xl animate-rise space-y-6">
                        <BrandLogo name={app.name} tone="light" size="lg" href="/" />
                        <h1 className="max-w-xl text-3xl font-semibold tracking-tight text-orange-50 sm:text-4xl">
                            Dinner from the kitchens you already crave.
                        </h1>
                        <p className="max-w-lg text-base leading-relaxed text-stone-200 sm:text-lg">
                            Discover nearby restaurants, order in minutes, and follow your meal from
                            kitchen to door.
                        </p>
                        <div className="flex flex-wrap gap-3 pt-2">
                            <Link
                                href="/restaurants"
                                prefetch
                                cacheFor="30s"
                                className="rounded-md bg-orange-500 px-5 py-3 text-sm font-semibold text-white transition hover:bg-orange-400"
                            >
                                Order now
                            </Link>
                            {!auth.user && (
                                <Link
                                    href="/login"
                                    prefetch
                                    className="rounded-md border border-white/30 bg-white/5 px-5 py-3 text-sm font-semibold text-white backdrop-blur transition hover:bg-white/10"
                                >
                                    Sign in
                                </Link>
                            )}
                        </div>
                    </div>
                </div>
            </section>

            <section className="bg-stone-100 text-stone-900">
                <div className="mx-auto max-w-6xl space-y-8 px-4 py-16">
                    <div className="max-w-2xl animate-rise-delay space-y-3">
                        <h2 className="font-[family-name:var(--font-display)] text-3xl font-semibold tracking-tight">
                            Popular near you
                        </h2>
                        <p className="text-stone-600">
                            Real kitchens, real menus — start with a place that matches your mood.
                        </p>
                    </div>

                    <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {featuredRestaurants.map((restaurant, index) => (
                            <Link
                                key={restaurant.id}
                                href={`/restaurants/${restaurant.id}`}
                                prefetch
                                cacheFor="30s"
                                className="group overflow-hidden rounded-2xl bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg animate-rise-delay"
                                style={{ animationDelay: `${150 + index * 80}ms` }}
                            >
                                <div
                                    className="h-44 bg-cover bg-center transition duration-500 group-hover:scale-[1.03]"
                                    style={{
                                        backgroundImage: `url(${restaurant.cover_image || 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=900&q=80'})`,
                                    }}
                                />
                                <div className="space-y-2 p-4">
                                    <h3 className="text-lg font-semibold group-hover:text-orange-700">
                                        {restaurant.name}
                                    </h3>
                                    <p className="line-clamp-2 text-sm text-stone-600">
                                        {restaurant.description}
                                    </p>
                                    <p className="text-xs font-medium text-stone-500">
                                        {restaurant.city} · {restaurant.delivery_time_minutes} min · ₹
                                        {restaurant.delivery_fee} fee
                                    </p>
                                </div>
                            </Link>
                        ))}
                    </div>

                    <div>
                        <Link
                            href="/restaurants"
                            prefetch
                            cacheFor="30s"
                            className="inline-flex rounded-md bg-stone-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-stone-800"
                        >
                            View all restaurants
                        </Link>
                    </div>
                </div>
            </section>

            <footer className="border-t border-white/10 bg-stone-950 px-4 py-8 text-sm text-stone-400">
                <div className="mx-auto flex max-w-6xl flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <BrandLogo name={app.name} tone="light" size="sm" />
                    <p>Demo accounts use password `password` — try customer@food.test</p>
                </div>
            </footer>
        </LandingLayout>
    );
}
