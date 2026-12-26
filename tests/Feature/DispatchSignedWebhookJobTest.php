<?php

namespace Tests\Feature;

use App\Enums\ActionStatus;
use App\Jobs\DispatchSignedWebhookJob;
use App\Models\ActionRequest;
use App\Models\Agent;
use App\Services\AuditLogger;
use App\Services\CallbackUrlGuard;
use App\Services\WebhookSigner;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DispatchSignedWebhookJobTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_successful_callback_marks_action_as_delivered_and_signs_payload(): void
    {
        Http::preventStrayRequests();
        Http::fake(['https://example.com/*' => Http::response(['ok' => true], 200)]);

        $agent = Agent::factory()->create(['webhook_secret' => 'super-secret']);
        $actionRequest = ActionRequest::factory()->create([
            'agent_id' => $agent->id,
            'status' => ActionStatus::Approved,
        ]);

        (new DispatchSignedWebhookJob($actionRequest))->handle(
            app(WebhookSigner::class),
            app(AuditLogger::class),
            app(CallbackUrlGuard::class),
        );

        $this->assertDatabaseHas('action_requests', [
            'id' => $actionRequest->id,
            'status' => ActionStatus::Delivered->value,
        ]);

        Http::assertSent(function ($request) {
            $timestamp = (int) $request->header('X-Guardrail-Timestamp')[0];
            $signature = $request->header('X-Guardrail-Signature')[0];

            return app(WebhookSigner::class)->isValid(
                $request->body(),
                'super-secret',
                $timestamp,
                $signature,
            );
        });
    }

    public function test_exhausted_failures_move_action_to_dead_letter_queue(): void
    {
        $actionRequest = ActionRequest::factory()->create([
            'status' => ActionStatus::Approved,
        ]);

        (new DispatchSignedWebhookJob($actionRequest))->failed(new \RuntimeException('timeout'));

        $this->assertDatabaseHas('action_requests', [
            'id' => $actionRequest->id,
            'status' => ActionStatus::FailedDlq->value,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action_request_id' => $actionRequest->id,
            'event' => 'webhook.failed_dlq',
        ]);
    }

    public function test_does_not_post_when_callback_url_is_no_longer_safe(): void
    {
        Http::preventStrayRequests();

        $actionRequest = ActionRequest::factory()->create([
            'status' => ActionStatus::Approved,
            'callback_url' => 'not-a-url',
        ]);

        DispatchSignedWebhookJob::dispatch($actionRequest);

        Http::assertNothingSent();
        $this->assertDatabaseHas('webhook_deliveries', [
            'action_request_id' => $actionRequest->id,
        ]);
        $this->assertDatabaseHas('action_requests', [
            'id' => $actionRequest->id,
            'status' => ActionStatus::FailedDlq->value,
        ]);
    }

    public function test_redirect_response_does_not_mark_action_as_delivered(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://example.com/*' => Http::response('', 302, ['Location' => 'http://127.0.0.1/internal']),
        ]);

        $actionRequest = ActionRequest::factory()->create([
            'status' => ActionStatus::Approved,
        ]);

        DispatchSignedWebhookJob::dispatch($actionRequest);

        $this->assertDatabaseHas('action_requests', [
            'id' => $actionRequest->id,
            'status' => ActionStatus::FailedDlq->value,
        ]);
        Http::assertSent(fn ($request) => $request->url() === 'https://example.com/callback');
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '127.0.0.1'));
    }
}
