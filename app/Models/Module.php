<?php

namespace App\Models;

use Database\Factories\ModuleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property Collection<int, Lesson> $lessons
 * @property Course $course
 */
class Module extends Model
{
    /** @use HasFactory<ModuleFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        'course_id',
        'title',
        'description',
        'order',
    ];

    // se ejecuta justo después de que el modelo se haya inicializado por completo.
    protected static function booted(): void
    {
        // "antes de que elimines esto, ejecuta esto"
        static::deleting(function (Module $module) {
            // si no lo estamos eliminando definitivamente, sofdeleteame las lecciones también
            if (! $module->isForceDeleting()) {
                $module->lessons()->delete();
            }
        });
        // "antes de que resusites esto, ejecuta esto"
        static::restoring(function (Module $module) {
            // busca el cementerio de lecciones asociados a este módulo Y RESTAURALAS
            $module->lessons()->withTrashed()->restore();
        });
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('order');
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return HasMany<Lesson, $this> */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class);
    }
}
