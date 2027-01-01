<?php

namespace App\Providers;

use App\Http\Controllers\Auth\ApproveAiConnectionController;
use App\Http\Controllers\Settings\AiConnectionController;
use App\Services\BackupService;
use Carbon\CarbonInterval;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Http\Controllers\ApproveAuthorizationController;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Before Passport adds its routes: nothing here signs in from a television.
        Passport::$deviceCodeGrantEnabled = false;

        // Approving an app also saves what it may do.
        $this->app->bind(ApproveAuthorizationController::class, ApproveAiConnectionController::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Only admins upload through Livewire, and only backups. It stops at 12 MB otherwise.
        config(['livewire.temporary_file_upload.rules' => ['required', 'file', 'max:'.BackupService::LARGEST_UPLOAD]]);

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

        RateLimiter::for('mcp', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->id));

        // Reading how to sign in is cheap. Registering an app adds a row, and is
        // open to anyone.
        RateLimiter::for('oauth', fn (Request $request) => $request->routeIs('mcp.oauth.register')
            ? [Limit::perMinute(10)->by("register|{$request->ip()}"), Limit::perDay(100)->by("register-day|{$request->ip()}")]
            : Limit::perMinute(60)->by($request->ip()));

        // An AI app stays connected for as long as it is used once in 30 days.
        Passport::tokensExpireIn(CarbonInterval::hour());
        Passport::refreshTokensExpireIn(CarbonInterval::days(30));
        Passport::authorizationView(fn (array $asked) => app(AiConnectionController::class)->create($asked['client'], $asked['authToken'], $asked['request']));
    }
}
