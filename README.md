# LMS Core — plataforma de cursos con panel de administración y video

Plataforma para gestionar el ciclo de vida de cursos online: creación, edición,
publicación, organización del contenido en módulos y lecciones, autenticación con
Google y un pipeline de video con Mux (subida directa, webhooks firmados y
reproducción protegida).

> Repositorio de portafolio: es un recorte de un proyecto real, actualizado a
> diciembre de 2026 como caso de estudio. El foco de este recorte es el panel de
> administración y el video; la experiencia del alumno (licencias y progreso)
> está en desarrollo.

## Funcionalidades

- **Gestión de cursos**: alta, edición, publicación como borrador/publicado y
  borrado lógico, con generación automática de `slug` único (incluye los cursos
  borrados lógicamente) y validación del precio de oferta.
- **Builder de contenido**: módulos y lecciones con modales, ordenación ↑↓ y
  borrado lógico en cascada. Las altas y los movimientos se serializan con
  transacciones y `lockForUpdate()` para evitar condiciones de carrera en `order`.
- **Autorización por roles**: `student`, `teacher` y `admin`, con una política
  centralizada por curso (`CoursePolicy`): el admin pasa siempre y el profesor
  solo gestiona sus propios cursos.
- **Autenticación**: email/contraseña con Fortify (registro, login, recuperación,
  verificación de email y rate limit) y OAuth con Google, con vinculación de
  cuentas existentes por email.
- **Video con Mux**: subida directa del navegador a Mux con progreso real,
  webhooks firmados con HMAC SHA-256 y protección anti-replay, sondeo del estado
  de procesamiento, reemplazo de videos y reproducción HLS con token JWT RS256 y
  marca de agua con el email del usuario.
- **Catálogo de demostración**: 3 cursos, 8 módulos, 33 lecciones (20 con video)
  y 9 assets de Mux sembrados para probar el flujo completo.

## Demo

Grabaciones del flujo principal (WebP animado).

**1. Crear un curso**

![Crear un curso](docs/demo/01-crear-curso.webp)

**2. Editar un curso**

![Editar un curso](docs/demo/02-editar-curso.webp)

**3. Crear y editar un módulo**

![Crear y editar un módulo](docs/demo/03-crear-y-editar-modulo.webp)

**4. Añadir lecciones**

![Añadir lecciones](docs/demo/04-crear-lecciones.webp)

**5. Editar y reordenar módulos y lecciones**

![Editar y reordenar módulos y lecciones](docs/demo/05-editar-y-reordenar.webp)

**6. Eliminar lecciones, módulos y cursos**

![Eliminar lecciones, módulos y cursos](docs/demo/06-eliminar-contenido.webp)

