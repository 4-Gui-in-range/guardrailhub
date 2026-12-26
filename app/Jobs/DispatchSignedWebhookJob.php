<?php

namespace App\Jobs;

use App\Enums\ActionStatus;
use App\Enums\ActorType;
use App\Models\ActionRequest;
use App\Services\AuditLogger;
use App\Services\CallbackUrlGuard;
use App\Services\WebhookSigner;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Throwable;

class DispatchSignedWebhookJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    public int $uniqueFor = 120;

    public function __construct(public ActionRequest $actionRequest) {}

    public function uniqueId(): string
    {
        return (string) $this->actionRequest->id;
    }

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return config('guardrail.webhook.backoff_seconds');
    }

    public function handle(WebhookSigner $signer, AuditLogger $auditLogger, CallbackUrlGuard $callbackUrlGuard): void
    {
        $actionRequest = $this->actionRequest->fresh(['agent']);

        if ($actionRequest === null || ! $actionRequest->status->canDispatchWebhook()) {
            return;
        }

        $delivery = $actionRequest->webhookDeliveries()
            ->whereNull('delivered_at')
            ->latest('id')
            ->first()
            ?? $actionRequest->webhookDeliveries()->create(['attempts' => 0]);

        try {
            $callbackUrlGuard->assertSafe($actionRequest->callback_url);
        } catch (ValidationException $exception) {
            $delivery->update(['last_error' => $exception->getMessage()]);
            $this->fail($exception);

            return;
        }

        $payload = json_encode([
            'id' => $actionRequest->id,
            'action_type' => $actionRequest->action_type,
            'status' => $actionRequest->status->value,
            'payload' => $actionRequest->payload_json,
            'idempotency_key' => $actionRequest->idempotency_key,
        ], JSON_THROW_ON_ERROR);

        $timestamp = time();
        $signature = $signer->sign($payload, $actionRequest->agent->webhook_secret, $timestamp);

        try {
            $response = Http::connectTimeout((int) config('guardrail.webhook.connect_timeout_seconds'))
                ->timeout((int) config('guardrail.webhook.timeout_seconds'))
                ->withoutRedirecting()
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                    config('guardrail.webhook.timestamp_header') => (string) $timestamp,
                    config('guardrail.webhook.signature_header') => $signature,
                    'Idempotency-Key' => $actionRequest->idempotency_key,
                ])
                ->withBody($payload, 'application/json')
                ->post($actionRequest->callback_url);
        } catch (ConnectionException $exception) {
            $delivery->update([
                'attempts' => $delivery->attempts + 1,
                'last_error' => $exception->getMessage(),
            ]);

            throw $exception;
        }

        $delivery->update([
            'attempts' => $delivery->attempts + 1,
            'http_status' => $response->status(),
            'response_body' => mb_substr($response->body(), 0, 2000),
        ]);

        if ($response->successful()) {
            $delivery->update(['delivered_at' => now(), 'last_error' => null]);
            $actionRequest->update(['status' => ActionStatus::Delivered]);

            $auditLogger->record(
                $actionRequest->fresh(),
                ActorType::System,
                null,
                'webhook.delivered',
                $auditLogger->snapshot($actionRequest->fresh()),
            );

            return;
        }

        $delivery->update(['last_error' => 'HTTP '.$response->status()]);

        if ($response->serverError() || $response->status() === 429) {
            $response->throw();
        }

        $this->fail(new \RuntimeException('Callback rejected with HTTP '.$response->status()));
    }

    public function failed(?Throwable $exception): void
    {
        $actionRequest = $this->actionRequest->fresh();

        if ($actionRequest === null || $actionRequest->status === ActionStatus::Delivered) {
            return;
        }

        $actionRequest->update(['status' => ActionStatus::FailedDlq]);

        app(AuditLogger::class)->record(
            $actionRequest,
            ActorType::System,
            null,
            'webhook.failed_dlq',
            app(AuditLogger::class)->snapshot($actionRequest->fresh()),
        );
    }
}
