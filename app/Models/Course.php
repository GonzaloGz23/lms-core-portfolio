<?php

namespace App\Models;

use App\Enums\CourseLevel;
use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes; // convierte el borrado en lógico (no borra la fila)

// use Override;

/**
 * @property CourseLevel $level
 * @property string $base_price
 * @property string|null $offer_price
 * @property string $extension_price_month
 * @property bool $is_published
 * @property Collection<int, Module> $modules
 * @property Collection<int, Lesson> $lessons
 * @property User $creator
 */
class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'description',
        'syllabus',
        'level',
        'base_price',
        'offer_price',
        'duration_months',
        'extension_price_month',
        'is_published',
        'created_by',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Course $course) {
            if (! $course->isForceDeleting()) {
                // se carga lo módulos activos
                foreach ($course->modules as $module) {
                    $module->delete();
                }
            }
        });

        static::restoring(function (Course $course) {
            foreach ($course->modules()->withTrashed()->get() as $module) {
                $module->restore();
            }
        });

    }

    protected function casts(): array
    {
        return [
            'level'                 => CourseLevel::class,
            'base_price'            => 'decimal:2',
            'offer_price'           => 'decimal:2',
            'extension_price_month' => 'decimal:2',
            'is_published'          => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<Module, $this> */
    public function modules(): HasMany
    {
        return $this->hasMany(Module::class);
    }

    /**
     * Todas las lecciones del curso, pasando por sus módulos.
     * La necesita scopeBindings() para resolver {lesson} dentro de {course}.
     *
     * @return HasManyThrough<Lesson, Module, $this>
     */
    public function lessons(): HasManyThrough
    {
        return $this->hasManyThrough(Lesson::class, Module::class);
    }

    /* Scopes */
    // solo los cursos publicados
    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    // solo cursos creados por un usuario específico
    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function scopeForTeacher(Builder $query, User $user): Builder
    {
        return $query->where('created_by', $user->id);
    }
}
