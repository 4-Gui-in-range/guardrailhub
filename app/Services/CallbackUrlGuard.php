<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class CallbackUrlGuard
{
    public function assertSafe(string $url): void
    {
        $this->assertAllowedUrl(
            $url,
            'callback_url',
            'A URL de callback é inválida.',
            'A URL de callback deve usar HTTPS.',
            'A URL de callback não pode apontar para um endereço interno.',
            allowHttp: (bool) config('guardrail.callback.allow_http') || app()->environment('local', 'testing'),
            blockPrivateAlways: app()->isProduction(),
        );
    }

    public function assertPublicHttps(string $url, string $field = 'endpoint'): void
    {
        $this->assertAllowedUrl(
            $url,
            $field,
            'A URL precisa ser HTTPS e pública.',
            'A URL precisa usar HTTPS.',
            'A URL não pode apontar para um endereço interno.',
            allowHttp: false,
            blockPrivateAlways: true,
        );
    }

    private function assertAllowedUrl(
        string $url,
        string $field,
        string $invalidMessage,
        string $httpsMessage,
        string $internalMessage,
        bool $allowHttp,
        bool $blockPrivateAlways,
    ): void {
        $parts = parse_url($url);

        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            throw ValidationException::withMessages([
                $field => $invalidMessage,
            ]);
        }

        $scheme = strtolower($parts['scheme']);

        if ($scheme !== 'https' && ! ($allowHttp && $scheme === 'http')) {
            throw ValidationException::withMessages([
                $field => $httpsMessage,
            ]);
        }

        $host = strtolower(trim($parts['host'], '[]'));

        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true) && $blockPrivateAlways) {
            throw ValidationException::withMessages([
                $field => $internalMessage,
            ]);
        }

        $ips = $this->resolveIps($host);

        if ($blockPrivateAlways && $ips === []) {
            throw ValidationException::withMessages([
                $field => $internalMessage,
            ]);
        }

        foreach ($ips as $ip) {
            if ($this->isPrivateIp($ip) && $blockPrivateAlways) {
                throw ValidationException::withMessages([
                    $field => $internalMessage,
                ]);
            }
        }
    }

    /**
     * @return list<string>
     */
    private function resolveIps(string $host): array
    {
        $literal = $this->ipLiteral($host);

        if ($literal !== null) {
            return [$literal];
        }

        try {
            $records = dns_get_record($host, DNS_A + DNS_AAAA) ?: [];
        } catch (\Throwable) {
            return [];
        }

        $ips = [];

        foreach ($records as $record) {
            if (isset($record['ip'])) {
                $ips[] = $record['ip'];
            }

            if (isset($record['ipv6'])) {
                $ips[] = $record['ipv6'];
            }
        }

        return $ips;
    }

    private function ipLiteral(string $host): ?string
    {
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return $host;
        }

        return $this->parseIpv4Literal($host);
    }

    private function parseIpv4Literal(string $host): ?string
    {
        if (ctype_digit($host)) {
            if (strlen($host) > 10) {
                return null;
            }

            $value = (int) $host;

            if ($value < 0 || $value > 4294967295) {
                return null;
            }

            return long2ip($value);
        }

        if (preg_match('/^\d+(?:\.\d+){1,3}$/', $host) !== 1) {
            return null;
        }

        $parts = array_map(intval(...), explode('.', $host));
        $count = count($parts);

        if ($count === 4) {
            foreach ($parts as $part) {
                if ($part > 255) {
                    return null;
                }
            }

            return implode('.', $parts);
        }

        if ($count === 2) {
            if ($parts[0] > 255 || $parts[1] > 16777215) {
                return null;
            }

            return long2ip(($parts[0] << 24) | $parts[1]);
        }

        if ($count === 3) {
            if ($parts[0] > 255 || $parts[1] > 255 || $parts[2] > 65535) {
                return null;
            }

            return long2ip(($parts[0] << 24) | ($parts[1] << 16) | $parts[2]);
        }

        return null;
    }

    private function isPrivateIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) === false;
    }
}
