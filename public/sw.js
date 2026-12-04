/*
 * Service worker for the shop app (PWA).
 * Pages always come fresh from the internet; when offline, the last copy or the "No internet" page is shown.
 * CSS, JS, icons, fonts and product photos are kept in the phone for speed.
 * The admin panel and Livewire requests are never cached.
 */
const VERSION = 'v1';
const PAGES = 'pages-' + VERSION;
const ASSETS = 'assets-' + VERSION;
const OFFLINE_URL = '/offline';

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(PAGES)
            .then((cache) => cache.addAll([OFFLINE_URL, '/icons/icon-192.png']))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((key) => ![PAGES, ASSETS].includes(key)).map((key) => caches.delete(key))))
            .then(() => self.clients.claim())
    );
});

function isAsset(url) {
    return /^\/(css|js|icons|storage)\//.test(url.pathname)
        || url.hostname === 'fonts.googleapis.com'
        || url.hostname === 'fonts.gstatic.com';
}

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (request.method !== 'GET') return;
    if (url.origin === location.origin && /^\/(admin|livewire)/.test(url.pathname)) return;

    // Pages: network first, then the saved copy, then the offline page.
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    if (response.ok && url.origin === location.origin && !/^\/(cart|checkout|account|order)/.test(url.pathname)) {
                        const copy = response.clone();
                        caches.open(PAGES).then((cache) => cache.put(request, copy));
                    }
                    return response;
                })
                .catch(() => caches.match(request).then((saved) => saved || caches.match(OFFLINE_URL)))
        );
        return;
    }

    // Files: answer from the phone at once, refresh in the background.
    if (isAsset(url)) {
        event.respondWith(
            caches.open(ASSETS).then((cache) =>
                cache.match(request).then((saved) => {
                    const fresh = fetch(request)
                        .then((response) => {
                            if (response.ok || response.type === 'opaque') cache.put(request, response.clone());
                            return response;
                        })
                        .catch(() => saved);
                    return saved || fresh;
                })
            )
        );
    }
});
