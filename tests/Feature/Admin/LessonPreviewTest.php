<?php

namespace Tests\Feature\Admin;

use App\Enums\VideoStatus;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert; // qué le manda el servidor a la página
use Tests\TestCase;

class LessonPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_dueno_ve_la_pagina_con_su_email_y_un_token(): void
    {
        $this->fakeMuxSigningKeys();

        $teacher = User::factory()->teacher()->create();
        $course  = Course::factory()->of($teacher)->create();
        $module  = Module::factory()->of($course)->create();
        $lesson  = Lesson::factory()->of($module)->create([
            'playback_id'  => 'playback-123',
            'video_status' => VideoStatus::Ready,
        ]);

        $this->actingAs($teacher)
            ->get(route('admin.lessons.preview', [
                'course' => $course->id,
                'lesson' => $lesson->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/lessons/preview')
                ->where('lesson.id', $lesson->id)
                ->where('lesson.video_status', 'ready')
                ->where('lesson.playback_id', 'playback-123')
                ->where('watermarkEmail', $teacher->email)
                ->whereNot('playbackToken', null));
    }

    public function test_el_admin_ve_la_vista_previa_de_cualquier_curso(): void
    {
        $admin   = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $course  = Course::factory()->of($teacher)->create();
        $module  = Module::factory()->of($course)->create();
        $lesson  = Lesson::factory()->of($module)->create();

        $this->actingAs($admin)
            ->get(route('admin.lessons.preview', [
                'course' => $course->id,
                'lesson' => $lesson->id,
            ]))
            ->assertOk();
    }

    public function test_un_profe_ajeno_no_puede_ver_la_vista_previa(): void
    {
        $owner   = User::factory()->teacher()->create();
        $other   = User::factory()->teacher()->create();
        $course  = Course::factory()->of($owner)->create();
        $module  = Module::factory()->of($course)->create();
        $lesson  = Lesson::factory()->of($module)->create();

        $this->actingAs($other)
            ->get(route('admin.lessons.preview', [
                'course' => $course->id,
                'lesson' => $lesson->id,
            ]))
            ->assertForbidden();
    }

    public function test_una_leccion_de_otro_curso_da_404(): void
    {
        $teacher = User::factory()->teacher()->create();

        $courseA = Course::factory()->of($teacher)->create();
        Module::factory()->of($courseA)->create(); // el curso A necesita un módulo

        $courseB = Course::factory()->of($teacher)->create();
        $moduleB = Module::factory()->of($courseB)->create();
        $lessonB = Lesson::factory()->of($moduleB)->create();

        // curso propio + lección de OTRO curso propio: sin scopeBindings
        // esto daba 200 y mostraba la lección de B
        $this->actingAs($teacher)
            ->get(route('admin.lessons.preview', [
                'course' => $courseA->id,
                'lesson' => $lessonB->id,
            ]))
            ->assertNotFound();
    }

    /**
     * El test no firma contra Mux: solo necesita un par RSA válido
     * para que PlaybackToken::for() no explote.
     */
    private function fakeMuxSigningKeys(): void
    {
        $keys = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);
        $this->assertNotFalse($keys);

        openssl_pkey_export($keys, $privateKey);

        config([
            'services.mux.signing_key_id'      => 'test-key-id',
            'services.mux.signing_key_private' => base64_encode($privateKey),
        ]);
    }
}
