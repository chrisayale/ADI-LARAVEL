/*
 * Lets ADI-digital be installed, and shows a clear page without a connection.
 *
 * Only libraries, fonts and the offline page are kept on the device. No page, amount,
 * photo or answer of the application is ever kept: a phone can be lost or shared, and an
 * old balance must not pass for the real one.
 *
 * Change CACHE when offline.html or its icon changes.
 */
const CACHE = 'adi-1';
const OFFLINE = '/offline.html';
const KEPT = /^\/(vendor|build)\/.+\.(css|js|woff2?|ttf)$/;

self.addEventListener('install', event => {
    event.waitUntil(caches.open(CACHE).then(cache => cache.addAll([OFFLINE, '/icons/app-192.png'])).then(() => self.skipWaiting()));
});

self.addEventListener('activate', event => {
    event.waitUntil(caches.keys().then(names => Promise.all(names.filter(name => name !== CACHE).map(name => caches.delete(name)))).then(() => self.clients.claim()));
});

self.addEventListener('fetch', event => {
    const request = event.request;
    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => request.method === 'GET'
            ? caches.match(OFFLINE)
            // The server may have received the form before the connection was lost. Another
            // address, so that "reload" cannot send the same payment a second time.
            : Response.redirect(OFFLINE + '?sent=1', 303)));
    } else if (request.method === 'GET' && (KEPT.test(url.pathname) || url.pathname === '/icons/app-192.png')) {
        event.respondWith(caches.match(request).then(kept => kept || fetch(request).then(answer => {
            if (answer.status === 200 && answer.type === 'basic') {
                const copy = answer.clone();
                event.waitUntil(caches.open(CACHE).then(cache => cache.put(request, copy)));
            }
            return answer;
        })));
    }
});
