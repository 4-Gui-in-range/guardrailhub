<?php

namespace Tests\Feature;

use App\Models\ActionRequest;
use App\Models\PushSubscription;
use App\Models\User;
use App\Notifications\ActionPendingApprovalNotification;
use App\Support\VapidKeys;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class PushSubscriptionTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->postJson(route('panel.push-subscriptions.store'), $this->payload())
            ->assertUnauthorized();
    }

    public function test_returns_403_when_user_is_not_an_approver(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('panel.push-subscriptions.store'), $this->payload())
            ->assertForbidden();
    }

    public function test_returns_404_when_webpush_is_disabled(): void
    {
        $this->actingAs(User::factory()->approver()->create())
            ->postJson(route('panel.push-subscriptions.store'), $this->payload())
            ->assertNotFound();
    }

    public function test_returns_422_when_endpoint_is_missing(): void
    {
        config(['guardrail.notifications.webpush_enabled' => true]);

        $this->actingAs(User::factory()->approver()->create())
            ->postJson(route('panel.push-subscriptions.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['endpoint'])
            ->assertJsonPath('errors.endpoint.0', 'O endpoint da inscrição WebPush é obrigatório.');
    }

    public function test_returns_422_when_endpoint_is_not_https(): void
    {
        config(['guardrail.notifications.webpush_enabled' => true]);

        $payload = $this->payload();
        $payload['endpoint'] = 'http://example.com/push/browser';

        $this->actingAs(User::factory()->approver()->create())
            ->postJson(route('panel.push-subscriptions.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonPath('errors.endpoint.0', 'A URL precisa usar HTTPS.');
    }

    public function test_returns_422_when_endpoint_points_to_a_private_address(): void
    {
        config(['guardrail.notifications.webpush_enabled' => true]);

        $payload = $this->payload();
        $payload['endpoint'] = 'https://127.0.0.1/send/browser';

        $this->actingAs(User::factory()->approver()->create())
            ->postJson(route('panel.push-subscriptions.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonPath('errors.endpoint.0', 'A URL não pode apontar para um endereço interno.');
    }

    public function test_returns_422_when_endpoint_uses_a_decimal_loopback_address(): void
    {
        config(['guardrail.notifications.webpush_enabled' => true]);

        $payload = $this->payload();
        $payload['endpoint'] = 'https://2130706433/send/browser';

        $this->actingAs(User::factory()->approver()->create())
            ->postJson(route('panel.push-subscriptions.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonPath('errors.endpoint.0', 'A URL não pode apontar para um endereço interno.');
    }

    public function test_returns_422_when_endpoint_host_does_not_resolve(): void
    {
        config(['guardrail.notifications.webpush_enabled' => true]);

        $payload = $this->payload();
        $payload['endpoint'] = 'https://no-such-host.invalid/send/browser';

        $this->actingAs(User::factory()->approver()->create())
            ->postJson(route('panel.push-subscriptions.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonPath('errors.endpoint.0', 'A URL não pode apontar para um endereço interno.');
    }

    public function test_approver_can_store_a_webpush_subscription(): void
    {
        config(['guardrail.notifications.webpush_enabled' => true]);

        $approver = User::factory()->approver()->create();
        $payload = $this->payload();

        $this->actingAs($approver)
            ->postJson(route('panel.push-subscriptions.store'), $payload)
            ->assertOk()
            ->assertJsonPath('status', 'subscribed');

        $this->assertDatabaseHas('push_subscriptions', [
            'user_id' => $approver->id,
            'endpoint' => $payload['endpoint'],
            'endpoint_hash' => PushSubscription::hashEndpoint($payload['endpoint']),
        ]);
    }

    public function test_panel_shows_unread_approval_notification(): void
    {
        $approver = User::factory()->approver()->create();
        $approver->notify(new ActionPendingApprovalNotification(
            ActionRequest::factory()->pending()->create(),
        ));

        $this->actingAs($approver)
            ->get(route('panel.actions.index'))
            ->assertOk()
            ->assertSee('Avisos')
            ->assertSee('aguarda aprovação')
            ->assertSee('<meta name="webpush-enabled" content="0">', false)
            ->assertDontSee('Ativar alertas');
    }

    public function test_panel_exposes_webpush_when_the_flag_is_enabled(): void
    {
        config(['guardrail.notifications.webpush_enabled' => true]);

        $this->actingAs(User::factory()->approver()->create())
            ->get(route('panel.actions.index'))
            ->assertOk()
            ->assertSee('<meta name="webpush-enabled" content="1">', false)
            ->assertDontSee('Ativar alertas');
    }

    /**
     * @return array{endpoint: string, keys: array{p256dh: string, auth: string}}
     */
    private function payload(): array
    {
        $keys = VapidKeys::generate();

        return [
            'endpoint' => 'https://example.com/push/browser',
            'keys' => [
                'p256dh' => $keys['public_key'],
                'auth' => VapidKeys::base64UrlEncode(random_bytes(16)),
            ],
        ];
    }
}
