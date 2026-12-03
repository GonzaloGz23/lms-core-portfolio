<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticated
{
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        $guards = empty($guards) ? [null] : $guards;

        foreach ($guards as $guard) {
            $user = Auth::guard($guard)->user();

            // Cada rol tiene su panel: alumno -> dashboard, admin/profesor -> admin.dashboard.
            // Si no es nuestro modelo User, dejamos pasar: el guard no nos dice qué panel abrir.
            if ($user instanceof User) {
                return redirect()->intended(route($user->dashboardRoute()));
            }
        }

        return $next($request); // si no hay sesión, sigue al formulario
    }
}
