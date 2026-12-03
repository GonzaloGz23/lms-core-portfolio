<?php

/**
 * Este controlador gestiona la página de ajustes de perfil. Tiene 3 acciones (una por ruta):
 * edit(Request $request): Response — Muestra la página /settings/profile renderizando la vista Inertia settings/profile.
 * update(ProfileUpdateRequest $request): RedirectResponse — Procesa el envío del formulario.
 * destroy(ProfileDeleteRequest $request): RedirectResponse — Elimina la cuenta del usuario.
 */

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status'          => $request->session()->get('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    //  ProfileUpdateRequest ya validó los datos (first_name, last_name, email) antes de entrar aquí.
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {

        $user = $request->user(); // obtenemos el usuario autenticado (el que está editando su perfil).
        $user->fill($request->safe()->only(['email'])); // asigna el email al usuario (solo email; los nombres van al perfil).

        if ($user->isDirty('email')) { // si el email cambió respecto a lo guardado, pone email_verified_at = null (un email nuevo debe re-verificarse).
            $user->email_verified_at = null;
        }

        $user->save(); // guarda el email
        $user->profile()->updateOrCreate([], $request->safe()->only(['first_name', 'last_name'])); // actualiza los nombres del perfil; si el perfil no existiera, lo crea.

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]); // muestra una notificación de éxito

        return to_route('profile.edit'); // redirige de vuelta a la página
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
