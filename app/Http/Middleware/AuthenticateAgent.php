<?php

namespace App\Http\Middleware;

use App\Models\Agent;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateAgent
{
    public function handle(Request $request, Closure $next): Response
    {
        $plainTextKey = $request->bearerToken();

        if (! is_string($plainTextKey) || $plainTextKey === '') {
            return response()->json(['message' => 'Não autenticado.'], 401);
        }

        $agent = Agent::query()
            ->where('api_key_hash', Agent::hashApiKey($plainTextKey))
            ->where('active', true)
            ->first();

        if ($agent === null) {
            return response()->json(['message' => 'Não autenticado.'], 401);
        }

        $request->attributes->set('agent', $agent);

        return $next($request);
    }
}
