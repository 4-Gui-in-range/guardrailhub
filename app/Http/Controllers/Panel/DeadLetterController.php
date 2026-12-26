<?php

namespace App\Http\Controllers\Panel;

use App\Actions\RetryDeadLetterDelivery;
use App\Enums\ActionStatus;
use App\Http\Controllers\Controller;
use App\Models\ActionRequest;
use App\Models\WebhookDelivery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DeadLetterController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', ActionRequest::class);

        $deliveries = WebhookDelivery::query()
            ->with(['actionRequest.agent:id,name'])
            ->whereHas('actionRequest', fn ($query) => $query->where('status', ActionStatus::FailedDlq))
            ->latest('id')
            ->paginate(15);

        return view('panel.dlq.index', [
            'deliveries' => $deliveries,
        ]);
    }

    public function retry(Request $request, WebhookDelivery $delivery, RetryDeadLetterDelivery $retryDeadLetterDelivery): RedirectResponse
    {
        Gate::authorize('retryDeadLetter', $delivery->actionRequest);

        $retryDeadLetterDelivery->handle($delivery, $request->user(), $request->ip());

        return redirect()
            ->route('panel.dlq.index')
            ->with('status', 'Entrega reenfileirada.');
    }
}
