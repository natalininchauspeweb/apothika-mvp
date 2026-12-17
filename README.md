# APOTHIKA — Plataforma SaaS White-Label de Fidelización Ética para Farmacias

Plataforma web **B2B2C multi-tenant** y **Progressive Web App (PWA)** orientada a farmacias comunitarias independientes en Argentina. Opera con un **único backend API REST** y **dos experiencias diferenciadas por rol**, diseñada bajo principios de *Compliance by Design* (cumplimiento de normativa sanitaria **ANMAT** y protección de datos personales **Ley N.º 25.326**).

---

## Propuesta de Valor y Módulos

### Cliente (B2C) — Experiencia *White-Label*
Interfaz adaptada dinámicamente a la identidad visual de cada farmacia adherida (caso piloto: **Farmacia Dalton**), incluyendo manifiesto PWA e íconos generados al vuelo:
- **Pase digital y niveles:** código QR + DNI, saldo disponible, historial filtrable y paginado, y escala de niveles por puntos históricos (`Inicial 1x`, `Bienestar Plus 1,25x`, `Embajador 1,5x`) que nunca decrece al canjear.
- **Grupo Familiar (*acompañamiento phygital*):** vinculación de familiares a cargo (especialmente adultos mayores que utilizan **llavero físico con QR**) mediante doble verificación (**DNI + código QR**) y autorización expresa del titular, con vista de solo lectura y pase QR de respaldo.
- **Notificaciones Web Push (VAPID):** avisos en tiempo real con consentimiento *opt-in* explícito al sumar puntos OTC, aplicar beneficios o registrar compras del grupo familiar con llavero físico, protegiendo la privacidad en pantalla bloqueada.
- **Gamificación preventiva y beneficios:** trivias educativas estacionales (hemisferio sur con bloqueo en doble capa), catálogo de premios, billetera de cupones con QR y gestión de perfil con auditoría de rectificaciones.

### Farmacia (B2B) — Panel Operativo y Gerencial
Interfaz con identidad institucional **APOTHIKA** para la operación diaria y la toma de decisiones comerciales:
- **Panel Gerencial con analítica comercial:** filtro de período en vivo (`7 días`, `30 días`, `Todo`), volumen y ticket promedio OTC en ARS, tasa de conversión de cupones, **ranking de beneficios más canjeados**, **ranking de rubros OTC más vendidos** y métricas de **inclusión digital** (App PWA vs. Llavero físico QR y vínculos familiares).
- **Mostrador ágil:** escáner QR por cámara y búsqueda por DNI/email, **alta presencial sin celular** con generación e impresión de llavero físico QR, rectificación asistida de datos auditada, acreditación OTC por rubro con compuerta normativa ANMAT, **canje presencial directo en caja** y validación anti-doble uso de cupones (`CUP-XXXXXX`).
- **Administración:** CRUD de beneficios con carga de imágenes y personalizador de marca blanca en vivo (logo, colores y tasa de puntos).

---

## Arquitectura del Monorepo

```text
apothika-mvp/
├── apothika-api/      # Backend API REST (Laravel 12 · PHP 8.3 · Sanctum · MySQL · Web Push VAPID)
└── apothika-pwa/      # Frontend SPA/PWA (Vue 3 Composition API · Vite · Tailwind CSS v4 · SW nativo)
```

| Capa | Stack Principal | Despliegue |
| :--- | :--- | :--- |
| **Backend (`apothika-api`)** | Laravel 12, PHP 8.3, Sanctum, MySQL, `minishlink/web-push`, GD | Railway (Docker `php:8.3-apache`) |
| **Frontend (`apothika-pwa`)** | Vue 3 (`<script setup>`), Vue Router, Vite, Tailwind CSS v4, Lucide | Vercel (HTTPS + CDN) |

---

## Marco Normativo y Seguridad Aplicada

- **Normativa sanitaria (Leyes N.º 17.565, N.º 16.463 y disposiciones ANMAT):** exclusión estricta de medicamentos bajo receta. Los puntos solo se acreditan en rubros de venta libre (OTC), dermocosmética, perfumería, suplementos, cuidado personal e infantil, con confirmación obligatoria validada en servidor (`otc_confirmed`).
- **Protección de Datos Personales (Ley N.º 25.326):** minimización de datos (sin historias clínicas ni recetas), constancia de conformidad presencial en altas offline y rectificaciones asistidas con registro de auditoría, doble factor para vínculos familiares y revocación de suscripciones push en un clic.
- **Integridad y aislamiento:** separación lógica multi-tenant por `pharmacy_id`, middleware RBAC (`role:patient` / `role:pharmacy`), prevención de *Mass Assignment* excluyendo campos críticos de `$fillable`, aritmética entera exacta (`intdiv`) y transacciones ACID con bloqueo pesimista (`lockForUpdate()`) en saldos y canjes.

---

## Puesta en Marcha Rápida (Local)

Cada aplicación cuenta con su guía detallada en su carpeta correspondiente:
- **Backend:** ver [`apothika-api/README.md`](./apothika-api/README.md)
- **Frontend:** ver [`apothika-pwa/README.md`](./apothika-pwa/README.md)

---

**Equipo:** Natalin Eliana Inchauspe & Julieta Mendieta — Escuela Da Vinci (Comisión DWN4AV).