Las grabaciones cubren el CRUD de cursos y el builder. El flujo de video se
describe en la sección [Video con Mux](#video-con-mux).

## Stack

- **Backend:** PHP 8.5, Laravel 13, Fortify, Socialite, `firebase/php-jwt`
- **Frontend:** React 19, Inertia 3, TypeScript 5.7, Tailwind CSS 4, shadcn/ui (Radix UI)
- **Base de datos:** PostgreSQL 18 en DDEV · SQLite por defecto · SQLite en memoria en los tests
- **Video:** Mux (Direct Uploads, webhooks, HLS firmado)
- **Build:** Vite 8, Wayfinder (rutas tipadas de Laravel → TypeScript)
- **Calidad:** PHPUnit 12, Pint, PHPStan/Larastan nivel 7, ESLint, Prettier, `tsc`
- **CI:** GitHub Actions (PHP 8.5, Node 22)
- **Entorno local:** DDEV (PHP 8.5, PostgreSQL 18, Node 24)

## Arquitectura y decisiones

El modelo de dominio, el flujo de autorización, el pipeline de video y las
decisiones de diseño con sus trade-offs están documentados en
[`docs/arquitectura.md`](docs/arquitectura.md).

Resumen rápido:

- Autorización centralizada en `App\Policies\CoursePolicy` (dueño del curso + rol).
- Cascada de borrado lógico implementada con eventos de modelo (`deleting`/`restoring`).
- Rutas tipadas de Laravel → TypeScript gracias a Wayfinder.
- Video desacoplado del servidor: el archivo va del navegador a Mux; Laravel solo
  autoriza, firma tokens y procesa webhooks.
- Más de 130 pruebas de feature sobre los caminos críticos (CRUD, autorización,
  ordenación, OAuth, webhooks y tokens).

## Video con Mux

El flujo completo está implementado:

1. El navegador pide `POST /admin/lessons/{lesson}/upload-url`.
2. Laravel autoriza, crea un **Direct Upload** en Mux con
   `playback_policies: signed` y `passthrough = lesson.id`, y devuelve `upload_url`.
3. El navegador sube el archivo **directo a Mux** con `XMLHttpRequest` para
   mostrar progreso real. El archivo nunca pasa por el servidor.
4. El usuario confirma antes de enviar (evita subidas accidentales).
5. Mux procesa y llama al webhook `POST /webhooks/mux`, registrado fuera del grupo
   `web` (sin CSRF). La firma HMAC SHA-256 se valida con ventana de replay de 5
   minutos y soporte para múltiples `v1` durante la rotación de secretos.
6. Eventos: `video.asset.created` → `processing`; `video.asset.ready` guarda
   `external_video_id`, `playback_id`, duración y `ready`; los errores pasan a
   `failed`.
7. El modal sondea cada 3 segundos (máximo 60) para reflejar el estado en vivo y
   entiende el reemplazo de un video.
8. La vista previa firma un **JWT RS256** (`sub` = playback ID, `aud = v`,
   `exp` = 1 hora, `kid` en la cabecera), reproduce por HLS con `MuxPlayer` y
   superpone el email del usuario como marca de agua.

Para usar el video en local hacen falta las credenciales de Mux en `.env`
(`MUX_TOKEN_ID`, `MUX_TOKEN_SECRET`, `MUX_SIGNING_KEY_ID`,
`MUX_SIGNING_KEY_PRIVATE` y `MUX_WEBHOOK_SECRET`). Sin ellas, la aplicación
funciona, pero la subida y la reproducción no están disponibles.

## Puesta en marcha

### Requisitos

- [DDEV](https://ddev.com/) (recomendado) o, en su lugar, PHP 8.5+, Composer y
  Node.js. No hace falta un servidor de base de datos: por defecto usa SQLite.

### Con DDEV

```bash
ddev start
ddev composer install
ddev npm install
cp .env.example .env
ddev artisan key:generate
ddev artisan migrate --seed
ddev npm run build
```

La aplicación queda disponible en `https://lms-core-portfolio.ddev.site`.

### Sin DDEV

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

### Usuarios de demo

Los seeders crean usuarios listos para probar. Contraseña: **`password`** en todos.
Son credenciales solo para el entorno local: no las uses en producción.

| Email                 | Rol     | Qué puede hacer                                                                 |
| --------------------- | ------- | ------------------------------------------------------------------------------- |
| `teacher@example.com` | teacher | Gestionar sus cursos y el builder de contenido (ya trae un curso demo cargado). |
| `admin@example.com`   | admin   | Ver y gestionar todos los cursos.                                               |

El seeder crea además 10 usuarios `student` (acceso solo a su panel).

## Cómo usarlo

1. Iniciá sesión con un usuario demo.
2. `teacher` o `admin` entran al panel en `/admin/dashboard`. Desde **Cursos** pueden:
   - **crear** un curso (el `slug` se genera solo si lo dejás vacío),
   - abrir el **builder de contenido** (`/admin/courses/{id}/content`),
   - **añadir módulos y lecciones**, reordenarlos con las flechas ↑↓ y borrarlos
     (borrado lógico en cascada),
   - subir un video a una lección y abrir la **vista previa** con token firmado.
3. Un `student` solo accede a su panel; las rutas de administración le quedan bloqueadas.

Flujo pensado para la demo: **crear curso → añadir módulos → añadir lecciones →
reordenar → subir video → vista previa.**

## Tests y calidad

```bash
# Backend
ddev artisan test          # o: php artisan test
ddev composer lint:check   # Pint
ddev composer types:check  # Larastan / PHPStan

# Frontend
npm run lint:check
npm run format:check
npm run types:check
```

Estado de la última corrida: **134 tests passed**, 4 skipped (los de 2FA, feature
deshabilitada), **385 assertions**; PHPStan nivel 7 en 0 errores y sin baseline.

Los tests corren aislados sobre SQLite en memoria (`phpunit.xml`), así que no
tocan la base de datos de desarrollo.

> Nota: los tipos de rutas de Wayfinder se generan al compilar (`npm run build`)
> o con `php artisan wayfinder:generate --with-form`. Hay que generarlos antes de
> `npm run types:check` en un clon recién bajado.

## Estructura del proyecto

```
app/
├── Enums/             # UserRole, CourseLevel, VideoStatus
├── Http/
│   ├── Controllers/   # Admin (Course/Module/Lesson/Video), Auth (Google), Webhook (Mux)
│   ├── Middleware/    # RoleMiddleware, HandleInertiaRequests, …
│   └── Requests/      # Validación y autorización
├── Models/            # Course, Module, Lesson, User, Profile
├── Policies/          # CoursePolicy
└── Support/Mux/       # Firma de tokens de playback
database/
├── factories/         # Datos de prueba
├── migrations/        # Esquema
└── seeders/           # Datos iniciales y catálogo demo
docs/
├── arquitectura.md
└── demo/              # Grabaciones WebP
resources/js/
├── components/        # UI compartida, player y uploader
└── pages/admin/       # CRUD, builder y vista previa (React)
tests/Feature/Admin/   # Tests de dominio
tests/Feature/Webhook/ # Webhooks de Mux
```

## Alcance actual y próximos pasos

Implementado: autenticación, roles y autorización, CRUD de cursos, builder de
contenido, perfil/seguridad, video con Mux y catálogo demo.

En desarrollo: experiencia del alumno (inscripción con licencia por tiempo,
progreso por lección y extensión de licencias). Fuera de alcance por ahora:
pagos, certificados, exámenes, 2FA y dashboards con métricas reales.

## Licencia

Todos los derechos reservados. Publicado como muestra de portafolio; no se concede
permiso de reutilización, redistribución ni uso comercial. Ver [`LICENSE`](LICENSE).
