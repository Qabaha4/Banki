<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Finds the connection that an AI app's token belongs to. A token without one
 * is from an app that has been disconnected.
 */
class UseAiConnection
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $connection = $user->aiConnections()
            ->where('client_id', $user->currentAccessToken()?->oauth_client_id)
            ->first() ?? throw new AuthenticationException;

        $connection->setRelation('user', $user)->makeCurrent();

        if (! $connection->last_used_at?->isAfter(now()->subMinute())) {
            $connection->update(['last_used_at' => now()]);
        }

        return $next($request);
    }
}
