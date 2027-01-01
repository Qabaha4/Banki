<?php

use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\HandleLocale;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use League\OAuth2\Server\Exception\OAuthServerException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state', 'timezone']);

        $middleware->web(append: [
            HandleLocale::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            SecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // An AI app with an old token is told so, and gets a new one. That is
        // no fault of ours, and it happens every hour.
        $exceptions->dontReportWhen(fn (Throwable $e): bool => $e instanceof OAuthServerException && $e->getHttpStatusCode() < 500);

        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->routeIs('passcode.verify', 'passcode.dashboard-balance', 'accounts.active', 'accounts.update', 'accounts.destroy', 'accounts.toggle-hide-balance', 'activity.restore') && $request->filled('passcode')) {
                $retryAfter = (int) ($e->getHeaders()['Retry-After'] ?? 60);

                return back()->withErrors([
                    'passcode' => 'too_many_attempts',
                    'passcode_retry_after' => $retryAfter,
                ]);
            }

            if ($request->routeIs('two-factor.login.store')) {
                $seconds = (int) ($e->getHeaders()['Retry-After'] ?? 60);
                $message = __('auth.throttle', ['seconds' => $seconds, 'minutes' => ceil($seconds / 60)]);

                return back()->withErrors(['code' => $message, 'recovery_code' => $message]);
            }

            // Said under the field that each of these forms shows errors for.
            $field = match ($request->route()?->getName()) {
                'password.confirm.store', 'profile.destroy' => 'password',
                'passcode.update', 'passcode.destroy' => 'current_password',
                'register.store', 'password.email', 'password.store' => 'email',
                default => null,
            };

            if ($field) {
                $seconds = (int) ($e->getHeaders()['Retry-After'] ?? 60);

                return back()->withErrors([
                    $field => __('auth.throttle', ['seconds' => $seconds, 'minutes' => ceil($seconds / 60)]),
                ]);
            }

            return null;
        });
    })->create();
