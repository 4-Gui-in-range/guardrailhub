<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\UsageLog;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\InteractsWithTenants;
use Tests\TestCase;

class TenantUsageTest extends TestCase
{
    use InteractsWithTenants;
    use LazilyRefreshDatabase;

    public function test_returns_aggregated_usage_for_the_authenticated_tenant(): void
    {
        ['tenant' => $tenant, 'api_key' => $apiKey] = $this->createTenantWithProviders();

        UsageLog::factory()->create([
            'tenant_id' => $tenant->id,
            'estimated_cost_cents' => 12,
            'fallback_triggered' => true,
        ]);
        UsageLog::factory()->create([
            'tenant_id' => $tenant->id,
            'estimated_cost_cents' => 8,
            'fallback_triggered' => false,
        ]);

        $this->getJson('/api/v1/tenants/'.$tenant->id.'/usage', $this->tenantHeaders($apiKey))
            ->assertOk()
            ->assertJsonPath('data.requests', 2)
            ->assertJsonPath('data.estimated_cost_cents', 20)
            ->assertJsonPath('data.fallback_count', 1);
    }

    public function test_returns_404_when_tenant_requests_another_tenants_usage(): void
    {
        ['api_key' => $apiKey] = $this->createTenantWithProviders();
        $other = Tenant::factory()->create();

        $this->getJson('/api/v1/tenants/'.$other->id.'/usage', $this->tenantHeaders($apiKey))
            ->assertNotFound();
    }

    public function test_returns_401_when_budget_update_has_no_token(): void
    {
        ['tenant' => $tenant] = $this->createTenantWithProviders();

        $this->postJson('/api/v1/tenants/'.$tenant->id.'/budget', [
            'monthly_budget_cents' => 2500,
            'rate_limit_rpm' => 30,
        ])->assertUnauthorized();
    }

    public function test_returns_403_when_non_approver_updates_budget(): void
    {
        ['tenant' => $tenant] = $this->createTenantWithProviders();

        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/tenants/'.$tenant->id.'/budget', [
            'monthly_budget_cents' => 2500,
            'rate_limit_rpm' => 30,
        ])->assertForbidden();
    }

    public function test_approver_can_update_monthly_budget_and_rate_limit(): void
    {
        $approver = User::factory()->approver()->create();
        ['tenant' => $tenant] = $this->createTenantWithProviders();

        Sanctum::actingAs($approver);

        $this->postJson('/api/v1/tenants/'.$tenant->id.'/budget', [
            'monthly_budget_cents' => 2500,
            'rate_limit_rpm' => 30,
        ])
            ->assertOk()
            ->assertJsonPath('data.monthly_budget_cents', 2500)
            ->assertJsonPath('data.rate_limit_rpm', 30);

        $this->assertDatabaseHas('tenants', [
            'id' => $tenant->id,
            'monthly_budget_cents' => 2500,
            'rate_limit_rpm' => 30,
        ]);
    }
}
