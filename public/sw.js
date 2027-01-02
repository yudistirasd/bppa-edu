self.addEventListener('install', () => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET') {
        return;
    }

    event.respondWith(fetch(event.request));
});

self.addEventListener('push', (event) => {
    if (!event.data) {
        return;
    }

    let payload = {};
    try {
        payload = event.data.json();
    } catch {
        payload = {
            title: 'BBP Academy',
            message: event.data.text(),
        };
    }

    const title = payload.title || 'BBP Academy';
    const message = payload.message || '';
    const actionUrl = payload.action_url || '/dashboard';
    const notificationId = payload.id || null;

    event.waitUntil(
        (async () => {
            const clientList = await self.clients.matchAll({
                type: 'window',
                includeUncontrolled: true,
            });

            const visibleClients = clientList.filter(
                (client) => client.visibilityState === 'visible',
            );

            // Foreground: forward to active tab so UI shows toast without double OS popup.
            if (visibleClients.length > 0) {
                for (const client of visibleClients) {
                    client.postMessage({
                        type: 'PUSH_NOTIFICATION',
                        payload: {
                            id: notificationId,
                            category: payload.category || 'system',
                            title,
                            message,
                            variant: payload.variant || 'info',
                            action_url: actionUrl,
                            status: payload.status || null,
                            is_read: false,
                            created_at:
                                payload.created_at || new Date().toISOString(),
                        },
                    });
                }
                return;
            }

            await self.registration.showNotification(title, {
                body: message,
                icon: '/android-chrome-192x192.png',
                badge: '/favicon-32x32.png',
                tag: notificationId || 'bbp-notification',
                data: {
                    id: notificationId,
                    url: actionUrl,
                },
            });
        })(),
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const targetUrl = event.notification.data?.url || '/dashboard';

    event.waitUntil(
        (async () => {
            const clientList = await self.clients.matchAll({
                type: 'window',
                includeUncontrolled: true,
            });

            for (const client of clientList) {
                if ('focus' in client) {
                    await client.focus();
                    if ('navigate' in client) {
                        await client.navigate(targetUrl);
                    }
                    return;
                }
            }

            if (self.clients.openWindow) {
                await self.clients.openWindow(targetUrl);
            }
        })(),
    );
});
