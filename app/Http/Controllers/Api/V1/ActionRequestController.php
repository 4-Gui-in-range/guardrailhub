<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\CreateActionRequest;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreActionRequest;
use App\Http\Resources\ActionRequestResource;
use App\Models\ActionRequest;
use App\Models\Agent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActionRequestController extends Controller
{
    /**
     * Registrar intenção de ação do agente.
     *
     * Cria uma solicitação idempotente. Ações de baixo risco são autoaprovadas;
     * ações de alto risco ficam pendentes de decisão humana.
     */
    public function store(StoreActionRequest $request, CreateActionRequest $createActionRequest): JsonResponse
    {
        /** @var Agent $agent */
        $agent = $request->attributes->get('agent');

        $result = $createActionRequest->handle(
            $agent,
            $request->idempotencyKey(),
            [
                ...$request->safe()->only(['action_type', 'ai_reasoning', 'callback_url']),
                'payload' => $request->validated('payload') ?? [],
            ],
            $request->ip(),
        );

        return (new ActionRequestResource($result['action']))
            ->response()
            ->setStatusCode($result['replayed'] ? 200 : 201);
    }

    /**
     * Consultar status atual da ação.
     */
    public function show(Request $request, ActionRequest $actionRequest): ActionRequestResource
    {
        /** @var Agent $agent */
        $agent = $request->attributes->get('agent');

        abort_unless($actionRequest->agent_id === $agent->id, 404);

        return new ActionRequestResource($actionRequest);
    }
}
