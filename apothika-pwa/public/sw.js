const CACHE_NAME = 'apothika-shell-v4';

const STATIC_ASSETS = [
  '/',
  '/icons/icon-192.png',
  '/icons/icon-192-verde.png',
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(STATIC_ASSETS))
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(
        keys
          .filter((key) => key !== CACHE_NAME)
          .map((key) => caches.delete(key))
      )
    )
  );
  self.clients.claim();
});

self.addEventListener('fetch', (event) => {
  const { request } = event;
  const url = new URL(request.url);

  // Solo interceptamos peticiones GET del mismo origen y nunca cacheamos la API ni los recursos dinámicos de la PWA
  if (
    request.method !== 'GET' ||
    url.origin !== self.location.origin ||
    url.pathname.startsWith('/api/') ||
    url.pathname === '/manifest.webmanifest' ||
    url.pathname === '/manifest-farmacia.webmanifest' ||
    url.pathname.startsWith('/pwa-icon/')
  ) {
    return;
  }

  // Estrategia Network-First con respaldo en caché y fallback al App Shell (SPA)
  event.respondWith(
    fetch(request)
      .then((response) => {
        if (response && response.ok && response.type === 'basic') {
          const responseClone = response.clone();
          caches.open(CACHE_NAME).then((cache) => cache.put(request, responseClone));
        }
        return response;
      })
      .catch(async () => {
        const cachedResponse = await caches.match(request);
        if (cachedResponse) {
          return cachedResponse;
        }

        // Si el usuario recarga una ruta interna de Vue Router sin conexión, servimos el App Shell
        if (request.mode === 'navigate') {
          return caches.match('/');
        }

        return Response.error();
      })
  );
});