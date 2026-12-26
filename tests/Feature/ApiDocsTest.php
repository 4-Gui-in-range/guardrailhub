<?php

namespace Tests\Feature;

use App\Support\OpenApiSpecificationCache;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ApiDocsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::forget(OpenApiSpecificationCache::CACHE_KEY);
    }

    public function test_docs_page_is_available(): void
    {
        $this->get('/docs/api')->assertOk();
    }

    public function test_openapi_document_lists_the_gateway_and_action_endpoints(): void
    {
        $response = $this->getJson('/docs/api.json');

        $response->assertOk()
            ->assertJsonPath('openapi', '3.1.2')
            ->assertJsonPath('paths./v1/actions.post.operationId', fn ($value) => is_string($value) && $value !== '')
            ->assertJsonStructure([
                'paths' => [
                    '/v1/actions',
                    '/v1/gateway/chat',
                    '/v1/tenants/{tenant}/usage',
                ],
            ]);

        $this->assertIsArray(app(OpenApiSpecificationCache::class)->get());
    }

    public function test_openapi_document_is_served_from_cache_on_the_next_request(): void
    {
        app(OpenApiSpecificationCache::class)->put([
            'openapi' => '3.1.2',
            'info' => ['title' => 'Cached GuardrailHub'],
            'paths' => [],
        ]);

        $this->getJson('/docs/api.json')
            ->assertOk()
            ->assertJsonPath('info.title', 'Cached GuardrailHub');
    }

    public function test_docs_page_is_served_from_cached_specification(): void
    {
        app(OpenApiSpecificationCache::class)->put([
            'openapi' => '3.1.2',
            'info' => ['title' => 'Cached GuardrailHub', 'version' => '1.0.0'],
            'paths' => [],
        ]);

        $this->get('/docs/api')
            ->assertOk()
            ->assertSee('Cached GuardrailHub', false);
    }

    public function test_stale_fingerprint_regenerates_the_openapi_document(): void
    {
        Cache::forever(OpenApiSpecificationCache::CACHE_KEY, [
            'fingerprint' => 'stale-fingerprint',
            'spec' => [
                'openapi' => '3.1.2',
                'info' => ['title' => 'Stale GuardrailHub'],
                'paths' => [],
            ],
        ]);

        $this->getJson('/docs/api.json')
            ->assertOk()
            ->assertJsonPath('paths./v1/gateway/chat.post.operationId', fn ($value) => is_string($value) && $value !== '');
    }

    public function test_cache_openapi_command_warms_the_specification(): void
    {
        $this->artisan('guardrail:cache-openapi')
            ->assertSuccessful();

        $this->assertIsArray(app(OpenApiSpecificationCache::class)->get());
    }
}
