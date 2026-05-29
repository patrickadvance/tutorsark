// TutorsArk Service Worker — combined offline experience + push + sync + widgets
const CACHE_NAME = 'tutorsark-v1';
const offlineFallbackPage = '/offline.html';

const STATIC_ASSETS = [
    '/manifest.webmanifest',
    '/icon.png',
    '/apple-touch-icon.png',
    '/favicon.ico',
    offlineFallbackPage,
];

// ─── Install: pre-cache static assets + offline page ─────────────────────────
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.addAll(STATIC_ASSETS)),
    );
    self.skipWaiting();
});

// ─── Activate: clean old caches + enable navigation preload ──────────────────
self.addEventListener('activate', (event) => {
    event.waitUntil(
        (async () => {
            // Navigation preload speeds up page loads by starting the network
            // request while the service worker is still booting.
            if ('navigationPreload' in self.registration) {
                await self.registration.navigationPreload.enable();
            }
            const keys = await caches.keys();
            await Promise.all(
                keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key)),
            );
        })(),
    );
    self.clients.claim();
});

// ─── Fetch ────────────────────────────────────────────────────────────────────
// /build/ assets  → cache-first  (immutable Vite hashed files)
// navigate        → network-first (Inertia pages), offline.html on total failure
// everything else → network-first, update cache on the way through
self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    if (request.method !== 'GET') return;
    if (url.protocol !== 'http:' && url.protocol !== 'https:') return;
    if (url.origin !== self.location.origin) return;

    // Cache-first for immutable Vite build assets
    if (url.pathname.startsWith('/build/')) {
        event.respondWith(
            caches.match(request).then((cached) => cached ?? fetchAndCache(request)),
        );
        return;
    }

    // Network-first for HTML navigation
    if (request.mode === 'navigate') {
        event.respondWith(
            (async () => {
                try {
                    const preload = await event.preloadResponse;
                    if (preload) {
                        event.waitUntil(updateCache(request, preload.clone()));
                        return preload;
                    }
                    const response = await fetch(request);
                    event.waitUntil(updateCache(request, response.clone()));
                    return response;
                } catch {
                    addToSyncQueue(request);
                    return (await caches.match(request)) ?? (await caches.match(offlineFallbackPage));
                }
            })(),
        );
        return;
    }

    // Network-first for all other same-origin GET requests
    event.respondWith(
        fetch(request)
            .then((response) => {
                event.waitUntil(updateCache(request, response.clone()));
                return response;
            })
            .catch(() => {
                addToSyncQueue(request);
                return fromCache(request);
            }),
    );
});

// ─── Push notifications ───────────────────────────────────────────────────────
self.addEventListener('push', (event) => {
    if (!(self.Notification && self.Notification.permission === 'granted')) return;

    if (event.data) {
        const msg = event.data.json();
        event.waitUntil(
            self.registration.showNotification(msg.title, {
                body: msg.body,
                icon: msg.icon ?? '/icon.png',
                badge: msg.badge,
                image: msg.image,
                actions: msg.actions,
                vibrate: msg.vibrate,
                tag: msg.tag,
                data: msg.data,
                requireInteraction: msg.requireInteraction,
            }),
        );
    }
});

// ─── Notification click → focus or open app ───────────────────────────────────
self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    // Resolve the target URL: action button URL → data.action_url → '/'
    const targetUrl =
        event.action ||
        (event.notification.data && event.notification.data.action_url) ||
        '/';

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
            // Try to focus an existing window that already has the target URL open
            for (const client of clientList) {
                if (client.url === targetUrl && 'focus' in client) return client.focus();
            }
            // Otherwise focus any open window and navigate it, or open a new one
            for (const client of clientList) {
                if ('navigate' in client && 'focus' in client) {
                    return client.focus().then(() => client.navigate(targetUrl));
                }
            }
            if (clients.openWindow) return clients.openWindow(targetUrl);
        }),
    );
});

// ─── Background sync — retry queued requests when back online ────────────────
self.addEventListener('sync', (event) => {
    if (event.tag === 'syncQueue') {
        event.waitUntil(syncQueue());
    }
});

// ─── Periodic sync — update widgets ──────────────────────────────────────────
self.addEventListener('periodicsync', (event) => {
    const widget = self.widgets?.getByTag(event.tag);
    if (widget && 'update' in widget.definition) {
        event.waitUntil(updateWidget(widget));
    }
});

// ─── Widget lifecycle ─────────────────────────────────────────────────────────
self.addEventListener('widgetinstall', (event) => {
    event.waitUntil(onWidgetInstall(event.widget));
});

self.addEventListener('widgetuninstall', (event) => {
    event.waitUntil(onWidgetUninstall(event.widget));
});

self.addEventListener('widgetclick', (event) => {
    // Handle widget action clicks here
});

// ─── Helpers ──────────────────────────────────────────────────────────────────
async function fetchAndCache(request) {
    const cache = await caches.open(CACHE_NAME);
    const response = await fetch(request);
    if (response.ok) cache.put(request, response.clone());
    return response;
}

async function fromCache(request) {
    const cache = await caches.open(CACHE_NAME);
    const matched = await cache.match(request);
    if (!matched || matched.status === 404) {
        if (request.destination !== 'document' || request.mode !== 'navigate') {
            return Promise.reject('no-match');
        }
        return cache.match(offlineFallbackPage);
    }
    return matched;
}

async function updateCache(request, response) {
    const cache = await caches.open(CACHE_NAME);
    return cache.put(request, response);
}

async function addToSyncQueue(request) {
    // TODO: persist failed request to IndexedDB for retry
    console.warn('[SW] Queued for sync:', request.url);
}

async function syncQueue() {
    // TODO: replay persisted requests from IndexedDB
}

async function onWidgetInstall(widget) {
    const tags = await self.registration.periodicSync.getTags();
    if (!tags.includes(widget.definition.tag)) {
        await self.registration.periodicSync.register(widget.definition.tag, {
            minInterval: widget.definition.update,
        });
    }
    await updateWidget(widget);
}

async function onWidgetUninstall(widget) {
    if (widget.instances.length === 1 && 'update' in widget.definition) {
        await self.registration.periodicSync.unregister(widget.definition.tag);
    }
}

async function updateWidget(widget) {
    const template = await (await fetch(widget.definition.msAcTemplate)).text();
    const data = await (await fetch(widget.definition.data)).text();
    await self.widgets.updateByTag(widget.definition.tag, { template, data });
}
