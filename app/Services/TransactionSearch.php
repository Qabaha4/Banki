<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Finds a user's transactions, with transfers that came in to their accounts.
 * What only involves a locked account is left out.
 */
class TransactionSearch
{
    public function __construct(private PasscodeService $passcodes, private ReaderCalendar $calendar) {}

    /**
     * @param  array{account_id?: ?string, type?: ?string, search?: ?string, date_from?: mixed, date_to?: mixed}  $filters
     * @return Builder<Transaction>
     */
    public function query(array $filters): Builder
    {
        $userAccountIds = Account::where('user_id', Auth::id())->pluck('id')->toArray();

        $query = Transaction::query()
            ->withParties()
            ->outsideAccounts($this->passcodes->lockedAccountIds())
            ->where(function ($q) use ($userAccountIds) {
                // Outgoing transactions (user's own transactions)
                $q->whereHas('account', function ($accountQuery) {
                    $accountQuery->where('user_id', Auth::id());
                })
                    // Incoming transfers (transfers to user's accounts)
                    ->orWhere(function ($transferQuery) use ($userAccountIds) {
                        $transferQuery->whereIn('transfer_to_account_id', $userAccountIds)
                            ->where('type', 'transfer');
                    });
            });

        if (filled($filters['account_id'] ?? null)) {
            $query->where(function ($q) use ($filters) {
                $q->where('account_id', $filters['account_id'])
                    ->orWhere('transfer_to_account_id', $filters['account_id']);
            });
        }

        if (filled($filters['type'] ?? null)) {
            $query->where('type', $filters['type']);
        }

        if (filled($filters['search'] ?? null)) {
            $this->matching($query, $filters['search']);
        }

        $this->calendar->between($query, 'transaction_date', $filters['date_from'] ?? null, $filters['date_to'] ?? null, storedIn: 'UTC');

        return $query;
    }

    /**
     * @param  Builder<Transaction>  $query
     */
    private function matching(Builder $query, string $searchTerm): void
    {
        $isMysql = DB::connection()->getDriverName() === 'mysql';
        $ftQuery = null;

        if ($isMysql) {
            $words = preg_split('/[\s,]+/', trim($searchTerm), -1, PREG_SPLIT_NO_EMPTY);
            $terms = [];
            foreach ($words as $word) {
                $word = preg_replace('/[+\-><()~*@"\'\\\\:;!?]/', '', $word);
                if (strlen($word) > 0) {
                    $terms[] = '+'.$word.'*';
                }
            }
            $ftQuery = $terms ? implode(' ', $terms) : '+'.$searchTerm.'*';
        }

        $query->where(function ($q) use ($searchTerm, $isMysql, $ftQuery) {
            if ($isMysql && $ftQuery) {
                $q->whereRaw('MATCH(description, notes, category, reference_number) AGAINST(? IN BOOLEAN MODE)', [$ftQuery]);
            }
            $q->orWhere('description', 'like', "%{$searchTerm}%")
                ->orWhere('amount', 'like', "%{$searchTerm}%")
                ->orWhereHas('account', function ($accountQuery) use ($searchTerm) {
                    $accountQuery->where('name', 'like', "%{$searchTerm}%");
                })
                ->orWhereHas('transferToAccount', function ($transferAccountQuery) use ($searchTerm) {
                    $transferAccountQuery->where('name', 'like', "%{$searchTerm}%");
                });
        });
    }
}
