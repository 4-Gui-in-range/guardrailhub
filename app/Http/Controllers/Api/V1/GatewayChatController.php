<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\CompleteGatewayChat;
use App\Http\Controllers\Controller;
use App\Http\Requests\GatewayChatRequest;
use App\Http\Resources\GatewayChatResource;
use App\Models\Tenant;

class GatewayChatController extends Controller
{
    /**
     * Encaminhar chat ao provedor de IA com sanitização, orçamento e fallback.
     */
    public function store(GatewayChatRequest $request, CompleteGatewayChat $completeGatewayChat): GatewayChatResource
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        return new GatewayChatResource(
            $completeGatewayChat->handle($tenant, $request->validated('messages')),
        );
    }
}
