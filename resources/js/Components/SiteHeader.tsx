import { Link, useForm, usePage } from '@inertiajs/react';
import { FormEvent, useEffect, useState } from 'react';
import BrandLogo from '@/Components/BrandLogo';
import LocationPicker from '@/Components/LocationPicker';
import { useCartCount } from '@/Contexts/CartCountContext';
import { PageProps } from '@/Types';

type SiteHeaderProps = {
    tone?: 'light' | 'dark';
    transparent?: boolean;
};

type NavItem = {
    href: string;
    label: string;
    cacheFor?: string;
    icon?: 'search' | 'offers' | 'help' | 'bag';
};

export default function SiteHeader({ tone = 'dark', transparent = false }: SiteHeaderProps) {
    const { auth, app } = usePage<PageProps>().props;
    const { cartCount } = useCartCount();
    const logout = useForm({});
    const [menuOpen, setMenuOpen] = useState(false);
    const [scrolled, setScrolled] = useState(false);

    const isLight = tone === 'light';
    const overHero = transparent && !scrolled;
    const role = auth.user?.role;
    const showCustomerNav = !auth.user || role === 'customer' || role === 'admin';

    useEffect(() => {
        if (!transparent) {
            return;
        }

        const onScroll = () => setScrolled(window.scrollY > 24);
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
        return () => window.removeEventListener('scroll', onScroll);
    }, [transparent]);

    useEffect(() => {
        document.body.style.overflow = menuOpen ? 'hidden' : '';
        return () => {
            document.body.style.overflow = '';
        };
    }, [menuOpen]);

    const submitLogout = (event: FormEvent) => {
        event.preventDefault();
        setMenuOpen(false);
        logout.post('/logout');
    };

    const customerLinks: NavItem[] = showCustomerNav
        ? [
              { href: '/search', label: 'Search', cacheFor: '15s', icon: 'search' },
              { href: '/restaurants', label: 'Restaurants', cacheFor: '30s', icon: 'bag' },
              { href: '/orders', label: 'Orders', cacheFor: '15s', icon: 'offers' },
          ]
        : [];

    const roleLinks: NavItem[] = [];

    if (auth.user && (role === 'restaurant_owner' || role === 'admin')) {
        roleLinks.push({ href: '/owner', label: 'Kitchen', cacheFor: '10s' });
    }

    if (auth.user && (role === 'rider' || role === 'admin')) {
        roleLinks.push({ href: '/rider', label: 'Deliveries', cacheFor: '10s' });
    }

    if (role === 'admin') {
        roleLinks.push({ href: '/admin', label: 'Admin', cacheFor: '10s' });
    }

    if (auth.user && (role === 'customer' || role === 'admin')) {
        // Keep Addresses available but not in the Swiggy-like primary strip.
        roleLinks.push({ href: '/addresses', label: 'Addresses', cacheFor: '30s' });
    }

    const primaryLinks = [
        ...customerLinks.filter((item) => {
            if (item.href === '/orders') {
                return Boolean(auth.user && (role === 'customer' || role === 'admin'));
            }
            return true;
        }),
        ...roleLinks.filter((item) => item.href !== '/addresses'),
    ];

    const shellClass = overHero
        ? 'absolute inset-x-0 top-0 z-30 bg-transparent'
        : isLight
          ? 'sticky top-0 z-30 border-b border-white/10 bg-stone-950/90 backdrop-blur-md'
          : 'sticky top-0 z-30 border-b border-orange-100/90 bg-[#fffaf5]/92 shadow-[0_10px_30px_-24px_rgba(67,20,7,0.45)] backdrop-blur-md';

    const mutedText = overHero || isLight ? 'text-white/70' : 'text-stone-500';
    const navText = overHero || isLight ? 'text-white/90 hover:text-white' : 'text-stone-600 hover:text-stone-900';
    const iconBtn =
        overHero || isLight
            ? 'border-white/20 bg-white/10 text-white hover:bg-white/15'
            : 'border-orange-100 bg-white text-stone-800 hover:border-orange-200 hover:text-orange-700';
    const locationTone = overHero || isLight ? 'light' : 'dark';

    return (
        <>
            <header className={shellClass}>
                <div className="mx-auto max-w-6xl px-4">
                    <div className="flex h-[4.75rem] items-center justify-between gap-3">
                        <div className="flex min-w-0 items-center gap-2 sm:gap-4">
                            <BrandLogo
                                name={app.name}
                                tone={overHero || isLight ? 'light' : 'dark'}
                                size="md"
                            />

                            {showCustomerNav && (
                                <>
                                    <span
                                        className={`hidden h-8 w-px shrink-0 sm:block ${
                                            overHero || isLight ? 'bg-white/20' : 'bg-orange-100'
                                        }`}
                                    />
                                    <LocationPicker tone={locationTone} className="hidden sm:block" />
                                </>
                            )}
                        </div>

                        <div className="flex shrink-0 items-center gap-1 sm:gap-2">
                            <nav className="hidden items-center gap-0.5 lg:flex">
                                {primaryLinks.map((item) => (
                                    <Link
                                        key={item.href}
                                        href={item.href}
                                        prefetch
                                        cacheFor={item.cacheFor}
                                        className={`inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium transition ${navText}`}
                                    >
                                        {item.icon === 'search' && <SearchIcon />}
                                        {item.icon === 'bag' && <BagIcon />}
                                        {item.icon === 'offers' && <OffersIcon />}
                                        <span>{item.label}</span>
                                    </Link>
                                ))}
                            </nav>

                            {auth.user && (role === 'customer' || role === 'admin') && (
                                <Link
                                    href="/cart"
                                    prefetch
                                    cacheFor="10s"
                                    aria-label={`Cart${cartCount > 0 ? `, ${cartCount} items` : ''}`}
                                    className={`relative inline-flex h-10 w-10 items-center justify-center rounded-xl border transition ${iconBtn}`}
                                >
                                    <CartIcon />
                                    {cartCount > 0 && (
                                        <span className="absolute -right-1.5 -top-1.5 inline-flex min-w-5 items-center justify-center rounded-full bg-orange-500 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white">
                                            {cartCount > 99 ? '99+' : cartCount}
                                        </span>
                                    )}
                                </Link>
                            )}

                            {auth.user ? (
                                <div className="hidden items-center gap-2 xl:flex">
                                    <div
                                        className={`hidden items-center gap-2 rounded-xl border px-3 py-1.5 2xl:flex ${
                                            overHero || isLight
                                                ? 'border-white/15 bg-white/10'
                                                : 'border-orange-100 bg-orange-50/70'
                                        }`}
                                    >
                                        <span
                                            className={`flex h-7 w-7 items-center justify-center rounded-full text-xs font-bold ${
                                                overHero || isLight
                                                    ? 'bg-white text-stone-900'
                                                    : 'bg-orange-600 text-white'
                                            }`}
                                        >
                                            {auth.user.name.slice(0, 1).toUpperCase()}
                                        </span>
                                        <span
                                            className={`max-w-[8rem] truncate text-sm font-medium ${
                                                overHero || isLight ? 'text-white' : 'text-stone-800'
                                            }`}
                                        >
                                            {auth.user.name}
                                        </span>
                                    </div>
                                    <form onSubmit={submitLogout}>
                                        <button
                                            type="submit"
                                            className={`rounded-xl px-3.5 py-2 text-sm font-semibold transition ${
                                                overHero || isLight
                                                    ? 'bg-white text-stone-900 hover:bg-orange-50'
                                                    : 'bg-stone-900 text-white hover:bg-stone-800'
                                            }`}
                                        >
                                            Log out
                                        </button>
                                    </form>
                                </div>
                            ) : (
                                <Link
                                    href="/login"
                                    prefetch
                                    className={`hidden items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-semibold transition sm:inline-flex ${navText}`}
                                >
                                    <UserIcon />
                                    Sign in
                                </Link>
                            )}

                            <button
                                type="button"
                                aria-label={menuOpen ? 'Close menu' : 'Open menu'}
                                aria-expanded={menuOpen}
                                onClick={() => setMenuOpen((open) => !open)}
                                className={`inline-flex h-10 w-10 items-center justify-center rounded-xl border transition lg:hidden ${iconBtn}`}
                            >
                                {menuOpen ? <CloseIcon /> : <MenuIcon />}
                            </button>
                        </div>
                    </div>

                    {showCustomerNav && (
                        <div className="pb-3 sm:hidden">
                            <LocationPicker tone={locationTone} />
                        </div>
                    )}
                </div>
            </header>

            {menuOpen && (
                <div className="fixed inset-0 z-40 lg:hidden">
                    <button
                        type="button"
                        aria-label="Close menu overlay"
                        className="absolute inset-0 bg-stone-950/45 backdrop-blur-[1px]"
                        onClick={() => setMenuOpen(false)}
                    />
                    <aside className="absolute inset-y-0 right-0 flex w-[min(100%,20rem)] flex-col bg-[#fffaf5] shadow-2xl animate-drawer-in">
                        <div className="flex items-center justify-between border-b border-orange-100 px-4 py-4">
                            <p className="font-[family-name:var(--font-display)] text-lg font-semibold text-orange-800">
                                Menu
                            </p>
                            <button
                                type="button"
                                aria-label="Close menu"
                                onClick={() => setMenuOpen(false)}
                                className="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-orange-100 text-stone-700"
                            >
                                <CloseIcon />
                            </button>
                        </div>

                        <nav className="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                            {[...primaryLinks, ...roleLinks.filter((item) => item.href === '/addresses')].map(
                                (item) => (
                                    <Link
                                        key={item.href}
                                        href={item.href}
                                        prefetch
                                        cacheFor={item.cacheFor}
                                        onClick={() => setMenuOpen(false)}
                                        className="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold text-stone-800 hover:bg-orange-50 hover:text-orange-700"
                                    >
                                        {item.icon === 'search' && <SearchIcon />}
                                        {item.icon === 'bag' && <BagIcon />}
                                        {item.icon === 'offers' && <OffersIcon />}
                                        <span>{item.label}</span>
                                    </Link>
                                ),
                            )}

                            {auth.user && (role === 'customer' || role === 'admin') && (
                                <Link
                                    href="/cart"
                                    prefetch
                                    cacheFor="10s"
                                    onClick={() => setMenuOpen(false)}
                                    className="flex items-center justify-between rounded-xl px-3 py-3 text-sm font-semibold text-stone-800 hover:bg-orange-50 hover:text-orange-700"
                                >
                                    <span>Cart</span>
                                    {cartCount > 0 && (
                                        <span className="rounded-full bg-orange-500 px-2 py-0.5 text-[11px] font-bold text-white">
                                            {cartCount}
                                        </span>
                                    )}
                                </Link>
                            )}
                        </nav>

                        <div className="border-t border-orange-100 p-4">
                            {auth.user ? (
                                <div className="space-y-3">
                                    <div>
                                        <p className="text-sm font-semibold text-stone-900">{auth.user.name}</p>
                                        <p className={`text-xs ${mutedText}`}>{auth.user.email}</p>
                                    </div>
                                    <form onSubmit={submitLogout}>
                                        <button
                                            type="submit"
                                            className="w-full rounded-xl bg-stone-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-stone-800"
                                        >
                                            Log out
                                        </button>
                                    </form>
                                </div>
                            ) : (
                                <Link
                                    href="/login"
                                    prefetch
                                    onClick={() => setMenuOpen(false)}
                                    className="flex w-full items-center justify-center rounded-xl bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-500"
                                >
                                    Sign in
                                </Link>
                            )}
                        </div>
                    </aside>
                </div>
            )}
        </>
    );
}

