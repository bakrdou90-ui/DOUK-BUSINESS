/*
 * DOUK BUSINESS — service worker (application installable).
 * Confidentialité : les pages et les données de l'entreprise ne sont JAMAIS mises en cache
 * (appareils partagés) ; seuls les fichiers statiques (CSS, JS, icônes) et la page hors ligne le sont.
 */
const VERSION = 'douk-v1';
const OFFLINE_URL = new URL('offline.html', self.registration.scope).toString();
const PRECACHE = [OFFLINE_URL, new URL('css/app.css', self.registration.scope).toString(), new URL('icons/icon-192.png', self.registration.scope).toString()];

self.addEventListener('install', function (event) {
    event.waitUntil(caches.open(VERSION).then(function (cache) { return cache.addAll(PRECACHE); }).then(function () { return self.skipWaiting(); }));
});

self.addEventListener('activate', function (event) {
    event.waitUntil(caches.keys().then(function (keys) {
        return Promise.all(keys.filter(function (key) { return key !== VERSION; }).map(function (key) { return caches.delete(key); }));
    }).then(function () { return self.clients.claim(); }));
});

function isStatic(url) {
    return url.origin === self.location.origin && /\/(css|js|icons)\/|\/favicon\.(svg|ico)$/.test(url.pathname) && !/\/sw\.js$/.test(url.pathname);
}

self.addEventListener('fetch', function (event) {
    var request = event.request;
    if (request.method !== 'GET') {
        return;
    }
    var url = new URL(request.url);

    // Pages : toujours le réseau ; hors connexion, la page d'information.
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(function () { return caches.match(OFFLINE_URL); }));
        return;
    }

    // Fichiers statiques : cache d'abord, mis à jour en arrière-plan.
    if (isStatic(url)) {
        event.respondWith(caches.open(VERSION).then(function (cache) {
            return cache.match(request).then(function (cached) {
                var network = fetch(request).then(function (response) {
                    if (response.ok) { cache.put(request, response.clone()); }
                    return response;
                }).catch(function () { return cached; });
                return cached || network;
            });
        }));
    }
});
