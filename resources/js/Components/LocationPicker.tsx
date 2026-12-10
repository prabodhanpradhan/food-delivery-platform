import { useEffect, useMemo, useRef, useState } from 'react';
import { router, usePage } from '@inertiajs/react';
import { PageProps } from '@/Types';

export const LOCATION_KEY = 'fdp.delivery_location';

type LocationPickerProps = {
    tone?: 'light' | 'dark';
    className?: string;
};

export default function LocationPicker({ tone = 'dark', className = '' }: LocationPickerProps) {
    const page = usePage<PageProps>();
    const sharedLocations = page.props.locations ?? [];
    const sharedSearch = page.props.search ?? { q: '', location: '' };

    const [location, setLocation] = useState(sharedSearch.location || '');
    const [open, setOpen] = useState(false);
    const [draft, setDraft] = useState('');
    const rootRef = useRef<HTMLDivElement>(null);
    const isLight = tone === 'light';

    useEffect(() => {
        if (sharedSearch.location) {
            setLocation(sharedSearch.location);
            return;
        }

        const saved = window.localStorage.getItem(LOCATION_KEY);
        if (saved) {
            setLocation(saved);
        }
    }, [sharedSearch.location]);

    useEffect(() => {
        const onPointerDown = (event: MouseEvent) => {
            if (!rootRef.current?.contains(event.target as Node)) {
                setOpen(false);
            }
        };
        window.addEventListener('mousedown', onPointerDown);
        return () => window.removeEventListener('mousedown', onPointerDown);
    }, []);

    const suggestions = useMemo(() => {
        const term = draft.trim().toLowerCase();
        const base =
            sharedLocations.length > 0
                ? sharedLocations
                : ['Pune', 'Mumbai', 'Bengaluru', 'Delhi', 'FC Road', 'Baner Road', 'Koregaon Park'];

        if (!term) {
            return base.slice(0, 8);
        }

        return base.filter((item) => item.toLowerCase().includes(term)).slice(0, 8);
    }, [draft, sharedLocations]);

    const applyLocation = (value: string) => {
        const next = value.trim();
        setLocation(next);
        setOpen(false);
        setDraft('');

        if (next) {
            window.localStorage.setItem(LOCATION_KEY, next);
        } else {
            window.localStorage.removeItem(LOCATION_KEY);
        }

        const params = new URLSearchParams(window.location.search);
        if (next) {
            params.set('location', next);
        } else {
            params.delete('location');
        }

        const path = window.location.pathname;
        const target =
            path === '/' || path.startsWith('/search') || path.startsWith('/restaurants')
                ? path
                : '/restaurants';

        router.get(`${target}${params.toString() ? `?${params}` : ''}`, {}, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const primary = location || 'Select location';
    const secondary = location
        ? `Delivering to ${location}`
        : 'Choose where you want food delivered';

    return (
        <div ref={rootRef} className={`relative min-w-0 ${className}`}>
            <button
                type="button"
                aria-expanded={open}
                aria-haspopup="listbox"
                onClick={() => {
                    setOpen((value) => !value);
                    setDraft('');
                }}
                className={`group flex max-w-[16rem] items-center gap-2.5 rounded-xl px-2 py-1.5 text-left transition sm:max-w-[18rem] lg:max-w-[20rem] ${
                    isLight ? 'hover:bg-white/10' : 'hover:bg-orange-50/80'
                }`}
            >
                <span className={`shrink-0 ${isLight ? 'text-orange-300' : 'text-orange-600'}`}>
                    <PinIcon />
                </span>
                <span className="min-w-0 flex-1">
                    <span
                        className={`block truncate text-[15px] font-bold leading-tight ${
                            isLight ? 'text-white' : 'text-stone-900'
                        }`}
                    >
                        {primary}
                    </span>
                    <span
                        className={`mt-0.5 block truncate text-xs leading-tight ${
                            isLight ? 'text-white/60' : 'text-stone-500'
                        }`}
                    >
                        {secondary}
                    </span>
                </span>
                <span className={`shrink-0 transition ${open ? 'rotate-180' : ''} ${isLight ? 'text-white/70' : 'text-stone-500'}`}>
                    <ChevronIcon />
                </span>
            </button>

            {open && (
                <div className="absolute left-0 top-[calc(100%+0.4rem)] z-50 w-[min(100vw-2rem,22rem)] overflow-hidden rounded-2xl border border-orange-100 bg-white shadow-xl">
                    <div className="border-b border-orange-50 p-3">
                        <label className="flex items-center gap-2 rounded-xl border border-orange-100 bg-stone-50 px-3 py-2.5">
                            <span className="text-stone-400">
                                <SearchIcon />
                            </span>
                            <input
                                autoFocus
                                value={draft}
                                onChange={(e) => setDraft(e.target.value)}
                                placeholder="Search for area, street name…"
                                className="w-full bg-transparent text-sm text-stone-800 outline-none placeholder:text-stone-400"
                            />
                        </label>
                    </div>
                    <ul role="listbox" className="max-h-72 overflow-y-auto py-1.5">
                        {suggestions.map((item) => (
                            <li key={item}>
                                <button
                                    type="button"
                                    role="option"
                                    aria-selected={item === location}
                                    className="flex w-full items-start gap-3 px-3.5 py-3 text-left hover:bg-orange-50"
                                    onClick={() => applyLocation(item)}
                                >
                                    <span className="mt-0.5 text-orange-600">
                                        <PinIcon />
                                    </span>
                                    <span>
                                        <span className="block text-sm font-semibold text-stone-900">{item}</span>
                                        <span className="mt-0.5 block text-xs text-stone-500">
                                            Delivery available
                                        </span>
                                    </span>
                                </button>
                            </li>
                        ))}
                        {suggestions.length === 0 && (
                            <li className="px-4 py-6 text-center text-sm text-stone-500">
                                No matching locations
                            </li>
                        )}
                    </ul>
                </div>
            )}
        </div>
    );
}

function PinIcon() {
    return (
        <svg viewBox="0 0 24 24" className="h-5 w-5" fill="none" aria-hidden>
            <path
                d="M12 21s6-5.2 6-10a6 6 0 1 0-12 0c0 4.8 6 10 6 10Z"
                stroke="currentColor"
                strokeWidth="1.8"
            />
            <circle cx="12" cy="11" r="2.2" stroke="currentColor" strokeWidth="1.8" />
        </svg>
    );
}

function ChevronIcon() {
    return (
        <svg viewBox="0 0 24 24" className="h-4 w-4" fill="none" aria-hidden>
            <path d="M6 9l6 6 6-6" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" />
        </svg>
    );
}

function SearchIcon() {
    return (
        <svg viewBox="0 0 24 24" className="h-4 w-4" fill="none" aria-hidden>
            <circle cx="11" cy="11" r="6.5" stroke="currentColor" strokeWidth="1.8" />
            <path d="M16.5 16.5 21 21" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" />
        </svg>
    );
}
