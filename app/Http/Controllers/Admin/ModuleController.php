<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreModuleRequest;
use App\Http\Requests\UpdateModuleRequest;
use App\Models\Course;
use App\Models\Module;
/* Ninguno renderiza un página. Hacen una acción y regresan a la página anterior */
use Illuminate\Http\RedirectResponse; // respuesta HTTP de redirección
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ModuleController extends Controller
{
    // guardar datos en la BD. Procesa los datos que llegan a través de una petición HTTP POST
    public function store(StoreModuleRequest $request, Course $course): RedirectResponse // tiene un retorno tipado
    {
        $validated = $request->validated();

        // Transacción + lock sobre el curso: si dos altas del mismo curso llegan juntas,
        // la segunda espera acá y ya no lee el mismo max('order'). Sin esto hay TOCTOU.
        $module = DB::transaction(function () use ($course, $validated) {
            Course::whereKey($course->id)->lockForUpdate()->first();

            $order = ($course->modules()->max('order') ?? 0) + 1; // valor más alto de order, o 0

            return $course->modules()->create([
                ...$validated,
                'order' => $order,
            ]);
        });

        return back()->with('toast', [
            'type'    => 'success',
            'message' => "El módulo '{$module->title}' fue creado exitosamente.",
        ]);
    }

    // actualizar datos en la BD. Procesa los datos que llegan a través de una petición HTTP PUT
    public function update(UpdateModuleRequest $request, Module $module): RedirectResponse
    {
        $module->update($request->validated());

        return back()->with('toast', [
            'type'    => 'success',
            'message' => 'Módulo actualizado correctamente.',
        ]);
    }

    // eliminar datos de la BD. Procesa los datos que llegan a través de una petición HTTP DELETE
    public function destroy(Module $module): RedirectResponse
    {
        $this->authorize('manageContent', $module->course);
        $module->delete();

        return back()->with('toast', [
            'type'    => 'success',
            'message' => 'Módulo eliminado correctamente.',
        ]);
    }

    public function move(Request $request, Module $module): RedirectResponse
    {
        $this->authorize('manageContent', $module->course);

        $direction = $request->input('direction');

        // El barrido sale del lock, no del "if (! $neighbor)": así el mensaje informativo
        // sigue igual y la transacción queda chica.
        $moved = DB::transaction(function () use ($module, $direction): bool {
            // Mismo lock que store(): altas y movimientos del mismo curso se serializan.
            Course::whereKey($module->course_id)->lockForUpdate()->first();

            // El módulo pudo cambiar de order mientras esperábamos el lock.
            $module->refresh();

            $neighbor = $direction === 'up'
                ? Module::where('course_id', $module->course_id)
                    ->where('order', '<', $module->order)
                    ->orderByDesc('order')
                    ->first()
                : Module::where('course_id', $module->course_id)
                    ->where('order', '>', $module->order)
                    ->orderBy('order')
                    ->first();

            if (! $neighbor) {
                return false;
            }

            [$module->order, $neighbor->order] = [$neighbor->order, $module->order];
            $module->save();
            $neighbor->save();

            return true;
        });

        if (! $moved) {
            return back()->with('toast', [
                'type'    => 'info',
                'message' => 'No hay módulo para mover en esa dirección.',
            ]);
        }

        return back()->with('toast', [
            'type'    => 'success',
            'message' => 'Orden actualizado correctamente.',
        ]);
    }
}
