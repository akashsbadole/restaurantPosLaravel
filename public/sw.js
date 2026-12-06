const CACHE = 'appixen-shell-v2';
const SHELL = ['/', '/manifest.webmanifest', '/icon.svg'];

// Only these path prefixes are safe to cache-first. Everything else
// (API/poll endpoints, dynamic pages) must always hit the network so the
// UI never shows stale data (e.g. the kitchen board re-showing served orders).
const STATIC_PREFIXES = ['/build/', '/js/', '/css/', '/images/', '/icons/', '/storage/menu-items/'];

function isStaticAsset(url) {
    return STATIC_PREFIXES.some((prefix) => url.pathname.startsWith(prefix));
}

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(SHELL)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k)))
        ).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;

    if (req.method !== 'GET') {
        return;
    }

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    // Network-first for pages/navigation; fall back to cache when offline.
    if (req.mode === 'navigate') {
        event.respondWith(
            fetch(req).catch(() => caches.match(req).then((hit) => hit || caches.match('/')))
        );
        return;
    }

    // Cache-first ONLY for static assets. Dynamic/API requests always go to the
    // network and are never written to the cache.
    if (isStaticAsset(url)) {
        event.respondWith(
            caches.match(req).then((hit) => hit || fetch(req).then((res) => {
                const copy = res.clone();
                caches.open(CACHE).then((cache) => cache.put(req, copy)).catch(() => {});
                return res;
            }))
        );
        return;
    }

    // Default: pass through to the network without caching.
});