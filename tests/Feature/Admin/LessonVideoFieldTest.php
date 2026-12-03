<?php

namespace Tests\Feature\Admin;

use App\Enums\VideoStatus;
use App\Models\Lesson;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LessonVideoFieldTest extends TestCase
{
    use RefreshDatabase;

    // la lección de prueba sin video tiene un estado de video nulo
    public function test_lesson_without_video_has_null_video_status()
    {
        $lesson = Lesson::factory()->create();
        // es null?
        $this->assertNull($lesson->video_status);
    }

    // el estado del video se convierte en un tipo enum al leerlo de la bd
    public function test_video_status_is_cast_to_enum_when_read_from_database()
    {
        $lesson = Lesson::factory()->create(['video_status' => 'ready']);
        // los dos elementos son exactamente iguales?
        $this->assertSame(VideoStatus::Ready, $lesson->fresh()->video_status);

        // la columna sigue siendo un string en Postgre: el enum solo vide en PHP
        $this->assertDatabaseHas('lessons', [
            'id'           => $lesson->id,
            'video_status' => 'ready',
        ]);
    }
}
