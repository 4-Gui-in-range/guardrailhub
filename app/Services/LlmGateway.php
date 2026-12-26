<?php

namespace App\Services;

use App\Enums\LlmProvider;
use App\Models\ProviderConfig;
use App\Support\GatewayCompletion;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class LlmGateway
{
    /**
     * @param  list<array{role: string, content: string}>  $messages
     */
    public function complete(ProviderConfig $config, array $messages, string $requestId, int $piiRedactedCount, bool $fallbackTriggered): GatewayCompletion
    {
        $startedAt = hrtime(true);

        $payload = match ($config->provider) {
            LlmProvider::Fake => $this->completeFake($config, $messages),
            LlmProvider::OpenAi => $this->completeOpenAi($config, $messages),
            LlmProvider::Anthropic => $this->completeAnthropic($config, $messages),
            LlmProvider::Gemini => $this->completeGemini($config, $messages),
        };

        $latencyMs = (int) ((hrtime(true) - $startedAt) / 1_000_000);

        return new GatewayCompletion(
            provider: $config->provider,
            model: $config->model,
            content: $payload['content'],
            inputTokens: $payload['input_tokens'],
            outputTokens: $payload['output_tokens'],
            estimatedCostCents: $this->estimateCost($config, $payload['input_tokens'], $payload['output_tokens']),
            latencyMs: $latencyMs,
            piiRedactedCount: $piiRedactedCount,
            fallbackTriggered: $fallbackTriggered,
            requestId: $requestId,
        );
    }

    /**
     * @param  list<array{role: string, content: string}>  $messages
     * @return array{content: string, input_tokens: int, output_tokens: int}
     */
    private function completeFake(ProviderConfig $config, array $messages): array
    {
        $lastUserMessage = '';

        foreach (array_reverse($messages) as $message) {
            if ($message['role'] === 'user') {
                $lastUserMessage = $message['content'];
                break;
            }
        }

        $content = 'Resposta simulada: '.$lastUserMessage;

        return [
            'content' => $content,
            'input_tokens' => $this->estimateTokens(implode(' ', array_column($messages, 'content'))),
            'output_tokens' => $this->estimateTokens($content),
        ];
    }

    /**
     * @param  list<array{role: string, content: string}>  $messages
     * @return array{content: string, input_tokens: int, output_tokens: int}
     */
    private function completeOpenAi(ProviderConfig $config, array $messages): array
    {
        $response = $this->http($config)
            ->withToken((string) config('guardrail.gateway.openai_api_key'))
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => $config->model,
                'messages' => $messages,
            ])
            ->throw();

        return [
            'content' => (string) $response->json('choices.0.message.content'),
            'input_tokens' => (int) $response->json('usage.prompt_tokens'),
            'output_tokens' => (int) $response->json('usage.completion_tokens'),
        ];
    }

    /**
     * @param  list<array{role: string, content: string}>  $messages
     * @return array{content: string, input_tokens: int, output_tokens: int}
     */
    private function completeAnthropic(ProviderConfig $config, array $messages): array
    {
        $system = [];
        $chatMessages = [];

        foreach ($messages as $message) {
            if ($message['role'] === 'system') {
                $system[] = $message['content'];

                continue;
            }

            $chatMessages[] = $message;
        }

        $payload = [
            'model' => $config->model,
            'max_tokens' => 1024,
            'messages' => $chatMessages,
        ];

        if ($system !== []) {
            $payload['system'] = implode("\n\n", $system);
        }

        $response = $this->http($config)
            ->withHeaders([
                'x-api-key' => (string) config('guardrail.gateway.anthropic_api_key'),
                'anthropic-version' => '2023-06-01',
            ])
            ->post('https://api.anthropic.com/v1/messages', $payload)
            ->throw();

        return [
            'content' => (string) $response->json('content.0.text'),
            'input_tokens' => (int) $response->json('usage.input_tokens'),
            'output_tokens' => (int) $response->json('usage.output_tokens'),
        ];
    }

    /**
     * @param  list<array{role: string, content: string}>  $messages
     * @return array{content: string, input_tokens: int, output_tokens: int}
     */
    private function completeGemini(ProviderConfig $config, array $messages): array
    {
        $contents = [];
        $systemParts = [];

        foreach ($messages as $message) {
            if ($message['role'] === 'system') {
                $systemParts[] = ['text' => $message['content']];

                continue;
            }

            $contents[] = [
                'role' => $message['role'] === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $message['content']]],
            ];
        }

        $payload = ['contents' => $contents];

        if ($systemParts !== []) {
            $payload['systemInstruction'] = ['parts' => $systemParts];
        }

        $response = $this->http($config)
            ->post(
                'https://generativelanguage.googleapis.com/v1beta/models/'.$config->model.':generateContent?key='.config('guardrail.gateway.gemini_api_key'),
                $payload,
            )
            ->throw();

        $content = (string) $response->json('candidates.0.content.parts.0.text');

        return [
            'content' => $content,
            'input_tokens' => (int) $response->json('usageMetadata.promptTokenCount', $this->estimateTokens(implode(' ', array_column($messages, 'content')))),
            'output_tokens' => (int) $response->json('usageMetadata.candidatesTokenCount', $this->estimateTokens($content)),
        ];
    }

    private function http(ProviderConfig $config): PendingRequest
    {
        $apiKey = match ($config->provider) {
            LlmProvider::OpenAi => config('guardrail.gateway.openai_api_key'),
            LlmProvider::Anthropic => config('guardrail.gateway.anthropic_api_key'),
            LlmProvider::Gemini => config('guardrail.gateway.gemini_api_key'),
            LlmProvider::Fake => 'fake',
        };

        if (! is_string($apiKey) || $apiKey === '') {
            throw new RuntimeException('Provedor sem chave de API configurada.');
        }

        $timeoutSeconds = max(1, (int) ceil($config->timeout_ms / 1000));

        return Http::connectTimeout(3)->timeout($timeoutSeconds)->acceptJson();
    }

    private function estimateCost(ProviderConfig $config, int $inputTokens, int $outputTokens): int
    {
        $prices = config('guardrail.gateway.prices.'.$config->provider->value, [
            'input_cents_per_1k' => 1,
            'output_cents_per_1k' => 1,
        ]);

        $cost = (($inputTokens / 1000) * $prices['input_cents_per_1k'])
            + (($outputTokens / 1000) * $prices['output_cents_per_1k']);

        return max(1, (int) ceil($cost));
    }

    private function estimateTokens(string $text): int
    {
        return max(1, (int) ceil(mb_strlen($text) / 4));
    }

    public function shouldFallback(ConnectionException|RequestException|RuntimeException $exception): bool
    {
        if ($exception instanceof RequestException) {
            $status = $exception->response->status();

            return $status === 429 || $status >= 500;
        }

        return true;
    }
}
