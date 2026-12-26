<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\RejectActionRequest as RejectActionRequestAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\RejectActionRequest;
use App\Http\Resources\ActionRequestResource;
use App\Models\ActionRequest;

class ActionRejectionController extends Controller
{
    /**
     * Rejeitar ação pendente com justificativa.
     */
    public function store(
        RejectActionRequest $request,
        ActionRequest $actionRequest,
        RejectActionRequestAction $rejectActionRequest,
    ): ActionRequestResource {
        $rejected = $rejectActionRequest->handle(
            $actionRequest,
            $request->user(),
            $request->validated('reason'),
            $request->ip(),
        );

        return new ActionRequestResource($rejected);
    }
}
