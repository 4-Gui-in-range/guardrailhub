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
            ->assertSee('Aprovar');
    }
}
