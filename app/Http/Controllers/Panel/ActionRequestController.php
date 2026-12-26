<?php

namespace App\Http\Controllers\Panel;

use App\Actions\ApproveActionRequest;
use App\Actions\RejectActionRequest as RejectActionRequestAction;
use App\Enums\ActionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\RejectActionRequest;
use App\Models\ActionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ActionRequestController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ActionRequest::class);

        $status = $request->string('status')->toString();

        $actions = ActionRequest::query()
            ->with('agent:id,name')
            ->when(
                $status === '' || $status === ActionStatus::PendingApproval->value,
                fn ($query) => $query->where('status', ActionStatus::PendingApproval),
            )
            ->when(
                $status !== '' && $status !== 'all' && $status !== ActionStatus::PendingApproval->value,
                fn ($query) => $query->where('status', $status),
            )
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('panel.actions.index', [
            'actions' => $actions,
            'statuses' => ActionStatus::cases(),
        ]);
    }

    public function show(ActionRequest $actionRequest): View
    {
        Gate::authorize('view', $actionRequest);

        $actionRequest->load([
            'agent:id,name',
            'decidedBy:id,name,email',
            'auditLogs' => fn ($query) => $query->latest('id'),
            'webhookDeliveries' => fn ($query) => $query->latest('id'),
        ]);

        return view('panel.actions.show', [
            'actionRequest' => $actionRequest,
        ]);
    }

    public function approve(Request $request, ActionRequest $actionRequest, ApproveActionRequest $approveActionRequest): RedirectResponse
    {
        Gate::authorize('approve', $actionRequest);

        $approveActionRequest->handle($actionRequest, $request->user(), $request->ip());

        return redirect()
            ->route('panel.actions.show', $actionRequest)
            ->with('status', 'Ação aprovada.');
    }

    public function reject(
        RejectActionRequest $request,
        ActionRequest $actionRequest,
        RejectActionRequestAction $rejectActionRequest,
    ): RedirectResponse {
        $rejectActionRequest->handle(
            $actionRequest,
            $request->user(),
            $request->validated('reason'),
            $request->ip(),
        );

        return redirect()
            ->route('panel.actions.show', $actionRequest)
            ->with('status', 'Ação rejeitada.');
    }
}
