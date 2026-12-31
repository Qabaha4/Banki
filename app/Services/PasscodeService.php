<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class PasscodeService
{
    /** Seconds without a request after which the passcode is asked for again. */
    public const IDLE_SECONDS = 300;

    public function verify(string $passcode): bool
    {
        $user = Auth::user();

        if (! $user || ! $user->passcode_hash) {
            return false;
        }

        if (! Hash::check($passcode, $user->passcode_hash)) {
            return false;
        }

        // Set before its length was kept: from now on the right number of boxes shows.
        if ($user->passcode_length === null) {
            $user->forceFill(['passcode_length' => strlen($passcode)])->saveQuietly();
        }

        return true;
    }

    public function markVerified(): void
    {
        session(['passcode_verified' => true, 'passcode_seen_at' => now()->timestamp]);
    }

    /**
     * Asking counts as being there: the time without a request starts again.
     */
    public function verified(): bool
    {
        if (! session('passcode_verified', false)) {
            return false;
        }

        $now = now()->timestamp;

        if ($now - session('passcode_seen_at', $now) >= self::IDLE_SECONDS) {
            session()->forget(['passcode_verified', 'passcode_seen_at', 'balance_reveal']);

            return false;
        }

        session(['passcode_seen_at' => $now]);

        return true;
    }

    public function markBalanceReveal(): void
    {
        session(['balance_reveal' => true]);
    }

    public function isBalanceRevealed(): bool
    {
        if (! request()->attributes->has('balance_reveal')) {
            request()->attributes->set('balance_reveal', (bool) session()->pull('balance_reveal'));
        }

        return request()->attributes->get('balance_reveal');
    }

    public function hasPasscode(): bool
    {
        $user = Auth::user();

        return $user && ! empty($user->passcode_hash);
    }

    /**
     * A locked account stays closed until the passcode is entered in this
     * session. Without a passcode a lock has nothing to open it, so it is off.
     */
    public function isLocked(Account $account): bool
    {
        return $account->is_locked && $this->hasPasscode() && ! $this->verified();
    }

    /**
     * @return array<int, string>
     */
    public function lockedAccountIds(): array
    {
        if (! $this->hasPasscode() || $this->verified()) {
            return [];
        }

        return Account::query()->where('is_locked', true)->pluck('id')->all();
    }

    public function touchesLockedAccount(?string ...$accountIds): bool
    {
        return array_intersect(array_filter($accountIds), $this->lockedAccountIds()) !== [];
    }

    /**
     * Removes the figures from a model that is about to be sent to the browser.
     * Never save a model after this.
     */
    public function redact(Account $account): Account
    {
        $account->balance = null;
        $account->initial_balance = null;
        $account->balance_hidden = true;

        return $account;
    }

    /**
     * @template TAccounts of iterable<Account>
     *
     * @param  TAccounts  $accounts
     * @return TAccounts
     */
    public function concealLocked(iterable $accounts): iterable
    {
        foreach ($accounts as $account) {
            if ($this->isLocked($account)) {
                $this->redact($account);

                if ($account->relationLoaded('transactions')) {
                    $account->setRelation('transactions', $account->newCollection());
                }
            }
        }

        return $accounts;
    }

    /**
     * Transactions carry their accounts, and accounts carry balances.
     *
     * @param  iterable<Transaction|null>  $transactions
     */
    public function concealTransactionAccounts(iterable $transactions): void
    {
        foreach ($transactions as $transaction) {
            foreach (['account', 'transferToAccount'] as $relation) {
                if ($transaction?->relationLoaded($relation) && $transaction->{$relation}) {
                    $this->concealLocked([$transaction->{$relation}]);
                }
            }
        }
    }

    /**
     * A hidden balance is not sent to the browser until the passcode is given.
     * Without a passcode the page only covers it.
     */
    public function withholdsBalance(Account $account): bool
    {
        return $account->hide_balance && $this->hasPasscode() && ! $this->verified() && ! $this->isBalanceRevealed();
    }

    /**
     * @template TAccounts of iterable<Account>
     *
     * @param  TAccounts  $accounts
     * @return TAccounts
     */
    public function concealWithheld(iterable $accounts): iterable
    {
        foreach ($accounts as $account) {
            if ($this->withholdsBalance($account)) {
                $this->redact($account);
            }
        }

        return $accounts;
    }

    public function hideAccountBalance(Account $account): bool
    {
        if ($this->isBalanceRevealed()) {
            return false;
        }

        return $account->hide_balance;
    }

    public function dashboardHidden(): bool
    {
        $user = Auth::user();

        if (! $user) {
            return false;
        }

        if ($this->isBalanceRevealed()) {
            return false;
        }

        return (bool) $user->hide_dashboard_balance;
    }

    public function hideDashboardTotal(): bool
    {
        return $this->dashboardHidden();
    }

    public function maskAccounts(Collection $accounts): Collection
    {
        $dashboardHidden = $this->dashboardHidden();

        return $accounts->map(function (Account $account) use ($dashboardHidden) {
            if ($dashboardHidden || $this->hideAccountBalance($account)) {
                $account->balance = null;
                $account->balance_hidden = true;
            }

            return $account;
        });
    }
}
