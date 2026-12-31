<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Counted apart, so that browsing or searching never stops someone saving.
        RateLimiter::for('app', fn (Request $request) => $request->isMethodSafe()
            ? Limit::perMinute(180)->by("read|{$request->user()?->id}")
            : Limit::perMinute(60)->by("write|{$request->user()?->id}"));

        // One count for the passcode wherever it is typed, so that it is not to be guessed.
        RateLimiter::for('passcode', fn (Request $request) => $request->filled('passcode')
            ? Limit::perMinute(5)->by($request->user()?->id)
            : Limit::none());

        RateLimiter::for('restore', fn (Request $request) => Limit::perMinute(30)->by($request->user()?->id));

        RateLimiter::for('search', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->id));
    }
}
