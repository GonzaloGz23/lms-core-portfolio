<?php

/**
 * Este archivo es el controlador que maneja la autenticación con Google.
 */

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User; // modelo del usuario
use Illuminate\Auth\Events\Registered; // evento de laravel que se dispara cuando se registra un usuario nuevo.
use Illuminate\Http\RedirectResponse; // El tipo de retorno de nuestros métodos. Le dice a PHP "Estos métodos siempre devuelven una redirección HTTP".
use Illuminate\Support\Facades\Auth; // La fachada de autenticación de Laravel.
use Illuminate\Support\Facades\Hash; // Para hashear contraseñas.
use Illuminate\Support\Str; // Utilidades de strings.
use Laravel\Socialite\Facades\Socialite; // la fachada de Socialite, la librería que habla con Google.
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;

class GoogleAuthController extends Controller
{
    // redirige al usuario a Google para autenticarse.
    // Socialite declara el retorno como Symfony|Illuminate; el padre (Symfony) acepta ambos.
    public function redirect(): SymfonyRedirectResponse // Redirect de Google. devuelve una redirección HTTP
    {
        return Socialite::driver('google')->redirect(); // redirige al usuario a la página de autenticación de Google.
    }

    // recibe la respuesta de Google y maneja el login/registro.
    public function callback(): RedirectResponse // callback de Google
    {
        $googleUser = Socialite::driver('google')->user(); // obtiene los datos (id, name, email, avatar) del usuario de Google.
        // $user = User::where('google_id', $googleUser->id)->first(); // busca al usuario en la BD por su ID de Google.
        $user = User::findByGoogle($googleUser->getId()); // buscar al usuario en la BD por su ID de Google.
        if (! $user) { // si NO existe el usuario, lo buscamos por su email.
            // $user = User::where('email', $googleUser->email)->first(); // busca al usuario en la BD por su email.
            $user = User::findByEmail($googleUser->getEmail());
            if ($user) { // si existe el usuario, actualizamos su google_id.
                $user->update([
                    'google_id' => $googleUser->getId(),
                ]);

                if ($user->profile) { // si el usuario tiene un perfil, actualizamos su avatar.
                    $user->profile->update([
                        'avatar' => $googleUser->getAvatar(),
                    ]);
                }
            } else { // si NO existe el usuario, lo creamos.

                $nameParts = $this->splitName($googleUser->getName());

                // role y email_verified_at no están en $fillable: se asignan sobre el modelo
                // antes del save() para que entren en el mismo INSERT y queden en memoria
                // para el evento Login que dispara Auth::login().
                $user = new User([
                    'email'     => $googleUser->getEmail(),
                    'google_id' => $googleUser->getId(),
                    'password'  => Hash::make(Str::random(24)),
                ]);
                $user->role              = UserRole::Student;
                $user->email_verified_at = now();
                $user->save();

                $user->profile()->create([
                    'first_name' => $nameParts['first'],
                    'last_name'  => $nameParts['last'],
                    'avatar'     => $googleUser->getAvatar(),
                ]);

                // event(new Registered($user)); // dispara el evento Registered para notificar al usuario que se ha registrado.
            }
        }

        Auth::login($user); // inicia la sesión del usuario

        // dashboardRoute() resuelve el panel del rol y cae en alumno si el rol viniera null
        // (dato viejo). Así el fallback vive en un solo lugar: el modelo.
        return redirect()->intended(route($user->dashboardRoute(), absolute: false));
    }

    /** @return array{first: string, last: string} */
    private function splitName(string $name): array
    {
        $parts = explode(' ', trim($name), 2);

        return [
            'first' => $parts[0], // explode siempre devuelve al menos un elemento
            'last'  => $parts[1] ?? '',
        ];
    }
}
