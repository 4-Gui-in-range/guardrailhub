<?php

namespace App\Services;

use Illuminate\Support\Facades\Redis;

class PiiScrubber
{
    /**
     * @var array<string, string>
     */
    private const PATTERNS = [
        'EMAIL' => '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i',
        'CNPJ' => '/\b\d{2}\.?\d{3}\.?\d{3}\/?\d{4}-?\d{2}\b/',
        'CPF' => '/\b\d{3}\.?\d{3}\.?\d{3}-?\d{2}\b/',
        'CARD' => '/\b(?:\d[ \-]*?){13,19}\b/',
        'PHONE' => '/(?:\+55\s?)?(?:\(?\d{2}\)?\s?)(?:9\d{4}|\d{4})-?\d{4}\b/',
    ];

    /**
     * @return array{text: string, count: int}
     */
    public function scrub(string $text, string $requestId): array
    {
        $map = $this->map($requestId);
        $nextIndex = count($map);
        $redactedCount = 0;

        foreach (self::PATTERNS as $type => $pattern) {
            $text = (string) preg_replace_callback($pattern, function (array $matches) use ($type, &$map, &$nextIndex, &$redactedCount) {
                $nextIndex++;
                $redactedCount++;
                $token = '['.$type.'_'.$nextIndex.']';
                $map[$token] = $matches[0];

                return $token;
            }, $text);
        }

        $this->store($requestId, $map);

        return ['text' => $text, 'count' => $redactedCount];
    }

    public function restore(string $text, string $requestId): string
    {
        $map = $this->map($requestId);

        if ($map === []) {
            return $text;
        }

        return strtr($text, $map);
    }

    /**
     * @return array<string, string>
     */
    private function map(string $requestId): array
    {
        $payload = Redis::get($this->key($requestId));

        if (! is_string($payload) || $payload === '') {
            return [];
        }

        $decoded = json_decode($payload, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param  array<string, string>  $map
     */
    private function store(string $requestId, array $map): void
    {
        Redis::setex(
            $this->key($requestId),
            (int) config('guardrail.gateway.pii_ttl_seconds'),
            json_encode($map, JSON_UNESCAPED_UNICODE),
        );
    }

    private function key(string $requestId): string
    {
        return 'pii_map:'.$requestId;
    }
}
