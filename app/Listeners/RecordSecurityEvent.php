<?php

namespace App\Listeners;

use App\Models\AuditLog;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Str;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationEnabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;

/**
 * Writes signing in, and what protects it, into the audit log.
 */
class RecordSecurityEvent
{
    public function handle(Login|Logout|Failed|Lockout|PasswordReset|TwoFactorAuthenticationEnabled|TwoFactorAuthenticationConfirmed|TwoFactorAuthenticationDisabled|TwoFactorAuthenticationFailed $event): void
    {
        [$action, $description] = match ($event::class) {
            Login::class => ['signed_in', "Signed in: {$event->user->email}"],
            Logout::class => ['signed_out', "Signed out: {$event->user?->email}"],
            Failed::class => ['sign_in_failed', 'Failed sign-in for '.$this->address($event->credentials['email'] ?? '')],
            Lockout::class => ['locked_out', 'Too many sign-in attempts for '.$this->address($event->request->input('email'))],
            PasswordReset::class => ['password_reset', "Reset the password: {$event->user->email}"],
            TwoFactorAuthenticationEnabled::class => ['two_factor_started', "Started to set up two-factor: {$event->user->email}"],
            TwoFactorAuthenticationConfirmed::class => ['two_factor_on', "Turned on two-factor: {$event->user->email}"],
            TwoFactorAuthenticationDisabled::class => ['two_factor_off', "Turned off two-factor: {$event->user->email}"],
            TwoFactorAuthenticationFailed::class => ['two_factor_failed', "Wrong two-factor code: {$event->user->email}"],
        };

        AuditLog::record($action, $event->user ?? null, $description);
    }

    /** As typed by someone who may be anyone. */
    private function address(mixed $typed): string
    {
        return is_string($typed) ? Str::limit($typed, 100) : 'an unreadable address';
    }
}
