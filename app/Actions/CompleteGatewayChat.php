<?php

namespace App\Actions;

use App\Jobs\RecordGatewayUsageJob;
use App\Models\ProviderConfig;
use App\Models\Tenant;
use App\Services\LlmGateway;
use App\Services\PiiScrubber;
use App\Services\ProviderCircuitBreaker;
use App\Services\TenantUsageLimiter;
use App\Support\GatewayCompletion;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CompleteGatewayChat
{
    public function __construct(
        private TenantUsageLimiter $tenantUsageLimiter,
        private PiiScrubber $piiScrubber,
        private ProviderCircuitBreaker $circuitBreaker,
        private LlmGateway $llmGateway,
    ) {}

    /**
     * @param  list<array{role: string, content: string}>  $messages
     */
    public function handle(Tenant $tenant, array $messages): GatewayCompletion
    {
        $this->tenantUsageLimiter->assertAllowed($tenant);
        $settled = false;

        try {
            $requestId = (string) Str::uuid();
            $piiRedactedCount = 0;
            $scrubbedMessages = [];

            foreach ($messages as $message) {
                $scrubbed = $this->piiScrubber->scrub($message['content'], $requestId);
                $piiRedactedCount += $scrubbed['count'];
                $scrubbedMessages[] = [
                    'role' => $message['role'],
                    'content' => $scrubbed['text'],
                ];
            }

            $providers = $tenant->providerConfigs()->get();

            if ($providers->isEmpty()) {
                throw new HttpException(503, 'Nenhum provedor configurado para este tenant.');
            }

            $completion = $this->attemptProviders($tenant, $providers->all(), $scrubbedMessages, $requestId, $piiRedactedCount);
            $completion = new GatewayCompletion(
                provider: $completion->provider,
                model: $completion->model,
                content: $this->piiScrubber->restore($completion->content, $requestId),
                inputTokens: $completion->inputTokens,
                outputTokens: $completion->outputTokens,
                estimatedCostCents: $completion->estimatedCostCents,
                latencyMs: $completion->latencyMs,
                piiRedactedCount: $completion->piiRedactedCount,
                fallbackTriggered: $completion->fallbackTriggered,
                requestId: $completion->requestId,
            );

            $this->tenantUsageLimiter->settleReservedSpend($tenant, $completion->estimatedCostCents);
            $settled = true;

            RecordGatewayUsageJob::dispatch(
                $tenant->id,
                $completion->provider->value,
                $completion->model,
                $completion->inputTokens,
                $completion->outputTokens,
                $completion->estimatedCostCents,
                $completion->latencyMs,
                $completion->piiRedactedCount,
                $completion->fallbackTriggered,
            );

            return $completion;
        } catch (\Throwable $exception) {
            if (! $settled) {
                $this->tenantUsageLimiter->releaseReservation($tenant);
            }

            throw $exception;
        }
    }

    /**
     * @param  list<ProviderConfig>  $providers
     * @param  list<array{role: string, content: string}>  $messages
     */
    private function attemptProviders(Tenant $tenant, array $providers, array $messages, string $requestId, int $piiRedactedCount): GatewayCompletion
    {
        $lastException = null;

        foreach ($providers as $index => $provider) {
            $isFallback = $index > 0;

            if (! $isFallback && $this->circuitBreaker->isOpen($tenant, $provider->provider) && count($providers) > 1) {
                continue;
            }

            try {
                $completion = $this->llmGateway->complete($provider, $messages, $requestId, $piiRedactedCount, $isFallback);
                $this->circuitBreaker->recordSuccess($tenant, $provider->provider);

                return $completion;
            } catch (ConnectionException|RequestException|RuntimeException $exception) {
                $lastException = $exception;
                $this->circuitBreaker->recordFailure($tenant, $provider->provider);

                if (! $this->llmGateway->shouldFallback($exception) || $index === array_key_last($providers)) {
                    break;
                }
            }
        }

        throw new HttpException(502, 'Nenhum provedor de IA respondeu.', $lastException);
    }
}