function CartIcon() {
    return (
        <svg viewBox="0 0 24 24" className="h-5 w-5" fill="none" aria-hidden>
            <path
                d="M4 6h2.2l1.1 9.2a2 2 0 0 0 2 1.8h7.9a2 2 0 0 0 2-1.7L20 8H7"
                stroke="currentColor"
                strokeWidth="1.8"
                strokeLinecap="round"
                strokeLinejoin="round"
            />
            <circle cx="10" cy="20" r="1.2" fill="currentColor" />
            <circle cx="17" cy="20" r="1.2" fill="currentColor" />
        </svg>
    );
}

function MenuIcon() {
    return (
        <svg viewBox="0 0 24 24" className="h-5 w-5" fill="none" aria-hidden>
            <path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" />
        </svg>
    );
}

function CloseIcon() {
    return (
        <svg viewBox="0 0 24 24" className="h-5 w-5" fill="none" aria-hidden>
            <path d="M6 6l12 12M18 6L6 18" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" />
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

function BagIcon() {
    return (
        <svg viewBox="0 0 24 24" className="h-4 w-4" fill="none" aria-hidden>
            <path
                d="M6 8h12l-1 12H7L6 8Z"
                stroke="currentColor"
                strokeWidth="1.8"
                strokeLinejoin="round"
            />
            <path d="M9 8V7a3 3 0 0 1 6 0v1" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" />
        </svg>
    );
}

function OffersIcon() {
    return (
        <svg viewBox="0 0 24 24" className="h-4 w-4" fill="none" aria-hidden>
            <path
                d="M4 12l8-8 8 8-8 8-8-8Z"
                stroke="currentColor"
                strokeWidth="1.8"
                strokeLinejoin="round"
            />
            <circle cx="10" cy="10" r="1.2" fill="currentColor" />
        </svg>
    );
}

function UserIcon() {
    return (
        <svg viewBox="0 0 24 24" className="h-4 w-4" fill="none" aria-hidden>
            <circle cx="12" cy="8" r="3.2" stroke="currentColor" strokeWidth="1.8" />
            <path
                d="M5 19c1.8-3.2 4-4.8 7-4.8S17.2 15.8 19 19"
                stroke="currentColor"
                strokeWidth="1.8"
                strokeLinecap="round"
            />
        </svg>
    );
}
