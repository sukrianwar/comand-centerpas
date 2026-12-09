import { cleanupOutdatedCaches, precacheAndRoute } from 'workbox-precaching';
import { registerRoute } from 'workbox-routing';
import { CacheFirst, NetworkFirst } from 'workbox-strategies';
import { ExpirationPlugin } from 'workbox-expiration';
import { clientsClaim } from 'workbox-core';

self.skipWaiting();
clientsClaim();

precacheAndRoute(self.__WB_MANIFEST);
cleanupOutdatedCaches();

const MEMBER_PAGE_CACHE = 'sentinel-member-pages-v1';
const ASSET_CACHE = 'sentinel-assets-v1';
const OFFLINE_CACHE = 'sentinel-offline-v1';
const OFFLINE_URL = '/offline.html';

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(OFFLINE_CACHE).then((cache) => cache.add(new Request(OFFLINE_URL, { cache: 'reload' })))
    );
    self.skipWaiting();
});

const memberPageStrategy = new NetworkFirst({
    cacheName: MEMBER_PAGE_CACHE,
    networkTimeoutSeconds: 5,
    plugins: [
        new ExpirationPlugin({
            maxEntries: 20,
            maxAgeSeconds: 60 * 60 * 24,
        }),
    ],
});

registerRoute(
    ({ request, url }) => request.mode === 'navigate'
        && (url.pathname === '/member' || url.pathname.startsWith('/member/')),
    async (options) => {
        try {
            return await memberPageStrategy.handle(options);
        } catch (error) {
            const cached = await caches.match(options.request);

            if (cached) {
                return cached;
            }

            const offline = await caches.match(OFFLINE_URL);

            return offline || Response.error();
        }
    }
);

registerRoute(
    ({ request }) => ['font', 'image'].includes(request.destination),
    new CacheFirst({
        cacheName: ASSET_CACHE,
        plugins: [
            new ExpirationPlugin({
                maxEntries: 80,
                maxAgeSeconds: 60 * 60 * 24 * 30,
            }),
        ],
    })
);
