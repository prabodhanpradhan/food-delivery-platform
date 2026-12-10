import { PropsWithChildren } from 'react';
import FlashBanner from '@/Components/FlashBanner';
import SiteHeader from '@/Components/SiteHeader';

export default function AppLayout({ children }: PropsWithChildren) {
    return (
        <div className="min-h-screen bg-[linear-gradient(180deg,#fff7ed_0%,#fafaf9_35%,#f5f5f4_100%)] text-stone-900">
            <SiteHeader tone="dark" />
            <main className="mx-auto max-w-6xl px-4 py-8">
                <FlashBanner />
                {children}
            </main>
        </div>
    );
}
