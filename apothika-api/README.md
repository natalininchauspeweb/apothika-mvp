# APOTHIKA API (`apothika-api`)

Backend API RESTful multi-tenant desarrollado en **Laravel 12 (PHP 8.3)** para la plataforma **APOTHIKA**. Gestiona autenticación *stateless* con Sanctum, motor transaccional de puntos y niveles, analítica comercial OTC, inclusión presencial con llaveros QR, grupo familiar, manifiesto PWA *White-Label* dinámico y notificaciones **Web Push (VAPID)**.

---

## Requisitos

- PHP `>= 8.2` (recomendado `8.3`) con extensiones `pdo_mysql`, `gd`, `mbstring`, `bcmath`, `openssl`, `curl`, `zip`.
- Composer 2.
- MySQL 8 / MariaDB.

---

## Instalación y Configuración Local

```bash
cd apothika-api
composer install
cp .env.example .env
php artisan key:generate
php artisan storage:link
```

### 1. Variables de entorno (`.env`)

Configurá la conexión a base de datos, la URL del frontend y las claves **VAPID** para Web Push:

```env
APP_URL=http://127.0.0.1:8000
FRONTEND_URL=http://localhost:5173

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=apothika
DB_USERNAME=root
DB_PASSWORD=

VAPID_SUBJECT=mailto:soporte@apothika.app
VAPID_PUBLIC_KEY=tu_clave_publica_vapid
VAPID_PRIVATE_KEY=tu_clave_privada_vapid
```

Para generar un par de claves VAPID nuevas:

```bash
php -r "require 'vendor/autoload.php'; print_r(Minishlink\WebPush\VAPID::createVapidKeys());"
```

> **Nota para Windows / XAMPP:** si OpenSSL no encuentra su configuración al generar claves o enviar notificaciones locales, definí la variable de entorno `OPENSSL_CONF="C:/xampp/apache/conf/openssl.cnf"`.

### 2. Migraciones y Seeders de demostración

```bash
php artisan migrate
php artisan db:seed
php artisan db:seed --class=TriviaSeeder
php artisan db:seed --class=DemoKeychainSeeder
php artisan db:seed --class=DemoPresentationSeeder
```

- `DemoKeychainSeeder`: crea la cuenta offline con llavero físico QR de **Beatriz Sosa** (`DNI: 12456789` · `QR: APO-DAL-12456789`).
- `DemoPresentationSeeder`: vincula a Beatriz al grupo familiar de Camila y carga actividad comercial OTC distribuida en distintos períodos (`7d`, `30d`, `all`) de forma idempotente.

### 3. Levantar el servidor

```bash
php artisan serve
```

---

## Estructura Técnica Destacada

- `app/Services/PointsService.php`: motor centralizado de puntos, aritmética entera exacta, niveles históricos, lista blanca de rubros OTC y transacciones ACID con `lockForUpdate()`.
- `app/Services/WebPushService.php`: despacho VAPID *post-commit* tolerante a fallos (timeout corto, limpieza automática de suscripciones `410 Gone` y notificación a cuidadores familiares).
- `app/Http/Controllers/PwaManifestController.php`: genera dinámicamente `/api/manifest.webmanifest` e íconos PNG (`192x192` y `512x512`) por farmacia usando GD.
- `app/Http/Controllers/Api/`: controladores segregados por dominio (`AuthController`, `PatientPointsController`, `FamilyLinkController`, `PushSubscriptionController`, `PharmacyPointsController`, `CouponController`, `RewardController`, `TriviaController`, `ProfileController`, `PharmacyController`).

---

## Principales Grupos de Endpoints (`/api`)

| Grupo | Acceso | Funcionalidad |
| :--- | :--- | :--- |
| `/manifest.webmanifest`, `/pwa-icon/{size}`, `/pharmacies/{slug}/branding` | Público | Identidad *White-Label* e instalabilidad PWA dinámica |
| `/auth/register`, `/auth/login`, `/auth/me`, `/auth/logout` | Público / Sanctum | Autenticación con Bearer Tokens |
| `/patient/points`, `/patient/profile`, `/patient/family/*` | `role:patient` | Saldo, niveles, perfil auditado y grupo familiar |
| `/patient/push/config`, `/patient/push/subscribe`, `/patient/push/test` | `role:patient` | Suscripción, baja y prueba de Web Push VAPID |
| `/patient/trivias/*`, `/patient/rewards/*`, `/patient/coupons` | `role:patient` | Trivias estacionales, canjes y cupones |
| `/pharmacy/dashboard` | `role:pharmacy` | Analítica comercial (`?period=7d\|30d\|all`), rankings e inclusión digital |
| `/pharmacy/patients/*`, `/pharmacy/points/award`, `/pharmacy/coupons/validate` | `role:pharmacy` | Mostrador: lookup, alta sin celular, rectificación asistida, OTC y canjes en caja |
| `/pharmacy/rewards/*`, `/pharmacy/branding` | `role:pharmacy` | Gestión de catálogo y marca blanca |

---

## Despliegue en Producción (Railway)

El repositorio incluye un `Dockerfile` basado en `php:8.3-apache` que compila dependencias de producción, configura el puerto dinámico `$PORT`, ejecuta `php artisan migrate --force` y corre los seeders idempotentes automáticamente al iniciar el contenedor.