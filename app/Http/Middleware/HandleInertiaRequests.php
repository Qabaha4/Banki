<?php

namespace App\Http\Middleware;

use App\Services\PasscodeService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        // Passed on as one-time data: shared props stay in the browser's history,
        // and going back would show an old message again.
        if ($messages = array_filter($request->session()->only(['success', 'error', 'undo']))) {
            Inertia::flash($messages);
        }

        // On every page, so that being busy anywhere keeps the passcode entered.
        $unlocked = app(PasscodeService::class)->verified();

        return [
            ...parent::share($request),
            'passcodeUnlocked' => $unlocked,
            'passcodeIdleSeconds' => PasscodeService::IDLE_SECONDS,
            'name' => config('app.name'),
            'hasPasscode' => fn () => $request->user() && ! empty($request->user()->passcode_hash),
            'passcodeLength' => fn () => $request->user()?->passcode_length,
            'auth' => [
                'user' => $request->user()?->only(['id', 'name', 'email', 'email_verified_at', 'role']),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'locale' => app()->getLocale(),
        ];
    }
}
