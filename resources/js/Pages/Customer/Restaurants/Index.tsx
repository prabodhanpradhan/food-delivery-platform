import { Link } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { Restaurant } from '@/Types';

type Props = {
    restaurants: {
        data: Restaurant[];
    };
    filters: {
        q: string;
        location: string;
    };
    locations: string[];
};

export default function Index({ restaurants, filters }: Props) {
    const hasFilters = Boolean(filters.q || filters.location);

    return (
        <AppLayout>
            <div className="space-y-6">
                <div className="space-y-4">
                    <div className="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <h1 className="font-[family-name:var(--font-display)] text-3xl font-semibold tracking-tight">
                                {filters.location
                                    ? `Restaurants in ${filters.location}`
                                    : 'Restaurants near you'}
                            </h1>
                            <p className="mt-2 text-stone-600">
                                {filters.q
                                    ? `Showing matches for “${filters.q}”.`
                                    : 'Pick a kitchen, open the menu, and get dinner moving.'}
                            </p>
                        </div>
                        <Link
                            href="/search"
                            prefetch
                            cacheFor="15s"
                            className="inline-flex items-center gap-2 rounded-xl border border-orange-100 bg-white px-4 py-2.5 text-sm font-semibold text-stone-800 shadow-sm hover:border-orange-200 hover:text-orange-700"
                        >
                            Search food
                        </Link>
                    </div>

                    {hasFilters && (
                        <div className="flex flex-wrap items-center gap-2 text-sm">
                            {filters.location && (
                                <span className="rounded-full bg-orange-100 px-3 py-1 font-medium text-orange-800">
                                    📍 {filters.location}
                                </span>
                            )}
                            {filters.q && (
                                <span className="rounded-full bg-stone-100 px-3 py-1 font-medium text-stone-700">
                                    “{filters.q}”
                                </span>
                            )}
                            <Link href="/restaurants" className="font-semibold text-orange-700 hover:underline">
                                Clear filters
                            </Link>
                        </div>
                    )}
                </div>

                <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    {restaurants.data.map((restaurant) => (
                        <Link
                            key={restaurant.id}
                            href={`/restaurants/${restaurant.id}`}
                            prefetch
                            cacheFor="30s"
                            className="group overflow-hidden rounded-2xl border border-orange-100 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
                        >
                            <div
                                className="h-40 bg-cover bg-center transition duration-500 group-hover:scale-[1.03]"
                                style={{
                                    backgroundImage: `url(${restaurant.cover_image || 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=900&q=80'})`,
                                }}
                            />
                            <div className="space-y-2 p-4">
                                <h2 className="text-xl font-semibold group-hover:text-orange-700">
                                    {restaurant.name}
                                </h2>
                                <p className="line-clamp-2 text-sm text-stone-600">
                                    {restaurant.description || 'No description yet.'}
                                </p>
                                <div className="flex flex-wrap gap-3 text-xs font-medium text-stone-500">
                                    {(restaurant.address_line || restaurant.city) && (
                                        <span>
                                            {[restaurant.address_line, restaurant.city]
                                                .filter(Boolean)
                                                .join(', ')}
                                        </span>
                                    )}
                                    <span>{restaurant.delivery_time_minutes ?? 30} min</span>
                                    <span>Fee ₹{restaurant.delivery_fee ?? 0}</span>
                                </div>
                            </div>
                        </Link>
                    ))}
                </div>

                {restaurants.data.length === 0 && (
                    <p className="rounded-xl border border-dashed border-stone-300 bg-white p-8 text-center text-stone-500">
                        No restaurants found{hasFilters ? ' for this search' : ' yet'}.
                        {hasFilters && (
                            <>
                                {' '}
                                <Link href="/restaurants" className="font-semibold text-orange-700 hover:underline">
                                    Clear filters
                                </Link>
                            </>
                        )}
                    </p>
                )}
            </div>
        </AppLayout>
    );
}
