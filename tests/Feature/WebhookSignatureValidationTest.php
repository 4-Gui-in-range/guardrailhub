<?php

namespace Tests\Feature;

use App\Services\WebhookSigner;
use Tests\TestCase;

class WebhookSignatureValidationTest extends TestCase
{
    public function test_accepts_signature_inside_the_tolerance_window(): void
    {
        $this->freezeTime();

        $signer = app(WebhookSigner::class);
        $payload = '{"id":1}';
        $timestamp = now()->timestamp;
        $signature = $signer->sign($payload, 'secret', $timestamp);

        $this->assertTrue($signer->isValid($payload, 'secret', $timestamp, $signature));
    }

    public function test_rejects_signature_when_timestamp_is_outside_the_tolerance_window(): void
    {
        $this->freezeTime();
        config(['guardrail.webhook.tolerance_seconds' => 300]);

        $signer = app(WebhookSigner::class);
        $payload = '{"id":1}';
        $timestamp = now()->subSeconds(301)->timestamp;
        $signature = $signer->sign($payload, 'secret', $timestamp);

        $this->assertFalse($signer->isValid($payload, 'secret', $timestamp, $signature));
    }

    public function test_rejects_signature_when_payload_does_not_match(): void
    {
        $this->freezeTime();

        $signer = app(WebhookSigner::class);
        $timestamp = now()->timestamp;
        $signature = $signer->sign('{"id":1}', 'secret', $timestamp);

        $this->assertFalse($signer->isValid('{"id":2}', 'secret', $timestamp, $signature));
    }
}
