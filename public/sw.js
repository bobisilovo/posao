/*
 * Posao service worker — offline shell is intentionally not cached.
 * The app requires a live server for authentication, geolocation checks
 * and work-session writes, so every request is passed through to the
 * network. The worker only exists to make the site installable as a PWA.
 */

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
