<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateTenantBudgetRequest;
use App\Models\Tenant;
use Illuminate\Http\JsonResponse;

class TenantBudgetController extends Controller
{
    /**
     * Atualizar teto mensal e rate limit do tenant.
     */
    public function store(UpdateTenantBudgetRequest $request, Tenant $tenant): JsonResponse
    {
        $tenant->update($request->validated());

        return response()->json([
            'data' => [
                'id' => $tenant->id,
                'monthly_budget_cents' => $tenant->monthly_budget_cents,
                'rate_limit_rpm' => $tenant->rate_limit_rpm,
            ],
        ]);
    }
}
