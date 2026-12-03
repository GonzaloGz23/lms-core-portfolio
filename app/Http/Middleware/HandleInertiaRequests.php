<?php

/**
 * Es el middleware que conecta Laravel (servidor) con Inertia (frontend): define qué datos se comparten globalmente con todas las
 * páginas React, sin tener que pasarlos una por una en cada controller.
 */

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app'; // La plantilla Blade raíz (resources/views/app.blade.php) que carga el JS de la app. Es la "cáscara" de cada página.

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    // Devuelve el hash de versión de los assets. Cuando cambia el build de Vite, este hash cambia, y eso le dice a Inertia que recargue la página completa (evita que use JS cacheado viejo).
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    //  Devuelve los props compartidos por defecto, disponibles en todas las páginas.
    public function share(Request $request): array
    {
        return [
            ...parent::share($request), //  incluye los props que Inertia pone por defecto (p.ej. errors, flash, ziggy…).
            'name' => config('app.name'), // el nombre de la app (de config/app.php), accesible en cualquier página.
            // el usuario autenticado. El cambio clave: con ?->load('profile') cargamos (eager load) su relación profile. Así el frontend siempre tiene auth.user.profile (con first_name, last_name, avatar) disponible en cualquier página, sin más queries. El ?-> hace que si no hay usuario logueado devuelva null sin error.
            'auth' => [
                'user' => $request->user()?->load('profile'),
            ],
            // si el sidebar está abierto, según una cookie (sidebar_state).
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            // mensaje flash para el toast (sonner). Se consume en el frontend con useFlashToast.
            'flash' => [
                'toast' => $request->session()->get('toast'),
            ],
        ];
    }
}
