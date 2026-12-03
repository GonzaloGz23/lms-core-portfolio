<?php

namespace App\Http\Controllers\Webhook;

use App\Enums\VideoStatus;
use App\Http\Controllers\Controller;
use App\Models\Lesson;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class MuxWebhookController extends Controller
{
    public function handle(Request $request): Response
    {
        if (! $this->verifySignature($request)) {
            return response('Unauthorized', 401);
        }

        $event = (string) $request->input('type');
        $data  = (array) $request->input('data');

        // correlación: en asset.* el passthrough viene en la raiz.
        // en upload.*, dentro de new_asset_settings.
        $lessonId = data_get($data, 'passthrough') ?? data_get($data, 'new_asset_settings.passthrough');
        $lesson   = $lessonId !== null ? Lesson::whereKey($lessonId)->first() : null;

        if (! $lesson) {
            // 200 para que mux no reintent un evento que no sabemos mapear.
            Log::warning('Mux webhook sin lección asociada', [
                'event'     => $event,
                'lesson_id' => $lessonId,
            ]);

            return response('OK', 200);
        }

        match ($event) {
            'video.asset.created'  => $this->markProcessing($lesson, $data),
            'video.asset.ready'    => $this->markReady($lesson, $data),
            'video.asset.errored',
            'video.upload.errored' => $this->markFailed($lesson, $event, $data),
            default                => Log::info('Mux webhook ignorado', [
                'event' => $event,
            ]),
        };

        return response('OK', 200);
    }

    /** @param array<mixed> $data */
    private function markProcessing(Lesson $lesson, array $data): void
    {
        $assetId = data_get($data, 'id');
        // Un reintento del asset que YA está listo: no lo degradamos.
        // Un asset NUEVO (re-subida) trae otro id: ese sí vuelve a "processing".
        if ($lesson->video_status === VideoStatus::Ready
                && $assetId !== null
                && $lesson->external_video_id === $assetId) {
            return;
        }

        $lesson->update(['video_status' => VideoStatus::Processing]);
    }

    /** @param array<mixed> $data */
    private function markReady(Lesson $lesson, array $data): void
    {
        $lesson->update([
            'external_video_id'  => data_get($data, 'id'),
            'playback_id'        => data_get($data, 'playback_ids.0.id'),
            'video_duration_sec' => (int) round((float) data_get($data, 'duration', 0)),
            'video_status'       => VideoStatus::Ready,
        ]);
    }

    /** @param array<mixed> $data */
    private function markFailed(Lesson $lesson, string $event, array $data): void
    {
        $lesson->update(['video_status' => VideoStatus::Failed]);

        Log::error('Mux error', ['event' => $event, 'data' => $data]);
    }

    private function verifySignature(Request $request): bool
    {
        $secret = (string) config('services.mux.webhook_secret');

        if ($secret === '') {
            return false;
        }

        $header = (string) $request->header('Mux-Signature', '');

        $timestamp  = null;
        $signatures = [];

        foreach (explode(',', $header) as $piece) {
            [$key, $value] = array_pad(explode('=', $piece, 2), 2, null);
            $key           = trim((string) $key);

            if ($key === 't' && $value !== null) {
                $timestamp = $value;
            }

            // durante la rotación de secretos puede haber más de un v1
            if ($key === 'v1' && $value !== null) {
                $signatures[] = $value;
            }
        }

        if ($timestamp === null || $signatures === []) {
            return false;
        }

        // replay: rechazamos firmas con más de 5 minutos de antiguedad.
        if (abs(time()-(int) $timestamp) > 300) {
            return false;
        }

        // ojo: se firma el body crudo, no el array decodificado.
        $expected = hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }
}
