<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $plainTextKey = $request->header('X-Tenant-Key');

        if (! is_string($plainTextKey) || $plainTextKey === '') {
            return response()->json(['message' => 'Não autenticado.'], 401);
        }

        $tenant = Tenant::query()
            ->where('api_key_hash', Tenant::hashApiKey($plainTextKey))
            ->where('active', true)
            ->first();

        if ($tenant === null) {
            return response()->json(['message' => 'Não autenticado.'], 401);
        }

        $request->attributes->set('tenant', $tenant);

        return $next($request);
    }
}
