<?php

/**
 * Un Request en Laravel es un objeto intermedio que captura de forma estructurada toda la información enviada por un usuario al servidor (como datos de formularios, archivos, cabeceras e IPs), funcionando como un filtro de seguridad y validación que procesa y limpia los datos desde el momento en que entran a la aplicación hasta que son entregados listos y seguros al controlador.
 */

namespace App\Http\Requests;

use App\Enums\CourseLevel; // niveles de los cursos
use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest; // trae la clase base para hacer formularios de solicitud.
use Illuminate\Validation\Rule; // tre herramientas para reglas de valicación especiales.

class StoreCourseRequest extends FormRequest
{
    /**
     * Solo admin y teacher pueden crear cursos.
     * El middleware de rutas ya filtra esto, pero reforzamos aquí.
     */
    /* ¿Este usuario puede hacer esto? */
    public function authorize(): bool
    {
        return $this->user()->can('create', Course::class);
    }

    /* ¿Qué datos son válidos y cuáles no? */
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            // es opcional en el formulario, si no viene, generamos uno. Si viene, debe ser único y formato válido.
            'slug'        => ['nullable', 'string', 'max:255', 'unique:courses,slug'],
            'description' => ['nullable', 'string'],
            'syllabus'    => ['nullable', 'string'],
            // solo puede ser uno de los valores definidos en COurseLevel(beginner, intermediate, advanced)
            'level'      => ['required', Rule::enum(CourseLevel::class)],
            'base_price' => ['required', 'numeric', 'min:0'],
            // el precio de oferta debe ser meno al base, si existe.
            'offer_price'           => ['nullable', 'numeric', 'min:8', 'lt:base_price'],
            'duration_months'       => ['required', 'integer', 'min:1', 'max:24'],
            'extension_price_month' => ['nullable', 'numeric', 'min:0'],
            'is_published'          => ['boolean'],
        ];
    }

    /* Mensajes personalizados */
    public function messages(): array
    {
        return [
            'title.required'      => 'El título del curso es obligatorio.',
            'level.required'      => 'Tenés que seleccionar un nivel.',
            'base.price.required' => 'El precio base es obligatorio.',
            'offer_price.lt'      => 'El precio de oferta debe ser menor al precio base.',
            'duration_months.max' => 'La duración no puede superar los 24 meses.',
        ];
    }

    /* Preparar los datos antes de la validación */
    /* Si el slug viene vacío, lo dejamos como null para que el controller lo genere. */
    /* Se ejecuta antes de la validación */

    protected function prepareForValidation(): void
    {
        if ($this->has('slug') && empty($this->input('slug'))) { // si el slug existe y está vacío
            $this->merge(['slug' => null]); // lo dejamos como null.
        }
    }
}
