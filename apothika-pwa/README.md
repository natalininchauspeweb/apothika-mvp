# APOTHIKA PWA (`apothika-pwa`)

Frontend **SPA / Progressive Web App** desarrollado con **Vue 3 (Composition API)**, **Vite** y **Tailwind CSS v4**. Consume la API REST de `apothika-api` ofreciendo una experiencia *White-Label* para clientes (B2C) y un panel operativo/gerencial para farmacias (B2B).

---

## Requisitos

- Node.js `>= 20` y npm.
- Instancia activa de `apothika-api` (local o producción).

---

## Instalación y Desarrollo Local

```bash
cd apothika-pwa
npm install
```

Verificá la URL base de la API en tu archivo `.env` local (por ejemplo `VITE_API_BASE_URL=[http://127.0.0.1:8000/api](http://127.0.0.1:8000/api)`) y levantá el servidor de desarrollo:

```bash
npm run dev
```

Compilación de verificación para producción:

```bash
npm run build
```

---

## Capacidades PWA y Frontend

- **Service Worker nativo (`public/sw.js`):**
  - Pre-caché del App Shell (`apothika-shell-v5`) con limpieza automática de versiones anteriores.
  - Estrategia *Network-First* con respaldo offline para navegación SPA, excluyendo `/api/*`, `/manifest.webmanifest` y `/pwa-icon/*` para no servir datos desactualizados.
  - En `localhost` omite la intercepción de `fetch` para no interferir con Vite HMR.
  - Listeners nativos `push` y `notificationclick` para recibir avisos reales incluso con la app cerrada.
- **Notificaciones Web Push (`src/services/push.js` + `PushNotificationCard.vue`):**
  - Obtiene `VAPID_PUBLIC_KEY` dinámicamente desde el backend (sin variables VAPID hardcodeadas en Vercel).
  - Flujo *opt-in* bajo acción explícita del usuario, guía automática para iOS (*Agregar a pantalla de inicio*) y baja de suscripción en un clic.
- **Escáner QR y Llaveros Físicos:** lectura por cámara integrada (`QrScannerModal.vue`) para pase de cliente, cupones y vinculación familiar, más vista imprimible de llavero QR (`PhysicalKeychainModal.vue`).
- **Theming dinámico (`useTheme.js`):** inyección de variables CSS en tiempo real según la farmacia activa en B2C, manteniendo paleta fija APOTHIKA en B2B.
- **Accesibilidad (WCAG 2.1):** jerarquía ordenada de encabezados, regiones `aria-live`, roles semánticos (`tablist`, `radiogroup`, `progressbar`) y confirmaciones seguras en acciones sensibles.

---

## Despliegue en Producción (Vercel)

El proyecto se despliega automáticamente en **Vercel** sobre HTTPS (requisito obligatorio para Service Worker, Push API y acceso a cámara del escáner QR).