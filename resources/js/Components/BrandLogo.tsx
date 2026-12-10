import { Link } from '@inertiajs/react';

type BrandLogoProps = {
    name: string;
    href?: string;
    tone?: 'light' | 'dark';
    size?: 'sm' | 'md' | 'lg';
};

const sizeMap = {
    sm: { mark: 'h-8 w-8', text: 'text-lg', gap: 'gap-2' },
    md: { mark: 'h-10 w-10', text: 'text-xl', gap: 'gap-2.5' },
    lg: { mark: 'h-12 w-12', text: 'text-2xl sm:text-3xl', gap: 'gap-3' },
};

export default function BrandLogo({
    name,
    href = '/',
    tone = 'dark',
    size = 'md',
}: BrandLogoProps) {
    const textColor = tone === 'light' ? 'text-white' : 'text-[#9a3412]';
    const sizes = sizeMap[size];

    return (
        <Link
            href={href}
            prefetch
            cacheFor="30s"
            className={`group inline-flex items-center ${sizes.gap} no-underline`}
        >
            <span className="relative shrink-0">
                <img
                    src="/images/logo.svg"
                    alt=""
                    className={`${sizes.mark} rounded-2xl shadow-[0_8px_20px_-12px_rgba(154,52,18,0.55)] transition duration-300 group-hover:scale-[1.03]`}
                />
            </span>
            <span className="min-w-0">
                <span
                    className={`block truncate font-[family-name:var(--font-display)] ${sizes.text} font-semibold tracking-tight ${textColor}`}
                >
                    {name}
                </span>
                {size !== 'sm' && (
                    <span
                        className={`block text-[11px] font-medium tracking-[0.14em] uppercase ${
                            tone === 'light' ? 'text-white/55' : 'text-orange-700/60'
                        }`}
                    >
                        Food delivery
                    </span>
                )}
            </span>
        </Link>
    );
}
