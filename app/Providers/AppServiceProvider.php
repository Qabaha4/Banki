<?php

namespace App\Providers;

use App\Services\BackupService;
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
    }
}
