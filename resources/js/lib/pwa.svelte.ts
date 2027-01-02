interface BeforeInstallPromptEvent extends Event {
    readonly platforms: string[];
    readonly userChoice: Promise<{
        outcome: 'accepted' | 'dismissed';
        platform: string;
    }>;
    prompt(): Promise<void>;
}

let deferredPrompt = $state<BeforeInstallPromptEvent | null>(null);
let isInstalled = $state(false);
let isIosInstallable = $state(false);
let pushSupported = $state(false);
let pushPermission = $state<NotificationPermission>('default');
let pushSubscribed = $state(false);
let pushBusy = $state(false);
let initialized = false;

function detectStandalone(): boolean {
    if (typeof window === 'undefined') return false;
    return (
        window.matchMedia('(display-mode: standalone)').matches ||
        (window.navigator as Navigator & { standalone?: boolean })
            .standalone === true
    );
}

function detectIosSafari(): boolean {
    if (typeof window === 'undefined') return false;
    const ua = window.navigator.userAgent;
    const isIos = /iPad|iPhone|iPod/.test(ua);
    const isSafari = /Safari/.test(ua) && !/CriOS|FxiOS|EdgiOS|OPiOS/.test(ua);
    return isIos && isSafari;
}

function urlBase64ToUint8Array(base64String: string): Uint8Array<ArrayBuffer> {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding)
        .replace(/-/g, '+')
        .replace(/_/g, '/');
    const rawData = window.atob(base64);
    const buffer = new ArrayBuffer(rawData.length);
    const outputArray = new Uint8Array(buffer);
    for (let i = 0; i < rawData.length; ++i) {
        outputArray[i] = rawData.charCodeAt(i);
    }
    return outputArray;
}

function csrfHeaders(): Record<string, string> {
    const headers: Record<string, string> = {
        Accept: 'application/json',
        'Content-Type': 'application/json',
    };
    const xsrfCookie = document.cookie
        .split('; ')
        .find((row) => row.startsWith('XSRF-TOKEN='))
        ?.split('=')[1];
    const csrfMeta =
        document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
            ?.content ?? '';

    if (xsrfCookie) {
        headers['X-XSRF-TOKEN'] = decodeURIComponent(xsrfCookie);
    } else if (csrfMeta) {
        headers['X-CSRF-TOKEN'] = csrfMeta;
    }
    return headers;
}

async function syncPushState(): Promise<void> {
    if (
        typeof window === 'undefined' ||
        !('serviceWorker' in navigator) ||
        !('PushManager' in window) ||
        !('Notification' in window)
    ) {
        pushSupported = false;
        pushSubscribed = false;
        return;
    }

    pushSupported = true;
    pushPermission = Notification.permission;

    try {
        const registration = await navigator.serviceWorker.ready;
        const subscription = await registration.pushManager.getSubscription();
        pushSubscribed =
            subscription !== null && Notification.permission === 'granted';
    } catch {
        pushSubscribed = false;
    }
}

export const pwaStore = {
    get canInstall(): boolean {
        return !isInstalled && deferredPrompt !== null;
    },
    get isIosInstallable(): boolean {
        return !isInstalled && isIosInstallable && deferredPrompt === null;
    },
    get isInstalled(): boolean {
        return isInstalled;
    },
    get pushSupported(): boolean {
        return pushSupported;
    },
    get pushPermission(): NotificationPermission {
        return pushPermission;
    },
    get pushSubscribed(): boolean {
        return pushSubscribed;
    },
    get pushBusy(): boolean {
        return pushBusy;
    },

    init(): void {
        if (initialized || typeof window === 'undefined') return;
        initialized = true;

        isInstalled = detectStandalone();
        isIosInstallable = !isInstalled && detectIosSafari();

        if ('serviceWorker' in navigator) {
            void navigator.serviceWorker
                .register('/sw.js', { scope: '/' })
                .then(() => syncPushState())
                .catch(() => {
                    // Ignore registration failures in unsupported contexts.
                });
        }

        window.addEventListener('beforeinstallprompt', (event: Event) => {
            event.preventDefault();
            deferredPrompt = event as BeforeInstallPromptEvent;
        });

        window.addEventListener('appinstalled', () => {
            deferredPrompt = null;
            isInstalled = true;
        });
    },

    async promptInstall(): Promise<'accepted' | 'dismissed' | 'unavailable'> {
        if (!deferredPrompt) return 'unavailable';
        const promptEvent = deferredPrompt;
        await promptEvent.prompt();
        const choice = await promptEvent.userChoice;
        if (choice.outcome === 'accepted') {
            deferredPrompt = null;
            isInstalled = true;
        }
        return choice.outcome;
    },

    async enablePush(vapidPublicKey: string): Promise<boolean> {
        if (!pushSupported || pushBusy || !vapidPublicKey) return false;
        pushBusy = true;

        try {
            const permission = await Notification.requestPermission();
            pushPermission = permission;
            if (permission !== 'granted') {
                pushSubscribed = false;
                return false;
            }

            const registration = await navigator.serviceWorker.ready;
            let subscription = await registration.pushManager.getSubscription();

            if (!subscription) {
                subscription = await registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(vapidPublicKey),
                });
            }

            const json = subscription.toJSON();
            const response = await fetch('/push-subscriptions', {
                method: 'POST',
                credentials: 'same-origin',
                headers: csrfHeaders(),
                body: JSON.stringify({
                    endpoint: json.endpoint,
                    keys: json.keys,
                }),
            });

            if (!response.ok) {
                return false;
            }

            pushSubscribed = true;
            return true;
        } catch {
            return false;
        } finally {
            pushBusy = false;
        }
    },

    async disablePush(): Promise<boolean> {
        if (!pushSupported || pushBusy) return false;
        pushBusy = true;

        try {
            const registration = await navigator.serviceWorker.ready;
            const subscription =
                await registration.pushManager.getSubscription();
            if (subscription) {
                await fetch('/push-subscriptions', {
                    method: 'DELETE',
                    credentials: 'same-origin',
                    headers: csrfHeaders(),
                    body: JSON.stringify({ endpoint: subscription.endpoint }),
                });
                await subscription.unsubscribe();
            }

            pushSubscribed = false;
            return true;
        } catch {
            return false;
        } finally {
            pushBusy = false;
        }
    },
};
