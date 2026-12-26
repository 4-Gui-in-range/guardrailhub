<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\RetryDeadLetterDelivery;
use App\Http\Controllers\Controller;
use App\Models\WebhookDelivery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DeadLetterRetryController extends Controller
{
    /**
     * Reprocessar entrega que caiu na DLQ.
     */
    public function store(Request $request, WebhookDelivery $delivery, RetryDeadLetterDelivery $retryDeadLetterDelivery): JsonResponse
    {
        $delivery->loadMissing('actionRequest');

        Gate::authorize('retryDeadLetter', $delivery->actionRequest);

        $delivery = $retryDeadLetterDelivery->handle($delivery, $request->user(), $request->ip());

        return response()->json([
            'id' => $delivery->id,
            'action_request_id' => $delivery->action_request_id,
            'attempts' => $delivery->attempts,
        ]);
    }
}
