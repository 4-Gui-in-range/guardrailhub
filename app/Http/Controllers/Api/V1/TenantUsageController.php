<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Services\TenantUsageLimiter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TenantUsageController extends Controller
{
    /**
     * Consultar consumo agregado do tenant.
     */
    public function show(Request $request, Tenant $tenant, TenantUsageLimiter $tenantUsageLimiter): JsonResponse
    {
        /** @var Tenant $authenticatedTenant */
        $authenticatedTenant = $request->attributes->get('tenant');

        abort_unless($authenticatedTenant->id === $tenant->id, 404);

        $usage = $tenant->usageLogs()
            ->selectRaw('COUNT(*) as requests')
            ->selectRaw('COALESCE(SUM(estimated_cost_cents), 0) as estimated_cost_cents')
            ->selectRaw('COALESCE(SUM(input_tokens), 0) as input_tokens')
            ->selectRaw('COALESCE(SUM(output_tokens), 0) as output_tokens')
            ->selectRaw('COALESCE(SUM(fallback_triggered), 0) as fallback_count')
            ->selectRaw('COALESCE(SUM(pii_redacted_count), 0) as pii_redacted_count')
            ->first();

        $requests = (int) $usage->requests;
        $fallbackCount = (int) $usage->fallback_count;

        return response()->json([
            'data' => [
                'tenant_id' => $tenant->id,
                'requests' => $requests,
                'input_tokens' => (int) $usage->input_tokens,
                'output_tokens' => (int) $usage->output_tokens,
                'estimated_cost_cents' => (int) $usage->estimated_cost_cents,
                'month_spend_cents' => $tenantUsageLimiter->currentSpendCents($tenant),
                'monthly_budget_cents' => $tenant->monthly_budget_cents,
                'fallback_count' => $fallbackCount,
                'fallback_rate' => $requests === 0 ? 0 : round($fallbackCount / $requests, 4),
                'pii_redacted_count' => (int) $usage->pii_redacted_count,
            ],
        ]);
    }
}
