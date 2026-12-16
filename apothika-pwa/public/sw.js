const CACHE_NAME = 'apothika-shell-v5';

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

  // En desarrollo local no interceptamos fetch para no interferir con Vite HMR
  if (url.hostname === 'localhost' || url.hostname === '127.0.0.1') {
    return;
  }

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

// =========================================================================
// Web Push (VAPID): recepción y apertura de notificaciones en segundo plano
// =========================================================================
self.addEventListener('push', (event) => {
  let data = {
    title: 'APOTHIKA',
    body: 'Tenés una novedad en tu club de beneficios.',
    url: '/cliente',
    tag: 'apothika-general',
    icon: '/icons/icon-192.png',
  };

  if (event.data) {
    try {
      const parsed = event.data.json();
      data = { ...data, ...parsed };
    } catch {
      const text = event.data.text();
      if (text) {
        data.body = text;
      }
    }
  }

  const options = {
    body: data.body,
    icon: data.icon || '/icons/icon-192.png',
    badge: '/icons/icon-192-verde.png',
    tag: data.tag || 'apothika-general',
    renotify: true,
    vibrate: [120, 60, 120],
    data: {
      url: data.url || '/cliente',
    },
  };

  event.waitUntil(self.registration.showNotification(data.title, options));
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();

  const targetPath = event.notification?.data?.url || '/cliente';
  const targetUrl = new URL(targetPath, self.location.origin).href;

  event.waitUntil(
    self.clients
      .matchAll({ type: 'window', includeUncontrolled: true })
      .then((windowClients) => {
        for (const client of windowClients) {
          if (client.url.startsWith(self.location.origin) && 'focus' in client) {
            if ('navigate' in client && client.url !== targetUrl) {
              client.navigate(targetUrl).catch(() => {});
            }
            return client.focus();
          }
        }

        if (self.clients.openWindow) {
          return self.clients.openWindow(targetUrl);
        }

        return null;
      })
  );
});