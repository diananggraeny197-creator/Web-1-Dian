const CACHE_NAME = 'e-grocery-static-v2';
const STATIC_ASSET_PATHS = [
  'css/style.css',
  'js/script.js',
  'js/notifications.js',
  'js/google-map-embed.js',
  'assets/sounds/notification.wav',
  'manifest.json',
  'images/icon-192.png',
  'images/icon-512.png'
];

function staticAssetUrls() {
  return STATIC_ASSET_PATHS.map(path => new URL(path, self.registration.scope).href);
}

self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then(cache => cache.addAll(staticAssetUrls()))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(cacheNames => Promise.all(
      cacheNames
        .filter(cacheName => cacheName.startsWith('e-grocery-') && cacheName !== CACHE_NAME)
        .map(cacheName => caches.delete(cacheName))
    )).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', event => {
  const request = event.request;
  if (request.method !== 'GET') {
    return;
  }

  const requestUrl = new URL(request.url);
  if (requestUrl.origin !== self.location.origin || !staticAssetUrls().includes(requestUrl.href)) {
    return;
  }

  event.respondWith(
    caches.match(request).then(cachedResponse => {
      if (cachedResponse) {
        return cachedResponse;
      }

      return fetch(request).then(response => {
        if (!response.ok || response.type !== 'basic') {
          return response;
        }
        const responseToCache = response.clone();
        return caches.open(CACHE_NAME).then(cache => {
          return cache.put(request, responseToCache).then(() => response);
        });
      })
    })
  );
});
