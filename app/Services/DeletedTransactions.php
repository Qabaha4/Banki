<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Activity;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Deleted transactions that can still be put back. What a person deletes is
 * kept in their session for a few minutes. What an AI app deletes is kept in
 * the history, for as long as the history is.
 */
class DeletedTransactions
{
    /** Where an entry in the history keeps the deleted transaction. */
    public const KEPT_ROW = 'row';

    private const SESSION_KEY = 'deleted_transactions';

    private const KEEP = 5;

    private const MINUTES = 10;

    public function remember(Transaction $transaction): void
    {
        session([self::SESSION_KEY => collect(session(self::SESSION_KEY, []))
            ->put($transaction->id, ['at' => now()->timestamp, 'row' => $transaction->getRawOriginal()])
            ->take(-self::KEEP)
            ->all()]);
    }

    /**
     * The transaction as it was, not saved, or null when it is too late.
     *
     * @param  Activity|null  $entry  The entry about it, when it is at hand.
     */
    public function find(string $id, ?Activity $entry = null): ?Transaction
    {
        $row = $this->inSession($id) ?? $this->inHistory($id, $entry);

        if (! $row || Transaction::whereKey($id)->exists()) {
            return null;
        }

        $transaction = (new Transaction)->setRawAttributes($row);
        $accounts = array_unique(array_filter([$transaction->account_id, $transaction->transfer_to_account_id]));

        return Account::whereKey($accounts)->count() === count($accounts) ? $transaction : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function inSession(string $id): ?array
    {
        $deleted = session(self::SESSION_KEY, [])[$id] ?? null;

        return $deleted && $deleted['at'] >= now()->subMinutes(self::MINUTES)->timestamp ? $deleted['row'] : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function inHistory(string $id, ?Activity $entry): ?array
    {
        $entry ??= Activity::query()
            ->where('user_id', Auth::id())
            ->where('subject_type', Transaction::class)
            ->where('subject_id', $id)
            ->where('action', 'deleted')
            ->latest('id')
            ->first();

        return $entry?->metadata[self::KEPT_ROW] ?? null;
    }

    /**
     * Puts it back under its own number, with the balances it affects.
     */
    public function restore(Transaction $transaction, User $user): void
    {
        DB::transaction(function () use ($transaction, $user): void {
            // Quietly: this is not a new entry, and is logged as what it is.
            $transaction->saveQuietly();
            $transaction->account->updateBalance();
            $transaction->transferToAccount?->updateBalance();

            $currency = $transaction->account->currency?->code;

            Activity::log('restored', $transaction, $user, trim("Restored {$transaction->type} of {$currency} {$transaction->amount}"), [
                'currency' => $currency,
                'account_id' => $transaction->account_id,
                'account_name' => $transaction->account->name,
                'amount' => $transaction->amount,
                'type' => $transaction->type,
            ]);
        });

        session([self::SESSION_KEY => collect(session(self::SESSION_KEY, []))->forget($transaction->id)->all()]);
    }
}
