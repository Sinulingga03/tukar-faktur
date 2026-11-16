<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ApiKeyOrAuth
{
    public function handle(Request $request, Closure $next): mixed
    {
        // 1. Authenticated user (web session) -> allow
        if ($request->user()) {
            return $next($request);
        }

        // 2. Valid API key header -> allow
        $expectedKey = config('services.sillo.api_key');
        $providedKey = $request->header('X-Api-Key');

        if ($expectedKey && $providedKey && hash_equals($expectedKey, $providedKey)) {
            return $next($request);
        }

        // 3. Neither -> 401
        return response()->json(['message' => 'Unauthenticated.'], 401);
    }
}