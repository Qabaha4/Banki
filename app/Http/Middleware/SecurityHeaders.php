<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tells the browser what to refuse. Runs for every request, the admin panel too.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // The admin panel evaluates what it is given, and the development server
        // of Vite has an address a policy cannot name. Neither limits scripts.
        $limitsScripts = ! $request->is('admin', 'admin/*', 'livewire*') && ! Vite::isRunningHot();

        if ($limitsScripts) {
            Vite::useCspNonce();
        }

        $response = $next($request);

        $policy = ["base-uri 'self'", "object-src 'none'", "frame-ancestors 'self'"];

        // Only scripts of this app run, so that injected markup cannot.
        if ($limitsScripts && ! config('app.debug')) {
            $policy[] = "script-src 'self' 'nonce-".Vite::cspNonce()."'";
        }

        $response->headers->set('Content-Security-Policy', implode('; ', $policy));
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        header_remove('X-Powered-By');

        return $response;
    }
}
