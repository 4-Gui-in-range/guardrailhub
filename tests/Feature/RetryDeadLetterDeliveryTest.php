<?php

namespace Tests\Feature;

use App\Enums\ActionStatus;
use App\Models\ActionRequest;
use App\Models\User;
use App\Models\WebhookDelivery;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RetryDeadLetterDeliveryTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_approver_can_retry_dead_letter_delivery(): void
    {
        Http::preventStrayRequests();
        Http::fake(['https://example.com/*' => Http::response(['ok' => true], 200)]);

        Sanctum::actingAs(User::factory()->approver()->create());
        $actionRequest = ActionRequest::factory()->failedDlq()->create();
        $delivery = WebhookDelivery::factory()->create([
            'action_request_id' => $actionRequest->id,
        ]);

        $response = $this->postJson('/api/v1/dlq/'.$delivery->id.'/retry');

        $response->assertOk()
            ->assertJsonPath('action_request_id', $actionRequest->id);

        $this->assertDatabaseHas('action_requests', [
            'id' => $actionRequest->id,
            'status' => ActionStatus::Delivered->value,
        ]);
    }
}
