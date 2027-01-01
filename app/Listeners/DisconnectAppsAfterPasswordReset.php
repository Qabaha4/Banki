<?php

namespace App\Listeners;

use Illuminate\Auth\Events\PasswordReset;

/**
 * A password is reset when someone else may have been in. Whatever they let in
 * is shut out with them.
 */
class DisconnectAppsAfterPasswordReset
{
    public function handle(PasswordReset $event): void
    {
        $event->user->aiConnections()->get()->each->disconnect();
    }
}
