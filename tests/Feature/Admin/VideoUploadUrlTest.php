<?php

namespace Tests\Feature\Admin;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VideoUploadUrlTest extends TestCase
{
    use RefreshDatabase; // reinicia la BD para que las pruebas anteriores no interfieran

    // el admin obtiene una URL de carga de mux sin cambiar el estado del video
    public function test_admin_gets_a_mux_upload_url_without_changing_video_status(): void
    {
        Http::fake([ // intercepta llamadas salientes de laravel y devuelve respuestas falsas
            'api.mux.com/video/v1/uploads' => Http::response([
                'data' => [
                    'id'  => 'upload_123',
                    'url' => 'https://storage.googleapis.com/mux/upload_123',
                ],
            ], 201),
        ]);

        $admin  = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $module = Module::factory()->of($course)->create();
        $lesson = Lesson::factory()->of($module)->create();

        $this->actingAs($admin)
            ->postJson(route('admin.lessons.upload-url', $lesson))
            ->assertOk()
            ->assertJson([
                'upload_url' => 'https://storage.googleapis.com/mux/upload_123',
                'upload_id'  => 'upload_123',
            ]);

        $this->assertNull($lesson->fresh()->video_status);

        Http::assertSent(
            fn ($request) => $request->url()                           === 'https://api.mux.com/video/v1/uploads'
                && $request['new_asset_settings']['passthrough']       === (string) $lesson->id
                && $request['new_asset_settings']['playback_policies'] === ['signed']
        );
    }

    // el profesor no puede obtener una url de carga para el curso de otro profesor
    public function test_teacher_cannot_get_an_upload_url_for_another_teachers_course(): void
    {
        $teacher = User::factory()->teacher()->create();
        $other   = User::factory()->teacher()->create();
        $course  = Course::factory()->of($other)->create();
        $module  = Module::factory()->of($course)->create();
        $lesson  = Lesson::factory()->of($module)->create();

        $this->actingAs($teacher)
            ->postJson(route('admin.lessons.upload-url', $lesson))
            ->assertForbidden();
    }

    // El fallo en mux devuelve un 502 y mantiene el estado intacto.
    public function test_mux_failure_returns_502_and_keeps_status_untouched(): void
    {
        Http::fake([
            'api.mux.com/video/v1/uploads' => Http::response(['error' => 'boom'], 500),
        ]);

        $admin  = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $module = Module::factory()->of($course)->create();
        $lesson = Lesson::factory()->of($module)->create();

        $this->actingAs($admin)
            ->postJson(route('admin.lessons.upload-url', $lesson))
            ->assertStatus(502);

        $this->assertNull($lesson->fresh()->video_status);
    }
}
