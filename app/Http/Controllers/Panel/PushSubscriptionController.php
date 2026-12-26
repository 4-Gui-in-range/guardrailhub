<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePushSubscriptionRequest;
use App\Models\PushSubscription;
use App\Services\CallbackUrlGuard;
use Illuminate\Http\JsonResponse;

class PushSubscriptionController extends Controller
{
    public function store(StorePushSubscriptionRequest $request, CallbackUrlGuard $callbackUrlGuard): JsonResponse
    {
        abort_unless(config('guardrail.notifications.webpush_enabled'), 404);

        $endpoint = $request->validated('endpoint');
        $callbackUrlGuard->assertPublicHttps($endpoint);

        PushSubscription::query()->updateOrCreate(
            ['endpoint_hash' => PushSubscription::hashEndpoint($endpoint)],
            [
                'user_id' => $request->user()->id,
                'endpoint' => $endpoint,
                'public_key' => $request->validated('keys.p256dh'),
                'auth_token' => $request->validated('keys.auth'),
                'content_encoding' => $request->validated('contentEncoding') ?? 'aes128gcm',
            ],
        );

        return response()->json(['status' => 'subscribed']);
    }
}
