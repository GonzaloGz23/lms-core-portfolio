<?php

/**
 * Este archivo contiene la acción que se ejecuta cuando un usuario se registra en la aplicación.
 */

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /** @param array<string, string> $input */
    public function create(array $input): User
    {
        // se validan los datos del formulario de registro.
        Validator::make($input, [ // $input es un array asociativo con los datos del formulario de registro.
            'first_name' => ['required', 'string', 'max:100'],
            'last_name'  => ['required', 'string', 'max:100'],
            'email'      => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password'   => ['required', 'string', 'min:8', 'confirmed'],
        ])->validate();

        // role no está en $fillable (así nadie puede escalar privilegios mandándolo en el
        // request), entonces se asigna sobre el modelo antes de guardar. Al hacerlo antes
        // del save() entra en el mismo INSERT y el modelo queda con el rol en memoria para
        // el evento Login que Fortify dispara justo después.
        $user = new User([
            'email'    => $input['email'],
            'password' => $input['password'],
        ]);
        $user->role = UserRole::Student;
        $user->save();

        $user->profile()->create([ // se crea un registro en la tabla profiles con los datos del formulario de registro y se asocia al usuario creado anteriormente (realción uno a uno definido en el modelo User).
            'first_name' => $input['first_name'],
            'last_name'  => $input['last_name'],
        ]);

        return $user; // se retorna el usuario creado para que Fortify pueda iniciar sesión automaticamente.
    }
}
