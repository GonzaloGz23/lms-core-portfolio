<?php

namespace Tests\Feature\Webhook;

use App\Enums\VideoStatus;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Module;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class MuxWebhookTest extends TestCase
{
    use RefreshDatabase;

    // Secreto falso: el real vive en .env y nunca debe usarse en tests.
    private const SECRET = 'test-secret';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.mux.webhook_secret' => self::SECRET]);
    }

    /* ---------- firma ---------- */

    public function test_rejects_requests_with_an_invalid_signature(): void
    {
        $lesson = $this->lesson(['video_status' => VideoStatus::Processing]);
        $body   = $this->encode($this->assetReadyPayload($lesson));

        $this->sendRaw($body, 't='.time().',v1='.str_repeat('a', 64))
            ->assertStatus(401);

        $lesson->refresh();
        $this->assertSame(VideoStatus::Processing, $lesson->video_status);
        $this->assertNull($lesson->playback_id);
    }

    public function test_rejects_requests_with_a_stale_timestamp(): void
    {
        $lesson = $this->lesson(['video_status' => VideoStatus::Processing]);

        $this->sendWebhook($this->assetReadyPayload($lesson), timestamp: time() - 301)
            ->assertStatus(401);

        $lesson->refresh();
        $this->assertSame(VideoStatus::Processing, $lesson->video_status);
        $this->assertNull($lesson->playback_id);
    }

    public function test_rejects_requests_when_the_webhook_secret_is_missing(): void
    {
        config(['services.mux.webhook_secret' => '']);

        $lesson = $this->lesson();

        $this->sendWebhook($this->assetCreatedPayload($lesson))->assertStatus(401);

        $this->assertNull($lesson->fresh()->video_status);
    }

    public function test_rejects_a_signature_computed_over_a_different_serialization(): void
    {
        $lesson  = $this->lesson();
        $payload = $this->assetCreatedPayload($lesson);

        // Mismo contenido, bytes distintos: se firma el compacto y se envía el "pretty".
        $signedBody = $this->encode($payload);
        $sentBody   = json_encode($payload, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);

        $this->sendRaw($sentBody, $this->sign($signedBody, time()))->assertStatus(401);

        $this->assertNull($lesson->fresh()->video_status);
    }

    public function test_accepts_a_signature_from_any_v1_when_the_secret_rotates(): void
    {
        $lesson = $this->lesson();
        $body   = $this->encode($this->assetCreatedPayload($lesson));
        $t      = time();

        $header = 't='.$t.',v1='.str_repeat('a', 64).',v1='.hash_hmac('sha256', $t.'.'.$body, self::SECRET);

        $this->sendRaw($body, $header)->assertOk();

        $this->assertSame(VideoStatus::Processing, $lesson->fresh()->video_status);
    }

    /* ---------- video.asset.created ---------- */

    public function test_marks_the_lesson_as_processing_when_the_asset_is_created(): void
    {
        $lesson = $this->lesson();
        $this->sendWebhook($this->assetCreatedPayload($lesson))->assertOk();
        $this->assertSame('processing', $lesson->fresh()->getRawOriginal('video_status'));

        $lesson->refresh();
        $this->assertSame(VideoStatus::Processing, $lesson->video_status);
        $this->assertNull($lesson->playback_id); // todavía no existe
    }

    public function test_does_not_downgrade_a_ready_lesson_when_the_same_asset_is_retried(): void
    {
        $lesson = $this->readyLesson('asset_123');

        $this->sendWebhook($this->assetCreatedPayload($lesson, 'asset_123'))->assertOk();

        $lesson->refresh();
        $this->assertSame(VideoStatus::Ready, $lesson->video_status);
        $this->assertSame('playback_asset_123', $lesson->playback_id);
    }

    public function test_marks_processing_again_when_a_new_asset_is_created_for_a_ready_lesson(): void
    {
        // Re-subida: la lección ya tenía video, pero el asset es distinto.
        $lesson = $this->readyLesson('asset_viejo');

        $this->sendWebhook($this->assetCreatedPayload($lesson, 'asset_nuevo'))->assertOk();

        $lesson->refresh();
        $this->assertSame(VideoStatus::Processing, $lesson->video_status);
        $this->assertSame('playback_asset_viejo', $lesson->playback_id);
    }

    /* ---------- video.asset.ready ---------- */

    public function test_saves_the_asset_ids_and_marks_the_lesson_as_ready(): void
    {
        $lesson = $this->lesson(['video_status' => VideoStatus::Processing]);

        $this->sendWebhook($this->assetReadyPayload($lesson))->assertOk();

        $lesson->refresh();
        $this->assertSame(VideoStatus::Ready, $lesson->video_status);
        $this->assertSame('asset_123', $lesson->external_video_id);
        $this->assertSame('playback_123', $lesson->playback_id);
        $this->assertSame(124, $lesson->video_duration_sec); // 123.6 redondeado
    }

    /* ---------- errores ---------- */

    public function test_marks_the_lesson_as_failed_when_the_asset_errors(): void
    {
        $lesson = $this->lesson(['video_status' => VideoStatus::Processing]);

        $this->sendWebhook([
            'type' => 'video.asset.errored',
            'data' => [
                'id'          => 'asset_123',
                'errors'      => [['message' => 'Algo falló']],
                'passthrough' => (string) $lesson->id,
            ],
        ])->assertOk();

        $this->assertSame(VideoStatus::Failed, $lesson->fresh()->video_status);
    }

    public function test_marks_the_lesson_as_failed_when_the_upload_errors(): void
    {
        $lesson = $this->lesson(['video_status' => VideoStatus::Processing]);

        // En upload.* el passthrough viaja dentro de new_asset_settings.
        $this->sendWebhook([
            'type' => 'video.upload.errored',
            'data' => [
                'id'                 => 'upload_123',
                'error'              => ['message' => 'Subida cancelada'],
                'new_asset_settings' => [
                    'passthrough' => (string) $lesson->id,
                ],
            ],
        ])->assertOk();

        $this->assertSame(VideoStatus::Failed, $lesson->fresh()->video_status);
    }

    /* ---------- eventos que no nos importan ---------- */

    public function test_ignores_unknown_events(): void
    {
        $lesson = $this->lesson();

        $this->sendWebhook([
            'type' => 'video.upload.created',
            'data' => ['id' => 'upload_123', 'passthrough' => (string) $lesson->id],
        ])->assertOk();

        $this->assertNull($lesson->fresh()->video_status);
    }

    public function test_returns_ok_when_the_lesson_does_not_exist(): void
    {
        $this->sendWebhook([
            'type' => 'video.asset.ready',
            'data' => [
                'id'           => 'asset_123',
                'playback_ids' => [['id' => 'playback_123']],
                'passthrough'  => '999999',
            ],
        ])->assertOk();
    }

    /* ---------- helpers ---------- */

    /** @param array<string, mixed> $attributes */
    private function lesson(array $attributes = []): Lesson
    {
        $course = Course::factory()->create();
        $module = Module::factory()->of($course)->create();

        return Lesson::factory()->of($module)->create($attributes);
    }

    private function readyLesson(string $assetId): Lesson
    {
        return $this->lesson([
            'external_video_id' => $assetId,
            'playback_id'       => 'playback_'.$assetId,
            'video_status'      => VideoStatus::Ready,
        ]);
    }

    /** @return array<string, mixed> */
    private function assetCreatedPayload(Lesson $lesson, string $assetId = 'asset_123'): array
    {
        return [
            'type' => 'video.asset.created',
            'data' => [
                'id'          => $assetId,
                'status'      => 'preparing',
                'passthrough' => (string) $lesson->id,
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function assetReadyPayload(Lesson $lesson): array
    {
        return [
            'type' => 'video.asset.ready',
            'data' => [
                'id'           => 'asset_123',
                'playback_ids' => [
                    ['id' => 'playback_123', 'policy' => 'signed'],
                ],
                'duration'    => 123.6,
                'passthrough' => (string) $lesson->id,
            ],
        ];
    }

    private function sendWebhook(array $payload, ?string $signature = null, ?int $timestamp = null): TestResponse
    {
        $body      = $this->encode($payload);
        $timestamp ??= time();

        return $this->sendRaw($body, $signature ?? $this->sign($body, $timestamp));
    }

    private function sendRaw(string $body, string $signatureHeader): TestResponse
    {
        return $this->call(
            'POST',
            '/webhooks/mux',
            [],
            [],
            [],
            [
                'CONTENT_TYPE'       => 'application/json',
                'HTTP_MUX_SIGNATURE' => $signatureHeader,
            ],
            $body,
        );
    }

    private function sign(string $body, int $timestamp): string
    {
        return 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$body, self::SECRET);
    }

    private function encode(array $payload): string
    {
        return json_encode($payload, JSON_THROW_ON_ERROR);
    }
}
