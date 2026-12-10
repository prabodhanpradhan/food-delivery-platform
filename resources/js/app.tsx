import '../css/app.css';
import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { CartCountProvider } from '@/Contexts/CartCountContext';

const appName = import.meta.env.VITE_APP_NAME || 'Food Delivery';

createInertiaApp({
    title: (title) => (title ? `${title} · ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.tsx`,
            import.meta.glob('./Pages/**/*.tsx'),
        ),
    setup({ el, App, props }) {
        createRoot(el).render(
            <App {...props}>
                {({ Component, props: pageProps, key }) => (
                    <CartCountProvider>
                        <Component {...pageProps} key={key} />
                    </CartCountProvider>
                )}
            </App>,
        );
    },
    progress: {
        color: '#ea580c',
        // Avoid flashing the bar on fast/prefetched navigations.
        delay: 250,
    },
});
