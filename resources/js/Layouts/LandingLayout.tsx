import { PropsWithChildren } from 'react';
import SiteHeader from '@/Components/SiteHeader';

type LandingLayoutProps = PropsWithChildren<{
    transparentHeader?: boolean;
}>;

export default function LandingLayout({ children, transparentHeader = false }: LandingLayoutProps) {
    return (
        <div className="min-h-screen bg-stone-950 text-stone-100">
            <SiteHeader tone="light" transparent={transparentHeader} />
            {children}
        </div>
    );
}
