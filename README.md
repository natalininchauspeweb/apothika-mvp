# APOTHIKA (MVP) — Plataforma SaaS White-Label de Fidelización Ética y Gamificada

Progressive Web App (PWA) de fidelización y bienestar preventivo para farmacias independientes en Argentina. Opera con un **único backend API REST** y **dos interfaces diferenciadas por rol**, respetando el marco normativo sanitario vigente (exclusión estricta de medicamentos bajo receta; acumulación exclusivamente sobre productos de venta libre OTC, dermocosmética, perfumería y educación preventiva).

* **Paciente (B2C):** Interfaz *white-label* adaptada a la identidad visual de cada farmacia (caso piloto: **Farmacia Dalton**), con pase digital QR + DNI, saldo e historial filtrable, niveles de fidelización, trivias educativas gamificadas, catálogo de beneficios y billetera de cupones.
* **Farmacia (B2B):** Panel operativo con la identidad fija de **APOTHIKA**, dashboard de métricas en tiempo real, escáner QR / buscador por DNI para acreditación OTC, validador de cupones en caja, CRUD de beneficios con subida de imágenes y personalizador de marca blanca en vivo.

---

## Arquitectura del Repositorio (Monorepo)

```text
apothika-mvp/
├── apothika-api/      # Backend API REST (Laravel 11 + Sanctum + MariaDB)
└── apothika-pwa/      # Frontend SPA/PWA (Vue 3 Composition API + Vite + Tailwind CSS v4)

> **Equipo:** Natalin Eliana Inchauspe & Julieta Mendieta — Escuela Da Vinci (DWN4AV).