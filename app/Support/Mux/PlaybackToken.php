<?php

namespace App\Support\Mux;

use Firebase\JWT\JWT;
use RuntimeException;

class PlaybackToken
{
    /**
     * Firma un JWT de reproducción para un playback ID de Mux.
     *
     * Mux valida la firma con nuestra llave pública; el `sub` (subject:
     * "sujeto") debe ser el PLAYBACK ID, nunca el asset ID.
     */
    public static function for(string $playbackId): string
    {
        $keyId      = (string) config('services.mux.signing_key_id');
        $encodedKey = (string) config('services.mux.signing_key_private');

        // Mux entrega la llave privada en base64. El `true` hace que
        // base64_decode falle en vez de devolver basura si viene rota.
        $privateKey = base64_decode($encodedKey, true);

        if ($keyId === '' || $privateKey === false || $privateKey === '') {
            throw new RuntimeException('Faltan las credenciales de firma de Mux.');
        }

        $payload = [
            'sub' => $playbackId,                       // qué video
            'aud' => 'v',                               // audience: "v" = video
            'exp' => now()->addHour()->getTimestamp(),  // hasta cuando
        ];

        // El 4.º argumento es el `kid` (key id, "id de la llave"):
        // le dice a Mux CUÁL de nuestras llaves públicas usar.
        return JWT::encode($payload, $privateKey, 'RS256', $keyId);
    }
}
