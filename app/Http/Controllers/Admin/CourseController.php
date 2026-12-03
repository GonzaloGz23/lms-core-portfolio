<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CourseLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCourseRequest; // request para guardar un curso
use App\Http\Requests\UpdateCourseRequest;
use App\Models\Course;
use Illuminate\Http\RedirectResponse; // maneja las redireciiones
use Illuminate\Http\Request; // permite manejar y obtener toda la información enviada en una petición HTTP. Todo lo que el usario envía cuando visita tu paǵina: que usario es, que formulario llenó, que botón presionó, etc.
use Illuminate\Support\Str; // Es lo que conecta tu BE con tu FE. Es como un traductor.
use Inertia\Inertia; // Es una vista o pantalla interactiva procesada por Inertia.
use Inertia\Response; // clase para manipular cadenas de texto

class CourseController extends Controller
{
    /**
     * Lista de cursos
     * Admin ve todo
     * Teacher solo ve lo que creó
     */
    // "index" muestra la lista de "algo".
    public function index(Request $request): Response // recibe la petición del usario
    {
        $this->authorize('viewAny', Course::class);

        $query = Course::with('creator.profile') // Course → creator() → User → profile() → Profile.  cargamos el creador con su perfil
            ->withCount('modules');
        // si es teacher, filtra por los cursos que creó
        if ($request->user()->isTeacher()) {
            $query->forTeacher($request->user());
        }
        // admin no tiene filtro
        $courses = $query->latest()->paginate(10);

        return Inertia::render('admin/courses/index', [
            'courses' => $courses,
            'levels'  => $this->levels(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Course::class);

        return Inertia::render('admin/courses/create', [
            'levels' => $this->levels(),
        ]);
    }

    // guarda un curso en la base de datos
    public function store(StoreCourseRequest $request): RedirectResponse // recibe la petición validada
    {
        $validated = $request->validated(); // datos ya revisados y validados..

        // genera un slug único si no vino en el formulario
        $validated['slug'] = $validated['slug'] ?? $this->generateUniqueSlug($validated['title']);

        // asignar el creador automáticamente
        $validated['created_by'] = $request->user()->id;
        $course                  = Course::create($validated); // GUARDAR CURSO

        return redirect()->route('admin.courses.index')
            ->with('toast', [
                'type'    => 'success',
                'message' => "El curso '{$course->title}' fue creado exitosamente.",
            ]);
    }

    // ver detalles del curso
    public function show(Course $course): Response // el {course} de la ruta
    {

        $this->authorize('view', $course); // primero el permiso

        // carga anticipada (eager load) del creador de su perfil y módulos con lecciones
        $course->load('creator.profile', 'modules.lessons');

        return Inertia::render('admin/courses/show', [
            'course' => $course,
            'levels' => $this->levels(),
        ]);
    }

    // editar curso
    public function edit(Course $course): Response // por ejemplo {id:5, created_by:3}
    {
        $this->authorize('update', $course); // primero el permiso

        return Inertia::render('admin/courses/edit', [
            'course' => $course,
            'levels' => $this->levels(),
        ]);
    }

    // Pantalla del builder de contenido (módulos + lecciones)
    public function content(Course $course): Response
    {
        $this->authorize('manageContent', $course);

        $course->load([
            'modules' => fn ($query) => $query->ordered()->with([
                'lessons' => fn ($query) => $query->ordered(),
            ]),
        ]);

        return Inertia::render('admin/courses/content', [
            'course' => $course,
        ]);
    }

    // guardar los cambios del curso
    public function update(UpdateCourseRequest $request, Course $course): RedirectResponse
    {
        $this->authorize('update', $course);
        $validated = $request->validated();
        // regenera slug si cambió el título y no se envió uno nuevo

        if (empty($validated['slug'])) {
            $validated['slug'] = ($validated['title'] != $course->title)
               ? $this->generateUniqueSlug($validated['title'], $course->id)
               : $course->slug;
        }

        $course->update($validated);

        return redirect()->route('admin.courses.index')->with(
            'toast',
            [
                'type'    => 'success',
                'message' => 'Curso actualizado correctamente',
            ]
        );
    }

    // eliminar curso
    public function destroy(Course $course): RedirectResponse
    {
        $this->authorize('delete', $course); // primero el permiso

        $course->delete(); // softDelete porque Course usa softDelete.

        return redirect()->route('admin.courses.index')->with(
            'toast',
            [
                'type'    => 'success',
                'message' => 'Curso eliminado correctamente',
            ]
        );
    }

    // helpers

    /**
     * Etiquetas de nivel para el frontend.
     * Una sola fuente de verdad: el enum CourseLevel.
     *
     * @return array<int, array{value: string, label: string}>
     */
    private function levels(): array
    {
        return array_map(
            fn (CourseLevel $level) => ['value' => $level->value, 'label' => $level->label()],
            CourseLevel::cases()
        );
    }

    /* generar un slug único a partir del título */
    /* si ya existe, agrega un sufijo numérico */
    private function generateUniqueSlug(string $title, ?int $ignoreCourseId = null): string
    {
        $baseSlug = Str::slug($title); // convierte el título en un slug.
        $slug     = $baseSlug;
        $counter  = 2;

        // withTrashed(): el índice único de la BD también cuenta los cursos
        // soft-deleted, así que el generador tiene que verlos.
        while (
            Course::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreCourseId, fn ($query) => $query->where('id', '!=', $ignoreCourseId))
                ->exists()
        ) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug; // devuelve el slug
    }
}
