<?php

namespace Tests\Unit;

use App\Support\Mux\PlaybackToken;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Tests\TestCase;

class PlaybackTokenTest extends TestCase
{
    public function test_firma_un_jwt_con_el_playback_id_y_el_kid(): void
    {
        // par de llaves RSA temporal: nada de llaves reales en el repo
        $keys = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);
        $this->assertNotFalse($keys);

        openssl_pkey_export($keys, $privateKey);
        $details = openssl_pkey_get_details($keys);
        $this->assertIsArray($details);

        config([
            'services.mux.signing_key_id'      => 'test-key-id',
            'services.mux.signing_key_private' => base64_encode($privateKey),
        ]);

        $token = PlaybackToken::for('playback-123');

        // OJO: JWT::decode() solo rellena $headers si ya es un objeto.
        // Con `null` lo deja en null y la cabecera se pierde.
        $headers = new \stdClass;
        $payload = JWT::decode($token, new Key($details['key'], 'RS256'), $headers);

        $this->assertSame('playback-123', $payload->sub);
        $this->assertSame('v', $payload->aud);
        $this->assertGreaterThan(time(), $payload->exp);
        $this->assertSame('test-key-id', $headers->kid);
    }

    public function test_falla_si_faltan_las_credenciales_de_firma(): void
    {
        config([
            'services.mux.signing_key_id'      => '',
            'services.mux.signing_key_private' => '',
        ]);

        $this->expectException(\RuntimeException::class);

        PlaybackToken::for('playback-123');
    }
}
