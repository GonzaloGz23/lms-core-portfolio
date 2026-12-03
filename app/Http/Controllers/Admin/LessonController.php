<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLessonRequest;
use App\Http\Requests\UpdateLessonRequest;
use App\Models\Lesson;
use App\Models\Module;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LessonController extends Controller
{
    public function store(StoreLessonRequest $request, Module $module): RedirectResponse
    {
        $validated = $request->validated();

        // Mismo criterio que ModuleController::store: transacción + lock sobre el padre.
        $lesson = DB::transaction(function () use ($module, $validated) {
            Module::whereKey($module->id)->lockForUpdate()->first();

            $order = ($module->lessons()->max('order') ?? 0) + 1;

            return $module->lessons()->create([
                ...$validated,
                'order' => $order,
            ]);
        });

        return back()->with('toast', [
            'type'    => 'success',
            'message' => "La lección '{$lesson->title}' fue creada exitosamente.",
        ]);
    }

    public function update(UpdateLessonRequest $request, Lesson $lesson): RedirectResponse
    {
        $lesson->update($request->validated());

        return back()->with('toast', [
            'type'    => 'success',
            'message' => 'Lección actualizada correctamente.',
        ]);
    }

    public function destroy(Lesson $lesson): RedirectResponse
    {
        $this->authorize('manageContent', $lesson->module->course);

        $lesson->delete();

        return back()->with('toast', [
            'type'    => 'success',
            'message' => 'Lección eliminada correctamente.',
        ]);
    }

    public function move(Request $request, Lesson $lesson): RedirectResponse
    {
        $this->authorize('manageContent', $lesson->module->course);

        $direction = $request->input('direction');

        $moved = DB::transaction(function () use ($lesson, $direction): bool {
            // Serializa movimientos y altas del mismo módulo.
            Module::whereKey($lesson->module_id)->lockForUpdate()->first();

            // La lección pudo cambiar de order mientras esperábamos el lock.
            $lesson->refresh();

            $neighbor = $direction === 'up'
                ? Lesson::where('module_id', $lesson->module_id)
                    ->where('order', '<', $lesson->order)
                    ->orderByDesc('order')
                    ->first()
                : Lesson::where('module_id', $lesson->module_id)
                    ->where('order', '>', $lesson->order)
                    ->orderBy('order')
                    ->first();

            if (! $neighbor) {
                return false;
            }

            [$lesson->order, $neighbor->order] = [$neighbor->order, $lesson->order];
            $lesson->save();
            $neighbor->save();

            return true;
        });

        if (! $moved) {
            return back()->with('toast', [
                'type'    => 'info',
                'message' => 'No hay lección para mover en esa dirección.',
            ]);
        }

        return back()->with('toast', [
            'type'    => 'success',
            'message' => 'Orden actualizado correctamente.',
        ]);
    }
}
