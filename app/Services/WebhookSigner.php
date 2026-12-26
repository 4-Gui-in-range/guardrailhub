<?php

namespace App\Services;

class WebhookSigner
{
    public function sign(string $payload, string $secret, int $timestamp): string
    {
        return hash_hmac('sha256', $timestamp.'.'.$payload, $secret);
    }

    public function isValid(string $payload, string $secret, int $timestamp, string $signature, ?int $now = null): bool
    {
        $now ??= time();
        $tolerance = (int) config('guardrail.webhook.tolerance_seconds');

        if (abs($now - $timestamp) > $tolerance) {
            return false;
        }

        return hash_equals($this->sign($payload, $secret, $timestamp), $signature);
    }
}
