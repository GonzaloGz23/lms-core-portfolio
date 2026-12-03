<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

/**
 * Todas las autorizaciones de cursos (y de su contenido, luego) viven acá.
 * Laravel descubre la policy automáticamente por convención de nombres:
 * modelo App\Models\Course  ->  policy App\Policies\CoursePolicy
 */
class CoursePolicy
{
    /**
     * `before` se ejecuta ANTES que cualquier método y corta la evaluación.
     * Regresa true  -> el usuario pasa siempre (admin).
     * Regresa false -> el usuario falla siempre.
     * Regresa null  -> se sigue con el método específico.
     */
    public function before(User $user): ?bool
    {
        // null en vez de false para que diga "sigo con el resto de las abilities". Si fuera false, denegarías hasta al dueño
        return $user->isAdmin() ? true : null;
    }

    public function viewAny(User $user): bool // index
    {
        return $user->isTeacher();
    }

    public function create(User $user): bool // create/store
    {
        return $user->isTeacher();
    }

    public function view(User $user, Course $course): bool // show
    {
        return $user->id === $course->created_by;
    }

    public function update(User $user, Course $course): bool // edit/update
    {
        return $user->id === $course->created_by;
    }

    public function delete(User $user, Course $course): bool
    {
        return $user->id === $course->created_by;
    }

    public function manageContent(User $user, Course $course): bool
    {
        return $user->id === $course->created_by;
    }
}
