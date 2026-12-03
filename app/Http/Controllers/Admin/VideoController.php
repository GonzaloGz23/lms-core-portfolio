<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class VideoController extends Controller
{
    /**
     * Crea un "Direct Upload" en Mux y devuelve la URL para subir el archivo.
     * El frontend sube el archivo directo a Mux (no pasa por el servidor).
     */
    public function uploadUrl(Lesson $lesson): JsonResponse
    {
        // este curso es tuyo?
        $this->authorize('manageContent', $lesson->module->course);

        $response = Http::withBasicAuth( // basic auth => user + password. Nunca viaja al navegador.
            (string) config('services.mux.token_id'), // user
            (string) config('services.mux.token_secret') // password
        )->post('https://api.mux.com/video/v1/uploads', [
            // el navegador hace PUT cross-origin contra Mux: hay que autorizar el origen
            'cors_origin'        => config('app.url'),
            'new_asset_settings' => [
                // API actual:
                'playback_policies' => ['signed'], // tiene que estar firmado si o si
                'passthrough'       => (string) $lesson->id, // string libre, se guara el id porque todavía no existe asset_id para guardar.
            ],
        ]);

        if ($response->failed()) {
            Log::error('Mux direct upload creation failed', ['body' => $response->body()]);

            return response()->json(['error' => 'No se pudo iniciar la subida'], 502);
        }

        // todavía no existe el asset (ni su asset_id, ni playback_id).
        // se crea recién cuando mux termina de recibir el archvio.
        /** @var array{url: string, id: string} $upload */
        $upload = $response->json('data');

        return response()->json([
            'upload_url' => $upload['url'],
            'upload_id'  => $upload['id'],
        ]);
    }
}
