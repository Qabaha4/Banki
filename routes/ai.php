<?php

use App\Http\Middleware\UseAiConnection;
use App\Mcp\Servers\MoneyServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;

// How an AI app finds out where to sign in, and introduces itself. It is open
// to anyone, so it has a limit by address.
Route::middleware('throttle:oauth')->group(fn () => Mcp::oauthRoutes());

Mcp::web('/mcp', MoneyServer::class)
    ->middleware(['auth:api', 'verified', 'throttle:mcp', UseAiConnection::class])
    ->name('mcp');
