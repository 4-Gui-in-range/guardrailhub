<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AuthTokenTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_approver_can_issue_api_token(): void
    {
        $user = User::factory()->approver()->create([
            'email' => 'aprovador@guardrailhub.test',
        ]);

        $response = $this->postJson('/api/v1/auth/token', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertOk()->assertJsonStructure(['token']);
    }

    public function test_returns_422_when_credentials_are_invalid(): void
    {
        User::factory()->approver()->create([
            'email' => 'aprovador@guardrailhub.test',
        ]);

        $this->postJson('/api/v1/auth/token', [
            'email' => 'aprovador@guardrailhub.test',
            'password' => 'wrong-password',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Credenciais inválidas.');
    }
}
