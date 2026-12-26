<?php

namespace Tests\Unit;

use App\Services\WebhookSigner;
use PHPUnit\Framework\TestCase;

class WebhookSignerTest extends TestCase
{
    public function test_signature_matches_hmac_of_timestamp_and_payload(): void
    {
        $signer = new WebhookSigner;
        $payload = '{"id":1}';
        $timestamp = 1_700_000_000;
        $secret = 'secret';

        $signature = $signer->sign($payload, $secret, $timestamp);

        $this->assertSame(hash_hmac('sha256', $timestamp.'.'.$payload, $secret), $signature);
    }
}
