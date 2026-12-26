<?php

namespace Tests\Feature;

use App\Services\PiiScrubber;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class PiiScrubberTest extends TestCase
{
    public function test_replaces_sensitive_values_with_reversible_tokens(): void
    {
        Redis::connection()->flushdb();

        $scrubber = new PiiScrubber;
        $original = 'CPF 529.982.247-25, CNPJ 04.252.011/0001-10, email ana@empresa.com, cartao 4111 1111 1111 1111 e telefone (11) 98888-7777.';

        $result = $scrubber->scrub($original, 'req-1');

        $this->assertSame(5, $result['count']);
        $this->assertStringNotContainsString('529.982.247-25', $result['text']);
        $this->assertStringNotContainsString('04.252.011/0001-10', $result['text']);
        $this->assertStringNotContainsString('ana@empresa.com', $result['text']);
        $this->assertStringNotContainsString('4111 1111 1111 1111', $result['text']);
        $this->assertStringNotContainsString('(11) 98888-7777', $result['text']);
        $this->assertSame($original, $scrubber->restore($result['text'], 'req-1'));
    }

    public function test_counts_only_the_values_redacted_in_the_current_message(): void
    {
        Redis::connection()->flushdb();

        $scrubber = new PiiScrubber;
        $first = $scrubber->scrub('CPF 529.982.247-25', 'req-2');
        $second = $scrubber->scrub('email ana@empresa.com', 'req-2');

        $this->assertSame(1, $first['count']);
        $this->assertSame(1, $second['count']);
        $this->assertStringContainsString('[EMAIL_2]', $second['text']);
    }
}
