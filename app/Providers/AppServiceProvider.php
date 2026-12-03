<?php

/**
 * Este archivo es el servide provider principal de la app. Se registra automaticamente al arrancar Laravel.
 * Se hacen dos cosas:
 * 1. boot(): Escucha el envento de Login. Cuando el usuario inica sesión, obtiene el rol y guarda en la sesión la URL de "intended" (a donde redirigir tras el login) usando dashboardRoute() de ese rol.
 * 2. configureDefaults(): configura los comportamientos por defecto globales. Bloquea los comandos destructivos de BD en producción (como migrate:fresh) y establece las reglas de contraseña por defecto.
 * 3. register(): se puede usar para registrar servicios adicionales o dependencias de servicios de Laravel. Actualmente vacío.
 */

namespace App\Providers;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(Login::class, function (Login $event): void { // escuchamos el evento de Login. Cuando un usuario inicia sesión, obtenemos su rol y guardamos en la sesión la URL de "intended" (a donde redirigir tras el login) usando dashboardRoute() de ese rol.
            $user = $event->user;

            // $event->user es Authenticatable (el contrato), no necesariamente nuestro User:
            // el instanceof lo estrecha al modelo real, que resuelve el panel en dashboardRoute().
            // Si el rol viniera null, dashboardRoute() cae en el panel de alumno.
            if ($user instanceof User) {
                session()->put('url.intended', route($user->dashboardRoute()));
            }
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(
            fn (): ?Password => app()->isProduction()
                ? Password::min(12)
                    ->mixedCase()
                    ->letters()
                    ->numbers()
                    ->symbols()
                    ->uncompromised()
                : null,
        );
    }
}
