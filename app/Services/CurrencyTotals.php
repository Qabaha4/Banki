<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Currency;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;

/**
 * Money added up within each currency, never across them.
 */
class CurrencyTotals
{
    public function __construct(private PasscodeService $passcodes) {}

    /**
     * What the active accounts hold. Locked and hidden accounts are left out and
     * counted instead: a currency with a single account would otherwise give
     * that account's balance away. Call this before any figures are removed.
     *
     * @param  Collection<int, Account>  $accounts  with their currency loaded
     * @return array{totals: array<int, array{currency: Currency, total: float, accounts: int}>, left_out: int}
     */
    public function balances(Collection $accounts): array
    {
        $active = $accounts->where('is_active', true);
        $counted = $active->reject(fn (Account $account) => $this->passcodes->isLocked($account)
            || $this->passcodes->hideAccountBalance($account));

        $totals = $counted
            ->groupBy('currency_id')
            ->map(fn (Collection $group) => [
                'currency' => $group->first()->currency,
                'total' => round($group->sum('balance'), 4),
                'accounts' => $group->count(),
            ]);

        return [
            'totals' => $this->mostUsedFirst($totals, 'accounts'),
            'left_out' => $active->count() - $counted->count(),
        ];
    }

    /**
     * What came in and went out across the given transactions. Transfers move
     * money between accounts, so they are counted but not added up.
     *
     * @param  Builder<Transaction>  $transactions
     * @param  Collection<int, Account>  $accounts  with their currency loaded
     * @return array{totals: array<int, array{currency: Currency, income: float, expenses: float, entries: int}>, transfers: int}
     */
    public function movements(Builder $transactions, Collection $accounts): array
    {
        $rows = (clone $transactions)
            ->withoutEagerLoads()
            ->reorder()
            ->toBase()
            ->select('account_id', 'type')
            ->selectRaw('SUM(amount) as total, COUNT(*) as entries')
            ->groupBy('account_id', 'type')
            ->get();

        $currencies = $accounts->pluck('currency', 'id');
        [$transfers, $movements] = $rows->partition(fn (object $row) => $row->type === 'transfer');

        $totals = $movements
            ->filter(fn (object $row) => $currencies->get($row->account_id) !== null)
            ->groupBy(fn (object $row) => $currencies->get($row->account_id)->id)
            ->map(fn (BaseCollection $group) => [
                'currency' => $currencies->get($group->first()->account_id),
                'income' => round($group->where('type', 'income')->sum('total'), 4),
                'expenses' => round($group->where('type', 'expense')->sum('total'), 4),
                'entries' => (int) $group->sum('entries'),
            ]);

        return [
            'totals' => $this->mostUsedFirst($totals, 'entries'),
            'transfers' => (int) $transfers->sum('entries'),
        ];
    }

    /**
     * @param  BaseCollection<int, array<string, mixed>>  $totals
     * @return array<int, array<string, mixed>>
     */
    private function mostUsedFirst(BaseCollection $totals, string $count): array
    {
        return $totals
            ->sortBy([
                fn (array $a, array $b) => $b[$count] <=> $a[$count],
                fn (array $a, array $b) => $a['currency']->code <=> $b['currency']->code,
            ])
            ->values()
            ->all();
    }
}
