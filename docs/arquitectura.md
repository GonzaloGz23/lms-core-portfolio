# Arquitectura

Documento de referencia técnica: cómo está estructurado el proyecto, por qué se
tomaron ciertas decisiones y qué trade-offs se asumieron.

## Visión general

Plataforma de cursos online con dos mitades bien separadas:

- **Panel de administración:** profesores y administradores gestionan cursos,
  módulos, lecciones y el video de cada lección.
- **Pipeline de video:** el archivo se sube directo del navegador a Mux; Laravel
  autoriza, firma tokens de reproducción y procesa webhooks.

La experiencia del alumno (inscripción, licencias y progreso) está en desarrollo.
El recorte público se concentra en el panel y en el video, que son las partes
terminadas y verificables.

## Stack

| Capa           | Tecnología                                                              |
| -------------- | ----------------------------------------------------------------------- |
| Backend        | PHP 8.5, Laravel 13, Fortify (auth), Socialite (Google OAuth)            |
| Frontend       | React 19, Inertia 3, TypeScript 5.7, Tailwind CSS 4, shadcn/ui           |
| Base de datos  | PostgreSQL 18 (DDEV) · SQLite por defecto · SQLite en memoria (tests)    |
| Video          | Mux (Direct Uploads, webhooks, HLS firmado) + `firebase/php-jwt` (RS256) |
| Build          | Vite 8, Wayfinder (rutas tipadas de Laravel → TypeScript)                |
| Calidad        | PHPUnit 12, Pint, Larastan/PHPStan nivel 7, ESLint, Prettier, `tsc`      |
| CI             | GitHub Actions (PHP 8.5, Node 22)                                        |
| Entorno        | DDEV (PHP 8.5, PostgreSQL 18, Node 24)                                  |

## Modelo de dominio

```
User ──1:1── Profile
 │
 └──1:N── Course ──1:N── Module ──1:N── Lesson ──1:N── (video en Mux)
```

- **User**: autenticación (`email`, `password`, `google_id`) y rol
  (`student` | `teacher` | `admin`, enum PHP backed). Soft delete.
- **Profile**: datos personales (`first_name`, `last_name`, `avatar`, …) separados
  de las credenciales. Se crea junto con el User. Soft delete.
- **Course**: título, `slug` único, descripción, syllabus, nivel (enum), precios,
  duración, `is_published` y `created_by` (dueño). Soft delete.
- **Module**: pertenece a un curso, con `order` para la secuencia. Soft delete.
- **Lesson**: pertenece a un módulo, con `order`, `is_free_preview` y los campos
  del video (`external_video_id`, `playback_id`, `video_duration_sec`,
  `video_status`). Soft delete.

`Course::lessons()` es una relación `HasManyThrough` (curso → módulos → lecciones)
que también permite resolver una lección dentro de un curso con `scopeBindings()`.

## Autorización

La lógica está centralizada en `App\Policies\CoursePolicy`:

- `before()` concede acceso total a los **admin** y devuelve `null` para el resto,
  de modo que la policy siga evaluando al dueño cuando no es admin.
- Un **teacher** solo puede ver y gestionar los cursos cuyo `created_by` es suyo.
- `manageContent` cubre módulos, lecciones, subida de video y vista previa a
  través del curso padre.

Además:

- `RoleMiddleware` protege todo `/admin`: solo admin y profesor; el alumno es
  redirigido a su panel.
- Los `FormRequest` (`StoreCourseRequest`, `UpdateCourseRequest`, etc.) vuelven a
  autorizar antes de validar.
- Después del login, cada rol se redirige a su panel con `User::dashboardRoute()`,
  la misma fuente que usa el middleware `RedirectIfAuthenticated`.

## Contenido y concurrencia

Al crear un módulo o una lección se calcula `max(order) + 1`. Eso solo no alcanza:
dos altas simultáneas podrían leer el mismo máximo e insertar el mismo `order`
(clásico TOCTOU).

La solución implementada es **serializar con un lock de la fila padre**:

```php
DB::transaction(function () use ($course, $validated) {
    Course::whereKey($course->id)->lockForUpdate()->first();
    $order = ($course->modules()->max('order') ?? 0) + 1;
    $course->modules()->create([...$validated, 'order' => $order]);
});
```

`move()` usa el mismo esquema y relee la fila después de tomar el lock. Se
descartó un índice único `(course_id, order)` porque el swap de `move()` deja un
duplicado temporal, las filas soft-deleted siguen ocupando su lugar y la
migración fallaría si ya existieran duplicados.

## Borrado lógico en cascada

Las claves foráneas usan `onDelete('cascade')`, pero eso solo aplica al borrado
**físico**. Como el dominio usa soft deletes, la cascada se implementa en los
eventos `deleting`/`restoring` de `Course` y `Module`:

- borrar un curso elimina lógicamente sus módulos, y estos a su vez sus lecciones;
- restaurar un curso recupera el contenido en el mismo orden.

El motivo es la coherencia: un curso eliminado no debe dejar lecciones huérfanas
"vivas", ni un curso restaurado debe recuperar solo una parte de su contenido.

## Slugs únicos

El slug se deriva del título y, si ya existe, se le añade un sufijo numérico
(`mi-curso-2`, `mi-curso-3`…). Se genera en el backend para garantizar la
unicidad y **considera los cursos borrados lógicamente** (`withTrashed()`), porque
el índice único de la base también los cuenta. Se conserva si el título no cambia
y se regenera si cambia, salvo que el usuario envíe uno propio.

## Autenticación

