<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Activity;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Deleted transactions that can still be put back. They are kept in the
 * session for a few minutes, not in the database.
 */
class DeletedTransactions
{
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
     */
    public function find(string $id): ?Transaction
    {
        $deleted = session(self::SESSION_KEY, [])[$id] ?? null;

        if (! $deleted || $deleted['at'] < now()->subMinutes(self::MINUTES)->timestamp || Transaction::whereKey($id)->exists()) {
            return null;
        }

        $transaction = (new Transaction)->setRawAttributes($deleted['row']);
        $accounts = array_unique(array_filter([$transaction->account_id, $transaction->transfer_to_account_id]));

        return Account::whereKey($accounts)->count() === count($accounts) ? $transaction : null;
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

        session([self::SESSION_KEY => collect(session(self::SESSION_KEY))->forget($transaction->id)->all()]);
    }
}
