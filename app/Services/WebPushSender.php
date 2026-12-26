<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Support\VapidKeys;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class WebPushSender
{
    public function __construct(private CallbackUrlGuard $callbackUrlGuard) {}

    /**
     * @param  array{title: string, body: string, url: string}  $payload
     */
    public function send(PushSubscription $subscription, array $payload): void
    {
        try {
            $this->callbackUrlGuard->assertPublicHttps($subscription->endpoint);
        } catch (ValidationException) {
            $subscription->delete();

            return;
        }

        $publicKey = config('guardrail.notifications.vapid.public_key');
        $privateKey = config('guardrail.notifications.vapid.private_key');

        if (! is_string($publicKey) || $publicKey === '' || ! is_string($privateKey) || $privateKey === '') {
            return;
        }

        $body = $this->encrypt(
            json_encode($payload, JSON_THROW_ON_ERROR),
            VapidKeys::base64UrlDecode($subscription->public_key),
            VapidKeys::base64UrlDecode($subscription->auth_token),
        );

        $response = Http::connectTimeout(3)
            ->timeout(5)
            ->withoutRedirecting()
            ->withHeaders([
                'Authorization' => $this->vapidAuthorization($subscription->endpoint, $publicKey, $privateKey),
                'Content-Encoding' => 'aes128gcm',
                'Content-Type' => 'application/octet-stream',
                'TTL' => '86400',
                'Urgency' => 'high',
            ])
            ->withBody($body, 'application/octet-stream')
            ->post($subscription->endpoint);

        if (in_array($response->status(), [404, 410], true)) {
            $subscription->delete();
        }
    }

    private function vapidAuthorization(string $endpoint, string $publicKey, string $privateKey): string
    {
        $audience = parse_url($endpoint, PHP_URL_SCHEME).'://'.parse_url($endpoint, PHP_URL_HOST);
        $header = VapidKeys::base64UrlEncode(json_encode(['typ' => 'JWT', 'alg' => 'ES256'], JSON_THROW_ON_ERROR));
        $claims = VapidKeys::base64UrlEncode(json_encode([
            'aud' => $audience,
            'exp' => now()->addHours(12)->timestamp,
            'sub' => (string) config('guardrail.notifications.vapid.subject'),
        ], JSON_THROW_ON_ERROR));
        $unsigned = $header.'.'.$claims;

        $signature = '';
        $signed = openssl_sign($unsigned, $signature, $privateKey, OPENSSL_ALGO_SHA256);

        if ($signed !== true) {
            throw new RuntimeException('Não foi possível assinar o token VAPID.');
        }

        $jwt = $unsigned.'.'.VapidKeys::base64UrlEncode($this->derToJose($signature));

        return 'vapid t='.$jwt.', k='.$publicKey;
    }

    private function encrypt(string $payload, string $userPublicKey, string $authSecret): string
    {
        $localKey = openssl_pkey_new(VapidKeys::opensslOptions());

        if ($localKey === false) {
            throw new RuntimeException('Não foi possível gerar a chave efêmera do WebPush.');
        }

        $details = openssl_pkey_get_details($localKey);

        if ($details === false || ! isset($details['ec']['x'], $details['ec']['y'])) {
            throw new RuntimeException('Não foi possível ler a chave efêmera do WebPush.');
        }

        $localPublicKey = "\x04"
            .str_pad($details['ec']['x'], 32, "\0", STR_PAD_LEFT)
            .str_pad($details['ec']['y'], 32, "\0", STR_PAD_LEFT);
        $sharedSecret = openssl_pkey_derive($this->publicKeyPem($userPublicKey), $localKey, 32);

        if ($sharedSecret === false) {
            throw new RuntimeException('Não foi possível derivar o segredo do WebPush.');
        }

        $sharedSecret = str_pad($sharedSecret, 32, "\0", STR_PAD_LEFT);
        $salt = random_bytes(16);
        $prkKey = hash_hmac('sha256', $sharedSecret, $authSecret, true);
        $ikm = hash_hmac('sha256', 'WebPush: info'."\0".$userPublicKey.$localPublicKey."\1", $prkKey, true);
        $prk = hash_hmac('sha256', $ikm, $salt, true);
        $contentEncryptionKey = substr(hash_hmac('sha256', "Content-Encoding: aes128gcm\0\1", $prk, true), 0, 16);
        $nonce = substr(hash_hmac('sha256', "Content-Encoding: nonce\0\1", $prk, true), 0, 12);

        $tag = '';
        $cipherText = openssl_encrypt(
            $payload."\x02",
            'aes-128-gcm',
            $contentEncryptionKey,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
        );

        if ($cipherText === false) {
            throw new RuntimeException('Não foi possível cifrar o payload do WebPush.');
        }

        return $salt.pack('N', 4096)."\x41".$localPublicKey.$cipherText.$tag;
    }

    private function publicKeyPem(string $uncompressed): string
    {
        $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200').$uncompressed;

        return "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($der), 64, "\n").'-----END PUBLIC KEY-----';
    }

    private function derToJose(string $der): string
    {
        $offset = 0;

        if (ord($der[$offset++]) !== 0x30) {
            throw new RuntimeException('Assinatura VAPID inválida.');
        }

        $length = ord($der[$offset++]);

        if ($length & 0x80) {
            $offset += $length & 0x7F;
        }

        $readInteger = function () use ($der, &$offset): string {
            if (ord($der[$offset++]) !== 0x02) {
                throw new RuntimeException('Assinatura VAPID inválida.');
            }

            $integerLength = ord($der[$offset++]);
            $integer = substr($der, $offset, $integerLength);
            $offset += $integerLength;
            $integer = ltrim($integer, "\x00");

            return str_pad($integer, 32, "\0", STR_PAD_LEFT);
        };

        return $readInteger().$readInteger();
    }
}
