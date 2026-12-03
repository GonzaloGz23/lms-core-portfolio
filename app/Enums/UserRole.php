<?php

/*
// Si pudieras inspeccionar el objeto UserRole::Student por dentro:
UserRole::Student {
    public string $name = "Student";
    public string $value = "student";
}
*/

namespace App\Enums; // "apellido del archivo"

enum UserRole: string
{
    // ¿cómo se va a guardar en la BD?
    // Caso = valor_definido
    case Student = 'student';
    case Teacher = 'teacher';
    case Admin   = 'admin';

    /* PE: $user->role = UserRole::Student */
    // métodos
    // ¿qué rol tiene el usuario?
    public function label(): string
    {
        return match ($this) {
            self::Student => 'Estudiante',
            self::Teacher => 'Profesor',
            self::Admin   => 'Administrador',
        };
    }

    // ¿a qué ruta se redirige el usario?
    public function dashboardRoute(): string
    {
        return match ($this) {
            self::Student => 'dashboard',
            self::Teacher => 'admin.dashboard',
            self::Admin   => 'admin.dashboard'
        };
    }
}
