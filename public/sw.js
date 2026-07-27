/**
 * CouchPotato service worker.
 *
 * Its only job is to make the site installable: Chrome will not offer an install prompt unless the
 * app can answer a navigation request while offline. So it precaches one static fallback page and
 * serves it when a navigation fails. Nothing else is cached.
 *
 * ─────────────────────────────────────────────────────────────────────────────────────────────────
 * DO NOT ADD HTML CACHING HERE.
 *
 * Every page is rendered by Livewire, which embeds a component snapshot and checksum in the markup,
 * and Blade embeds a per-session CSRF token. Serving a stale cached document breaks both: wire:click
 * posts an outdated snapshot that the server rejects, and every POST (logout, login, register) fails
 * with a 419. Caching build assets or TMDB posters would be safe; documents are not.
 * ─────────────────────────────────────────────────────────────────────────────────────────────────
 */

const CACHE = 'couchpotato-offline-v1';
const OFFLINE_URL = '/offline.html';

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE).then((cache) => cache.add(OFFLINE_URL))
    );

    // Take over straight away rather than waiting for every old tab to close.
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) => Promise.all(keys.filter((key) => key !== CACHE).map((key) => caches.delete(key))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    // Only navigations are handled. Everything else — assets, images, Livewire's XHR — goes straight
    // to the network untouched.
    if (event.request.mode !== 'navigate') {
        return;
    }

    event.respondWith(
        fetch(event.request).catch(() => caches.match(OFFLINE_URL))
    );
});
