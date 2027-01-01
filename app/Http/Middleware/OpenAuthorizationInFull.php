<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signing in leads back to the request of the AI app, which can lead straight
 * on to that app's own site. A page visit made by script cannot follow there.
 */
class OpenAuthorizationInFull
{
    public function handle(Request $request, Closure $next): Response
    {
        return $request->isMethod('GET') && $request->header('X-Inertia')
            ? Inertia::location($request->fullUrl())
            : $next($request);
    }
}
