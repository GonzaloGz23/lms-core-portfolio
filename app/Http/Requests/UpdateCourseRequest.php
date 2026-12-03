<?php

namespace App\Http\Requests;

use App\Enums\CourseLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCourseRequest extends FormRequest
{
    /* ¿qué puede hacer este request? */
    // Solo el admin o el dueño del curso pueden editarlo.
    // A diferencias de StoreCourseRequest (cualquier admin/teacher), acá verificamos que el teacher sea el creador del curso.
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('course'));
    }

    // ¿qué reglas de validación se aplican a este request?
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            // unique con ignore: valida que el slug no lo tenga OTRO curso
            //  $this->route('course') → el curso que se está editando
            'slug'                  => ['nullable', 'string', 'max:255', Rule::unique('courses', 'slug')->ignore($this->route('course'))],
            'description'           => ['nullable', 'string'],
            'syllabus'              => ['nullable', 'string'],
            'level'                 => ['required', Rule::enum(CourseLevel::class)],
            'base_price'            => ['required', 'numeric', 'min:0'],
            'offer_price'           => ['nullable', 'numeric', 'min:8', 'lt:base_price'],
            'duration_months'       => ['required', 'integer', 'min:1', 'max:24'],
            'extension_price_month' => ['nullable', 'numeric', 'min:0'],
            'is_published'          => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'      => 'El título del curso es obligatorio.',
            'level.required'      => 'Tenés que seleccionar un nivel.',
            'base_price.required' => 'El precio base es obligatorio.',
            'offer_price.lt'      => 'El precio de oferta debe ser menor al precio base.',
            'duration_months.max' => 'La duración no puede superar los 24 meses.',
            'slug.unique'         => 'Ya existe otro curso con esa URL.',
        ];
    }

    /* Preparar los datos antes de la validación */
    // si el slug viene vacío, lo dejamos como null para que el controller lo genere desde el título.
    protected function prepareForValidation(): void
    {
        if ($this->has('slug') && empty($this->slug)) { // si el slug existe pero está vacío
            $this->merge(['slug' => null]); // merge inyecta o reemplaza datos en el request antes de que se ejecute la validación. Es como un setData pero para el request.
        }
    }
}
