<?php

namespace App\Models; // firma del archivo

use App\Enums\UserRole; // importa el enum UserRole
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory; // permite crear usuarios falsos para el test
use Illuminate\Database\Eloquent\Relations\HasMany; // permite definir relaciones entre modelos
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes; // convierte el borrado en lógico (no borra la fila)
use Illuminate\Foundation\Auth\User as Authenticatable; // convierte User en un modelo que puede autenticarse
use Illuminate\Notifications\Notifiable; // permite enviar mails al usuario

/**
 * @property UserRole|null $role
 * @property Profile|null $profile
 * @property Collection<int, Course> $courseCreated
 * @property-read string $password
 */
class User extends Authenticatable // hereda todo el comportamiento de autenticación de laravel (manejo de contraseñas, tokens, sesiones).
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use Notifiable, SoftDeletes; // activamos los superpoderes (traits)

    protected $fillable = [ // ¿qué campos pueden ser asignados masivamente?
        'email',
        'password',
        'google_id',
    ];

    protected $hidden = [ // ¿qué campos no deben ser visibles en las respuestas (serializados a JSON)?
        'password',
        'remember_token',
    ];

    protected function casts(): array // "Cuando leas estos campos de la BD, transformalos automáticamente. Es un traductor"
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'role'              => UserRole::class, // tipo 'UserRole' ('student', 'teacher' o 'admin')
        ];
    }

    /* cuando el usuario se borra (lógicamente), también borramos su perfil */

    protected static function booted(): void
    {
        static::deleting(function (User $user) {
            // solo softdeleteamos el perfil si el usuario se softdeletea.
            // si se hace forceDelete, el cascade de la BD se encarga de borrar permanentemente el perfil.
            if (! $user->isForceDeleting()) {
                $user->profile()->delete();
            }
        });

        static::restoring(function (User $user) {
            // cuando restauramos el usuario, restauramos su perfil.
            $user->profile()->withTrashed()->restore();
        });
    }

    /** @return HasMany<Course, $this> */
    public function courseCreated(): HasMany
    {
        return $this->hasMany(Course::class, 'created_by');
    }

    /** @return HasOne<Profile, $this> */
    public function profile(): HasOne // principal -> uno a uno con Profile
    {
        return $this->hasOne(Profile::class);
    }

    public function isStudent(): bool
    {
        return $this->role === UserRole::Student;
    }

    public function isTeacher(): bool
    {
        return $this->role === UserRole::Teacher;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    // Ruta del panel que le corresponde a este usuario.
    // Si el rol viniera null (dato viejo, o modelo recién creado antes de releer la fila),
    // cae en el panel de alumno en lugar de romper.
    public function dashboardRoute(): string
    {
        return ($this->role ?? UserRole::Student)->dashboardRoute();
    }

    // busca un usuario por su google_id. Devuelve null si no lo encuentra.
    public static function findByGoogle(string $googleId): ?self
    {
        return static::where('google_id', $googleId)->first();
    }

    public static function findByEmail(string $email): ?self
    {
        return static::where('email', $email)->first();
    }
}
