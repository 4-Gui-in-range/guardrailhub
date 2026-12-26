<?php

namespace Tests\Feature;

use App\Models\ActionRequest;
use App\Models\User;
use App\Notifications\ActionPendingApprovalNotification;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class NotificationControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $approver = User::factory()->approver()->create();
        $approver->notify(new ActionPendingApprovalNotification(
            ActionRequest::factory()->pending()->create(),
        ));

        $this->post(route('panel.notifications.read', $approver->notifications()->first()->id))
            ->assertRedirect(route('login'));
    }

    public function test_returns_403_when_user_is_not_an_approver(): void
    {
        $user = User::factory()->create();
        $user->notify(new ActionPendingApprovalNotification(
            ActionRequest::factory()->pending()->create(),
        ));

        $this->actingAs($user)
            ->post(route('panel.notifications.read', $user->notifications()->first()->id))
            ->assertForbidden();
    }

    public function test_approver_marks_notification_as_read_and_opens_the_action(): void
    {
        $approver = User::factory()->approver()->create();
        $actionRequest = ActionRequest::factory()->pending()->create();
        $approver->notify(new ActionPendingApprovalNotification($actionRequest));
        $notification = $approver->notifications()->first();

        $this->actingAs($approver)
            ->post(route('panel.notifications.read', $notification->id))
            ->assertRedirectToRoute('panel.actions.show', $actionRequest);

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_ignores_an_external_url_stored_on_the_notification(): void
    {
        $approver = User::factory()->approver()->create();
        $actionRequest = ActionRequest::factory()->pending()->create();
        $approver->notify(new ActionPendingApprovalNotification($actionRequest));
        $notification = $approver->notifications()->first();
        $notification->forceFill([
            'data' => [
                ...$notification->data,
                'url' => 'https://evil.example/phish',
            ],
        ])->save();

        $this->actingAs($approver)
            ->post(route('panel.notifications.read', $notification->id))
            ->assertRedirectToRoute('panel.actions.show', $actionRequest);
    }

    public function test_returns_404_when_notification_belongs_to_another_approver(): void
    {
        $approver = User::factory()->approver()->create();
        $other = User::factory()->approver()->create();
        $other->notify(new ActionPendingApprovalNotification(
            ActionRequest::factory()->pending()->create(),
        ));

        $this->actingAs($approver)
            ->post(route('panel.notifications.read', $other->notifications()->first()->id))
            ->assertNotFound();
    }
}
