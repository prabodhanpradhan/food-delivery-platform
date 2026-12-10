import { FormEvent, useEffect, useRef, useState } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { LOCATION_KEY } from '@/Components/LocationPicker';
import { PageProps, Restaurant } from '@/Types';

type Props = PageProps<{
    restaurants: {
        data: Restaurant[];
    };
    filters: {
        q: string;
        location: string;
    };
    locations: string[];
    suggestions: string[];
}>;

const RECENT_KEY = 'fdp.recent_searches';

export default function Index({ restaurants, filters, locations, suggestions }: Props) {
    const page = usePage<Props>();
    const [query, setQuery] = useState(filters.q || '');
    const [recent, setRecent] = useState<string[]>([]);
    const [savedLocation, setSavedLocation] = useState('');
    const inputRef = useRef<HTMLInputElement>(null);
    const syncedLocationRef = useRef(false);

    const location = filters.location || page.props.search?.location || savedLocation;
    const hasQuery = Boolean(filters.q);
    const hasSearch = hasQuery || Boolean(filters.location);
    const localityOptions = (locations?.length ? locations : page.props.locations ?? []).slice(0, 12);

    useEffect(() => {
        setQuery(filters.q || '');
    }, [filters.q]);

    useEffect(() => {
        inputRef.current?.focus();

        try {
            const raw = window.localStorage.getItem(RECENT_KEY);
            if (raw) {
                setRecent(JSON.parse(raw) as string[]);
            }
        } catch {
            setRecent([]);
        }

        const stored = window.localStorage.getItem(LOCATION_KEY) || '';
        setSavedLocation(stored);

        if (!syncedLocationRef.current && stored && !filters.location) {
            syncedLocationRef.current = true;
            const params = new URLSearchParams();
            if (filters.q) {
                params.set('q', filters.q);
            }
            params.set('location', stored);
            router.get(`/search?${params}`, {}, {
                replace: true,
                preserveState: true,
                preserveScroll: true,
            });
        }
    }, [filters.location, filters.q]);

    const rememberSearch = (term: string) => {
        const next = [term, ...recent.filter((item) => item.toLowerCase() !== term.toLowerCase())].slice(
            0,
            8,
        );
        setRecent(next);
        window.localStorage.setItem(RECENT_KEY, JSON.stringify(next));
    };

    const navigateSearch = (nextQuery: string, nextLocation: string) => {
        const params = new URLSearchParams();
        const trimmedQuery = nextQuery.trim();
        const trimmedLocation = nextLocation.trim();

        if (trimmedQuery) {
            params.set('q', trimmedQuery);
            rememberSearch(trimmedQuery);
        }

        if (trimmedLocation) {
            params.set('location', trimmedLocation);
            window.localStorage.setItem(LOCATION_KEY, trimmedLocation);
            setSavedLocation(trimmedLocation);
        }

        router.get(`/search${params.toString() ? `?${params}` : ''}`, {}, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const runSearch = (term: string) => {
        navigateSearch(term, location);
    };

    const applyLocality = (value: string) => {
        navigateSearch(query, value);
    };

    const clearLocality = () => {
        window.localStorage.removeItem(LOCATION_KEY);
        setSavedLocation('');
        navigateSearch(query, '');
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        runSearch(query);
    };

    const resultsTitle = hasQuery
        ? `Results for “${filters.q}”`
        : filters.location
          ? `Restaurants in ${filters.location}`
          : 'Search results';

    return (
        <AppLayout>
            <div className="mx-auto max-w-3xl space-y-8">
                <form onSubmit={submit} className="relative">
                    <span className="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-stone-400">
                        <SearchIcon />
                    </span>
                    <input
                        ref={inputRef}
                        value={query}
                        onChange={(e) => setQuery(e.target.value)}
                        placeholder="Search restaurants, food, or locality"
                        aria-label="Search restaurants, food, or locality"
                        className="h-14 w-full rounded-2xl border border-orange-100 bg-white pl-12 pr-28 text-[15px] text-stone-900 shadow-[0_12px_30px_-22px_rgba(67,20,7,0.4)] outline-none placeholder:text-stone-400 focus:border-orange-300"
                    />
                    <div className="absolute inset-y-0 right-2 flex items-center gap-1">
                        {query && (
                            <button
                                type="button"
                                onClick={() => {
                                    setQuery('');
                                    navigateSearch('', location);
                                    inputRef.current?.focus();
                                }}
                                className="rounded-lg px-2 py-1 text-sm font-medium text-stone-500 hover:text-stone-800"
                            >
                                Clear
                            </button>
                        )}
                        <button
                            type="submit"
                            className="rounded-xl bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-500"
                        >
                            Search
                        </button>
                    </div>
                </form>

                {location && (
                    <div className="flex flex-wrap items-center gap-2 text-sm">
                        <span className="inline-flex items-center gap-2 rounded-full bg-orange-100 px-3 py-1.5 font-medium text-orange-900">
                            <PinIcon />
                            {location}
                        </span>
                        <button
                            type="button"
                            onClick={clearLocality}
                            className="font-semibold text-orange-700 hover:underline"
                        >
                            Clear locality
                        </button>
                    </div>
                )}

                {!hasSearch && (
                    <div className="space-y-8">
                        {localityOptions.length > 0 && (
                            <section className="space-y-3">
                                <h2 className="text-sm font-semibold uppercase tracking-[0.12em] text-stone-500">
                                    Search by locality
                                </h2>
                                <div className="flex flex-wrap gap-2">
                                    {localityOptions.map((item) => (
                                        <button
                                            key={item}
                                            type="button"
                                            onClick={() => applyLocality(item)}
                                            className="inline-flex items-center gap-2 rounded-full border border-orange-100 bg-white px-3.5 py-2 text-sm font-medium text-stone-700 hover:border-orange-200 hover:text-orange-700"
                                        >
                                            <PinIcon />
                                            {item}
                                        </button>
                                    ))}
                                </div>
                            </section>
                        )}

                        {recent.length > 0 && (
                            <section className="space-y-3">
                                <h2 className="text-sm font-semibold uppercase tracking-[0.12em] text-stone-500">
                                    Recent searches
                                </h2>
                                <div className="flex flex-wrap gap-2">
                                    {recent.map((item) => (
                                        <button
                                            key={item}
                                            type="button"
                                            onClick={() => runSearch(item)}
                                            className="inline-flex items-center gap-2 rounded-full border border-orange-100 bg-white px-3.5 py-2 text-sm font-medium text-stone-700 hover:border-orange-200 hover:text-orange-700"
                                        >
                                            <ClockIcon />
                                            {item}
                                        </button>
                                    ))}
                                </div>
                            </section>
                        )}

                        <section className="space-y-3">
                            <h2 className="text-sm font-semibold uppercase tracking-[0.12em] text-stone-500">
                                Popular searches
                            </h2>
                            <div className="flex flex-wrap gap-2">
                                {suggestions.map((item) => (
                                    <button
                                        key={item}
                                        type="button"
                                        onClick={() => runSearch(item)}
                                        className="inline-flex items-center gap-2 rounded-full border border-orange-100 bg-orange-50/70 px-3.5 py-2 text-sm font-medium text-orange-900 hover:bg-orange-100"
                                    >
                                        <TrendIcon />
                                        {item}
                                    </button>
                                ))}
                            </div>
                        </section>
                    </div>
                )}

                {hasSearch && (
                    <section className="space-y-4">
                        <div>
                            <h1 className="font-[family-name:var(--font-display)] text-2xl font-semibold tracking-tight">
                                {resultsTitle}
                            </h1>
                            <p className="mt-1 text-sm text-stone-600">
                                {filters.location && hasQuery
                                    ? `Filtered to ${filters.location}. `
                                    : ''}
                                {restaurants.data.length > 0
                                    ? `${restaurants.data.length} restaurant${restaurants.data.length === 1 ? '' : 's'} found`
                                    : 'No restaurants matched that search.'}
                            </p>
                        </div>

                        {localityOptions.length > 0 && (
                            <div className="flex flex-wrap gap-2">
                                {localityOptions.map((item) => {
                                    const active = item.toLowerCase() === location.toLowerCase();
                                    return (
                                        <button
                                            key={item}
                                            type="button"
                                            onClick={() => applyLocality(item)}
                                            className={`inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-semibold transition ${
                                                active
                                                    ? 'border-orange-500 bg-orange-600 text-white'
                                                    : 'border-orange-100 bg-white text-stone-700 hover:border-orange-200 hover:text-orange-700'
                                            }`}
                                        >
                                            {item}
                                        </button>
                                    );
                                })}
                            </div>
                        )}

                        <div className="grid gap-4 sm:grid-cols-2">
                            {restaurants.data.map((restaurant) => (
                                <Link
                                    key={restaurant.id}
                                    href={`/restaurants/${restaurant.id}`}
                                    prefetch
                                    cacheFor="30s"
                                    className="group overflow-hidden rounded-2xl border border-orange-100 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
                                >
                                    <div
                                        className="h-36 bg-cover bg-center transition duration-500 group-hover:scale-[1.03]"
                                        style={{
                                            backgroundImage: `url(${restaurant.cover_image || 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=900&q=80'})`,
                                        }}
                                    />
                                    <div className="space-y-1.5 p-4">
                                        <h2 className="text-lg font-semibold group-hover:text-orange-700">
                                            {restaurant.name}
                                        </h2>
                                        <p className="line-clamp-2 text-sm text-stone-600">
                                            {restaurant.description || 'No description yet.'}
                                        </p>
                                        <p className="text-xs font-medium text-stone-500">
                                            {[restaurant.city, restaurant.address_line]
                                                .filter(Boolean)
                                                .join(' · ')}
                                            {restaurant.delivery_time_minutes
                                                ? ` · ${restaurant.delivery_time_minutes} min`
                                                : ''}
                                        </p>
                                    </div>
                                </Link>
                            ))}
                        </div>

                        {restaurants.data.length === 0 && (
                            <div className="rounded-2xl border border-dashed border-orange-200 bg-orange-50/40 px-6 py-10 text-center">
                                <p className="text-sm text-stone-600">
                                    Try another dish, cuisine, restaurant name, or locality.
                                </p>
                                <Link
                                    href="/restaurants"
                                    className="mt-4 inline-flex text-sm font-semibold text-orange-700 hover:underline"
                                >
                                    Browse all restaurants
                                </Link>
                            </div>
                        )}
                    </section>
                )}
            </div>
        </AppLayout>
    );
}

function SearchIcon() {
    return (
        <svg viewBox="0 0 24 24" className="h-5 w-5" fill="none" aria-hidden>
            <circle cx="11" cy="11" r="6.5" stroke="currentColor" strokeWidth="1.8" />
            <path d="M16.5 16.5 21 21" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" />
        </svg>
    );
}

function ClockIcon() {
    return (
        <svg viewBox="0 0 24 24" className="h-4 w-4" fill="none" aria-hidden>
            <circle cx="12" cy="12" r="8" stroke="currentColor" strokeWidth="1.8" />
            <path d="M12 8v4l2.5 1.5" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" />
        </svg>
    );
}

function TrendIcon() {
    return (
        <svg viewBox="0 0 24 24" className="h-4 w-4" fill="none" aria-hidden>
            <path
                d="M4 16l5-5 4 4 7-7"
                stroke="currentColor"
                strokeWidth="1.8"
                strokeLinecap="round"
                strokeLinejoin="round"
            />
            <path d="M15 8h5v5" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" />
        </svg>
    );
}

function PinIcon() {
    return (
        <svg viewBox="0 0 24 24" className="h-3.5 w-3.5" fill="none" aria-hidden>
            <path
                d="M12 21s6-5.2 6-10a6 6 0 1 0-12 0c0 4.8 6 10 6 10Z"
                stroke="currentColor"
                strokeWidth="1.8"
            />
            <circle cx="12" cy="11" r="2.2" stroke="currentColor" strokeWidth="1.8" />
        </svg>
    );
}
