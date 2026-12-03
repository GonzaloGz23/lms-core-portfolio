<?php

use App\Enums\UserRole;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\LessonController;
use App\Http\Controllers\Admin\LessonPreviewController;
use App\Http\Controllers\Admin\ModuleController;
use App\Http\Controllers\Admin\VideoController;
use App\Http\Controllers\Auth\GoogleAuthController;
use Illuminate\Support\Facades\Route;

/* PÚBLICAS */
Route::inertia('/', 'welcome')->name('home');

/* GOOGLE AUTH */
Route::get('auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google'); // redirige al usuario a Google para autenticarse.
Route::get('auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback'); // recibe la respuesta de Google y maneja el login

/* USUARIOS AUTENTICADOS */
Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';

/* PANEL DE ADMINISTRACIÓN (ADMIN/TEACHER) */
Route::prefix('admin')
    ->middleware(['auth', 'role:'.UserRole::Admin->value.','.UserRole::Teacher->value])
    ->group(function () {

        // Dashboard
        Route::inertia('dashboard', 'admin/dashboard')->name('admin.dashboard');

        // Cursos
        Route::get('courses', [CourseController::class, 'index'])->name('admin.courses.index');
        Route::get('courses/create', [CourseController::class, 'create'])->name('admin.courses.create');
        Route::post('courses', [CourseController::class, 'store'])->name('admin.courses.store');
        Route::get('courses/{course}', [CourseController::class, 'show'])->name('admin.courses.show');
        Route::get('courses/{course}/edit', [CourseController::class, 'edit'])->name('admin.courses.edit');
        Route::put('courses/{course}', [CourseController::class, 'update'])->name('admin.courses.update');
        Route::delete('courses/{course}', [CourseController::class, 'destroy'])->name('admin.courses.destroy');
        // Builder de contenido (módulos + lecciones)
        Route::get('courses/{course}/content', [CourseController::class, 'content'])->name('admin.courses.content');

        // Módulos
        Route::post('courses/{course}/modules', [ModuleController::class, 'store'])->name('admin.modules.store');
        Route::put('modules/{module}', [ModuleController::class, 'update'])->name('admin.modules.update');
        Route::delete('modules/{module}', [ModuleController::class, 'destroy'])->name('admin.modules.destroy');
        Route::post('modules/{module}/move', [ModuleController::class, 'move'])->name('admin.modules.move'); // mover arriba/abajo

        // Lecciones
        Route::post('modules/{module}/lessons', [LessonController::class, 'store'])->name('admin.modules.lessons.store');
        Route::put('lessons/{lesson}', [LessonController::class, 'update'])->name('admin.lessons.update');
        Route::delete('lessons/{lesson}', [LessonController::class, 'destroy'])->name('admin.lessons.destroy');
        Route::post('lessons/{lesson}/move', [LessonController::class, 'move'])->name('admin.lessons.move'); // mover arriba/abajo

        // Video
        Route::post('lessons/{lesson}/upload-url', [VideoController::class, 'uploadUrl'])->name('admin.lessons.upload-url');
        // Vista previa: reduce el video de una lección (página propia).
        // scopeBinding() la lección se busca DEntro del curso
        Route::get('courses/{course}/lessons/{lesson}/preview', [LessonPreviewController::class, 'show'])->scopeBindings()->name('admin.lessons.preview');
    });
