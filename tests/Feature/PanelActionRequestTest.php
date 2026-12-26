<?php

namespace Tests\Feature;

use App\Models\ActionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class PanelActionRequestTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/panel/actions')->assertRedirect(route('login'));
    }

    public function test_login_preserves_old_email_when_credentials_fail(): void
    {
        User::factory()->approver()->create(['email' => 'aprovador@guardrailhub.test']);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'aprovador@guardrailhub.test',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors('email')
            ->assertSessionHasInput('email', 'aprovador@guardrailhub.test');
    }

    public function test_approver_can_view_pending_action_details(): void
    {
        $approver = User::factory()->approver()->create();
        $actionRequest = ActionRequest::factory()->pending()->create();

        $this->actingAs($approver)
            ->get(route('panel.actions.show', $actionRequest))
            ->assertOk()
            ->assertSee($actionRequest->ai_reasoning)
            ->assertSee('Aprovar')
            ->assertSee('Voltar')
            ->assertSee(route('panel.actions.index'), false)
            ->assertSee('R$ 5.000,00')
            ->assertDontSee('R$ 5000.00');
    }

    public function test_action_details_return_to_dlq_when_opened_from_dlq(): void
    {
        $approver = User::factory()->approver()->create();
        $actionRequest = ActionRequest::factory()->pending()->create();

        $this->actingAs($approver)
            ->get(route('panel.actions.show', ['actionRequest' => $actionRequest, 'from' => 'dlq']))
            ->assertOk()
            ->assertSee('href="'.route('panel.dlq.index').'" class="inline-flex', false);
    }

    public function test_pending_queue_shows_amount_in_brazilian_currency_format(): void
    {
        $approver = User::factory()->approver()->create();
        ActionRequest::factory()->pending()->create();

        $this->actingAs($approver)
            ->get(route('panel.actions.index'))
            ->assertOk()
            ->assertSee('R$ 5.000,00')
            ->assertDontSee('R$ 5000.00');
    }

    public function test_pending_queue_shows_dash_when_action_has_no_amount(): void
    {
        $approver = User::factory()->approver()->create();
        ActionRequest::factory()->pending()->create([
            'action_type' => 'delete_customer_data',
            'payload_json' => ['customer_id' => 'cus_1842'],
        ]);

        $this->actingAs($approver)
            ->get(route('panel.actions.index'))
            ->assertOk()
            ->assertSee('delete_customer_data')
            ->assertSee('—');
    }
}
