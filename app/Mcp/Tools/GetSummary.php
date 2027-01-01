<?php

namespace App\Mcp\Tools;

use App\Mcp\Permission;
use App\Models\Account;
use App\Models\AiConnection;
use App\Services\CurrencyTotals;
use App\Services\TransactionSearch;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Adds up income and expenses over a period, by currency, and the current balances where allowed. Without dates it covers this month so far. Locked accounts and accounts with a hidden balance are left out of every total: tell the user when accounts_left_out is not 0. Currencies are never added together.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
class GetSummary extends MoneyTool
{
    protected function permissions(): array
    {
        return [Permission::ViewTransactions];
    }

    public function handle(Request $request, TransactionSearch $search, CurrencyTotals $totals): ResponseFactory
    {
        $asked = $request->validate([
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $from = $asked['date_from'] ?? $this->calendar->now()->startOfMonth()->toDateString();
        $to = $asked['date_to'] ?? max($from, $this->calendar->now()->toDateString());

        if ($to < $from) {
            $this->refuse('The last day comes before the first day.', 'date_to');
        }

        $accounts = Account::with('currency')->get();
        [$leftOut, $counted] = $accounts->partition(fn (Account $account) => $this->passcodes->isLocked($account) || $account->hide_balance);

        $movements = $totals->movements(
            $search->query(['date_from' => $from, 'date_to' => $to])->whereNotIn('account_id', $leftOut->modelKeys()),
            $counted,
        );

        return Response::structured([
            'from' => $from,
            'to' => $to,
            'totals' => array_map(fn (array $total) => [
                'currency' => $total['currency']->code,
                'income' => $total['income'],
                'expenses' => $total['expenses'],
                'net' => round($total['income'] - $total['expenses'], 4),
                'transactions' => $total['entries'],
            ], $movements['totals']),
            'transfers' => $movements['transfers'],
            'accounts_left_out' => $leftOut->count(),
            ...AiConnection::current()->allows(Permission::ViewAccounts) ? [
                'balances_now' => array_map(fn (array $total) => [
                    'currency' => $total['currency']->code,
                    'total' => $total['total'],
                    'accounts' => $total['accounts'],
                ], $totals->balances($accounts)['totals']),
            ] : [],
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'date_from' => $schema->string()->description('First day, YYYY-MM-DD. The first of this month when left out.'),
            'date_to' => $schema->string()->description('Last day, YYYY-MM-DD, included. Today when left out.'),
        ];
    }
}
