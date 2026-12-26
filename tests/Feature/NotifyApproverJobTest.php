<?php

namespace Tests\Feature;

use App\Jobs\NotifyApproverJob;
use App\Models\ActionRequest;
use App\Models\PushSubscription;
use App\Models\User;
use App\Notifications\ActionPendingApprovalNotification;
use App\Support\VapidKeys;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotifyApproverJobTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_notifies_approvers_in_the_database_when_chat_webhooks_are_empty(): void
    {
        Notification::fake();

        $approver = User::factory()->approver()->create();
        User::factory()->create();
        $actionRequest = ActionRequest::factory()->pending()->create();

        (new NotifyApproverJob($actionRequest))->handle();

        Notification::assertSentTo($approver, ActionPendingApprovalNotification::class);
        Notification::assertCount(1);
    }

    public function test_persists_database_notification_for_the_approver(): void
    {
        $approver = User::factory()->approver()->create();
        $actionRequest = ActionRequest::factory()->pending()->create();

        (new NotifyApproverJob($actionRequest))->handle();

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $approver->id,
            'notifiable_type' => User::class,
            'type' => ActionPendingApprovalNotification::class,
        ]);
    }

    public function test_sends_webpush_when_the_approver_has_a_subscription(): void
    {
        Http::preventStrayRequests();
        $keys = VapidKeys::generate();
        config([
            'guardrail.notifications.webpush_enabled' => true,
            'guardrail.notifications.vapid.public_key' => $keys['public_key'],
            'guardrail.notifications.vapid.private_key' => $keys['private_key'],
        ]);

        $approver = User::factory()->approver()->create();
        $subscription = PushSubscription::factory()->create([
            'user_id' => $approver->id,
            'endpoint' => 'https://example.com/push/approver',
            'endpoint_hash' => PushSubscription::hashEndpoint('https://example.com/push/approver'),
        ]);
        $actionRequest = ActionRequest::factory()->pending()->create();

        Http::fake([
            'https://example.com/*' => Http::response('', 201),
        ]);

        (new NotifyApproverJob($actionRequest))->handle();

        Http::assertSent(function ($request) use ($subscription) {
            return $request->url() === $subscription->endpoint
                && str_starts_with((string) $request->header('Authorization')[0], 'vapid t=')
                && $request->header('Content-Encoding')[0] === 'aes128gcm';
        });
    }

    public function test_does_not_send_webpush_when_the_flag_is_disabled(): void
    {
        Http::preventStrayRequests();
        $keys = VapidKeys::generate();
        config([
            'guardrail.notifications.webpush_enabled' => false,
            'guardrail.notifications.vapid.public_key' => $keys['public_key'],
            'guardrail.notifications.vapid.private_key' => $keys['private_key'],
        ]);

        $approver = User::factory()->approver()->create();
        PushSubscription::factory()->create([
            'user_id' => $approver->id,
            'endpoint' => 'https://example.com/push/approver',
            'endpoint_hash' => PushSubscription::hashEndpoint('https://example.com/push/approver'),
        ]);
        $actionRequest = ActionRequest::factory()->pending()->create();

        Http::fake([
            'https://example.com/*' => Http::response('', 201),
        ]);

        (new NotifyApproverJob($actionRequest))->handle();

        Http::assertNothingSent();
    }

    public function test_sends_slack_and_discord_when_webhook_urls_are_configured(): void
    {
        Http::preventStrayRequests();
        config([
            'guardrail.notifications.slack_webhook_url' => 'https://hooks.slack.test/guardrail',
            'guardrail.notifications.discord_webhook_url' => 'https://discord.test/api/webhooks/guardrail',
        ]);

        User::factory()->approver()->create();
        $actionRequest = ActionRequest::factory()->pending()->create();

        Http::fake([
            'https://hooks.slack.test/*' => Http::response(['ok' => true], 200),
            'https://discord.test/*' => Http::response(['ok' => true], 200),
        ]);

        (new NotifyApproverJob($actionRequest))->handle();

        Http::assertSent(fn ($request) => $request->url() === 'https://hooks.slack.test/guardrail');
        Http::assertSent(fn ($request) => $request->url() === 'https://discord.test/api/webhooks/guardrail');
    }
}