- **Registro local** con nombre, apellido, email y contraseña. Crea el `User` y su
  `Profile` en la misma operación; el rol por defecto es `student`.
- **Login / logout** con rate limit de 5 intentos por minuto.
- **Recuperación de contraseña** y **verificación de email** (Fortify).
- **Google OAuth**: busca por `google_id`; si no existe, busca por email y vincula
  la cuenta; si tampoco existe, crea usuario + perfil, marca el email como
  verificado y asigna rol `student`.
- **Borrado de cuenta**: logout, soft delete del usuario y de su perfil.
- **Perfil y seguridad**: edición de datos, cambio de contraseña y tema claro /
  oscuro / del sistema.

## Video con Mux

El objetivo es que el archivo nunca pase por el servidor de aplicación. Laravel
solo coordina y autoriza.

### Subida

1. El navegador pide `POST /admin/lessons/{lesson}/upload-url`.
2. Laravel autoriza con `manageContent`, crea un **Direct Upload** en Mux con
   `playback_policies: signed` y `passthrough = lesson.id`, y devuelve `upload_url`.
3. El navegador sube el archivo **directo a Mux** con `XMLHttpRequest` para
   mostrar progreso real.
4. El usuario confirma antes de enviar (evita subidas accidentales).

### Webhook

Mux llama a `POST /webhooks/mux`, registrado fuera del grupo `web` (sin CSRF):

- La firma HMAC SHA-256 se valida sobre el **body crudo**.
- Hay una ventana anti-replay de 5 minutos.
- Se aceptan múltiples firmas `v1` para permitir la rotación de secretos.
- `video.asset.created` → `processing`.
- `video.asset.ready` guarda `external_video_id`, `playback_id`, duración y `ready`.
- `video.asset.errored` / `video.upload.errored` → `failed`.

La respuesta siempre es 200 para eventos que no se pueden mapear, así Mux no
reintenta indefinidamente.

### Estado en la UI

El modal de la lección sondea cada 3 segundos (máximo 60) para reflejar el estado
en vivo. El sondeo entiende el **reemplazo**: si cambia el `external_video_id`,
vuelve a esperar a que el nuevo asset esté listo.

### Reproducción protegida

La página `/admin/courses/{course}/lessons/{lesson}/preview`:

1. Firma un **JWT RS256** en el render: `sub` = playback ID, `aud = v`,
   `exp` = 1 hora y `kid` en la cabecera.
2. Reproduce con `MuxPlayer` por HLS.
3. Superpone el **email del usuario** como marca de agua (disuasión, no
   protección criptográfica del contenido).

`->scopeBindings()` exige que la lección pertenezca al curso; si no, 404.

### Por qué un token de una hora

Mux exige que el `exp` del token supere la duración del video; al vencer, la
reproducción se corta aunque ya haya empezado. Un token atado a la duración del
video se congela al pausar. La vista previa usa una hora, suficiente para revisar
una lección, y se renueva al recargar la página. La experiencia del alumno usará
un pase de sesión configurable, emitido solo con licencia activa.

## Rutas tipadas de extremo a extremo

Wayfinder genera funciones TypeScript a partir de las rutas nombradas de Laravel.
El frontend llama `courseRoutes.show(id)` en lugar de escribir URLs a mano: si una
ruta cambia, el error aparece en tiempo de compilación, no en producción.

## Calidad y CI

- **PHPUnit 12**: 134 tests passed, 4 skipped (2FA), 385 assertions.
- **PHPStan/Larastan nivel 7**: 0 errores y sin baseline. Cualquier error nuevo
  hace fallar el check.
- **Pint**, **ESLint**, **Prettier** y **`tsc`** en verde.
- **GitHub Actions** corre `composer ci:check` en cada push a `main` y en cada
  pull request: lint, análisis estático, formato, tipos y tests.

Los tests usan SQLite en memoria (`phpunit.xml`), así que no tocan la base de
desarrollo.

## Decisiones y trade-offs

### 1. Autorización en una Policy, no repartida por los controladores

Concentrar las reglas en `CoursePolicy` evita duplicar la lógica de "¿este usuario
es el dueño?" en cada acción. Añadir un rol nuevo se resuelve en un único lugar.

### 2. Cascada en eventos, no solo en la base

Las FK con `onDelete('cascade')` no cubren el borrado lógico. Los eventos de
modelo mantienen la coherencia entre curso, módulos y lecciones.

### 3. El video no pasa por Laravel

Subir un archivo grande a través de PHP consume memoria, tiempo de request y
ancho de banda del servidor. La subida directa a Mux elimina ese cuello de
botella; Laravel solo emite credenciales de corta duración y procesa eventos.

### 4. Webhook firmado, no endpoint abierto

El webhook es público por necesidad, pero se valida con HMAC y ventana de replay.
Sin esa validación, cualquiera podría marcar lecciones como listas o cambiar el
`playback_id`.

### 5. Token de playback firmado

`playback_id` es público, pero con `playback_policies: signed` no alcanza para
reproducir: hace falta un JWT firmado con la llave privada. La marca de agua con
el email agrega disuasión, no seguridad absoluta.

## Alcance actual y próximos pasos

**Implementado:** autenticación, roles y autorización, CRUD de cursos, builder de
contenido, perfil/seguridad, video con Mux, catálogo demo y CI.

**En desarrollo:** experiencia del alumno con licencias por tiempo (activa,
vencida y permanente), progreso por lección, extensiones y finalización
anticipada.

**Fuera de alcance por ahora:** pagos, certificados, exámenes, 2FA, dashboards con
métricas reales y gestión de usuarios desde el panel.
