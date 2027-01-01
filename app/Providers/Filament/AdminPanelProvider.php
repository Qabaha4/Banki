<?php

namespace App\Providers\Filament;

use App\Http\Middleware\AdminOnly;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    /** The colours of the app itself, from resources/css/app.css. */
    private const PRIMARY = [
        50 => '#effaf5', 100 => '#d9f3e8', 200 => '#b5e2d2', 300 => '#8ff0c6', 400 => '#5fe0ab', 500 => '#1fa37c',
        600 => '#00684f', 700 => '#00513d', 800 => '#004b39', 900 => '#0f3529', 950 => '#00291e',
    ];

    private const GRAY = [
        50 => '#f6f8f7', 100 => '#f1f4f2', 200 => '#e4e9e6', 300 => '#c3cec8', 400 => '#9dada5', 500 => '#6b7a73',
        600 => '#5b6963', 700 => '#3b4a43', 800 => '#222c27', 900 => '#19211d', 950 => '#0d1210',
    ];

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName(fn (): string => config('app.name').' Admin')
            ->brandLogo(fn (): View => view('filament.brand'))
            ->brandLogoHeight('2.25rem')
            ->favicon(asset('favicon.svg'))
            ->font('Readex Pro')
            ->colors([
                'primary' => self::PRIMARY,
                'gray' => self::GRAY,
            ])
            ->discoverResources(in: app_path('Filament/Admin/Resources'), for: 'App\Filament\Admin\Resources')
            ->discoverPages(in: app_path('Filament/Admin/Pages'), for: 'App\Filament\Admin\Pages')
            ->discoverWidgets(in: app_path('Filament/Admin/Widgets'), for: 'App\Filament\Admin\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                AdminOnly::class,
                // Checked again on every action, not only when a page is opened.
            ], isPersistent: true)
            ->authGuard('web')
            ->passwordReset()
            ->emailVerification()
            ->profile()
            ->navigationItems([
                NavigationItem::make('Back to the app')
                    ->url('/dashboard')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->sort(100),
            ])
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('15rem')
            ->spa()
            ->spaUrlExceptions(fn (): array => [url('/dashboard')]);
    }
}
