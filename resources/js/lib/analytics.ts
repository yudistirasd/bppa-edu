import { router } from '@inertiajs/svelte';

interface Ga4RuntimeConfig {
    measurementId: string;
    excludeAdmin: boolean;
}

declare global {
    interface Window {
        dataLayer?: unknown[];
        gtag?: (...args: unknown[]) => void;
        __GA4_CONFIG__?: Ga4RuntimeConfig;
    }
}

let lastTrackedLocation = '';

function shouldTrackPath(pathname: string, excludeAdmin: boolean): boolean {
    if (!excludeAdmin) {
        return true;
    }

    return pathname !== '/admin' && !pathname.startsWith('/admin/');
}

function sendPageView(rawUrl?: string): void {
    const config = window.__GA4_CONFIG__;
    if (!config?.measurementId || typeof window.gtag !== 'function') {
        return;
    }

    const url = new URL(rawUrl ?? window.location.href, window.location.origin);

    if (!shouldTrackPath(url.pathname, config.excludeAdmin)) {
        return;
    }

    const location = `${url.origin}${url.pathname}${url.search}`;
    if (location === lastTrackedLocation) {
        return;
    }

    lastTrackedLocation = location;

    window.gtag('event', 'page_view', {
        send_to: config.measurementId,
        page_path: `${url.pathname}${url.search}`,
        page_location: location,
        page_title: document.title,
    });
}

export function initializeAnalytics(): void {
    if (
        typeof window === 'undefined' ||
        !window.__GA4_CONFIG__?.measurementId
    ) {
        return;
    }

    sendPageView();

    router.on('navigate', (event) => {
        const nextUrl = event.detail.page.url;
        window.requestAnimationFrame(() => {
            sendPageView(nextUrl);
        });
    });
}
