<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ThrottleSensitiveWrites
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->getMethod(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $next($request);
        }

        $routeName = $request->route()?->getName() ?: $request->path();
        $limit = str_starts_with($routeName, 'document-autosaves.') ? 120 : 60;
        $key = 'authenticated-write:' . ($request->user()?->getAuthIdentifier() ?: $request->ip()) . ':' . $routeName;

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            $retryAfter = RateLimiter::availableIn($key);
            $headers = [
                'Retry-After' => (string) $retryAfter,
                'X-RateLimit-Limit' => (string) $limit,
                'X-RateLimit-Remaining' => '0',
            ];

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Too many requests. Please wait before trying again.',
                ], 429, $headers);
            }

            return response('Too many requests. Please wait before trying again.', 429, $headers);
        }

        RateLimiter::hit($key, 60);

        $response = $next($request);
        $response->headers->set('X-RateLimit-Limit', (string) $limit);
        $response->headers->set('X-RateLimit-Remaining', (string) max(0, $limit - RateLimiter::attempts($key)));

        return $response;
    }
}
