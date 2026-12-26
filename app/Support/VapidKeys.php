<?php

namespace App\Support;

use RuntimeException;

class VapidKeys
{
    /**
     * @return array{public_key: string, private_key: string}
     */
    public static function generate(): array
    {
        $key = openssl_pkey_new(self::opensslOptions());

        if ($key === false) {
            throw new RuntimeException('Não foi possível gerar as chaves VAPID.');
        }

        $details = openssl_pkey_get_details($key);
        $exported = openssl_pkey_export($key, $privateKey, null, self::opensslOptions());

        if ($details === false || $exported !== true || ! isset($details['ec']['x'], $details['ec']['y']) || ! is_string($privateKey)) {
            throw new RuntimeException('Não foi possível ler as chaves VAPID geradas.');
        }

        $publicKey = "\x04"
            .str_pad($details['ec']['x'], 32, "\0", STR_PAD_LEFT)
            .str_pad($details['ec']['y'], 32, "\0", STR_PAD_LEFT);

        return [
            'public_key' => self::base64UrlEncode($publicKey),
            'private_key' => $privateKey,
        ];
    }

    /**
     * @return array{config: string, curve_name: string, private_key_type: int}
     */
    public static function opensslOptions(): array
    {
        return [
            'config' => dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'openssl.cnf',
            'curve_name' => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
        ];
    }

    public static function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    public static function base64UrlDecode(string $value): string
    {
        $remainder = strlen($value) % 4;

        if ($remainder > 0) {
            $value .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($value, '-_', '+/'), true);

        if ($decoded === false) {
            throw new RuntimeException('Valor Base64URL inválido.');
        }

        return $decoded;
    }
}
