<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\ApproveActionRequest;
use App\Http\Controllers\Controller;
use App\Http\Resources\ActionRequestResource;
use App\Models\ActionRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ActionApprovalController extends Controller
{
    /**
     * Aprovar ação pendente.
     */
    public function store(Request $request, ActionRequest $actionRequest, ApproveActionRequest $approveActionRequest): ActionRequestResource
    {
        Gate::authorize('approve', $actionRequest);

        $approved = $approveActionRequest->handle($actionRequest, $request->user(), $request->ip());

        return new ActionRequestResource($approved);
    }
}
