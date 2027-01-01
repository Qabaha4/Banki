<?php

namespace App\Mcp\Tools;

use App\Mcp\Permission;
use App\Models\Transaction;
use App\Services\TransactionSearch;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Finds transactions, the newest first. All filters are optional. Transactions in locked accounts are left out. For totals over a period, use get_summary instead of adding these up.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
class SearchTransactions extends MoneyTool
{
    private const PER_PAGE = 25;

    protected function permissions(): array
    {
        return [Permission::ViewTransactions];
    }

    public function handle(Request $request, TransactionSearch $search): ResponseFactory
    {
        $filters = $request->validate([
            'account_id' => ['nullable', 'string'],
            'type' => ['nullable', 'in:income,expense,transfer'],
            'search' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $this->refuseLocked($filters['account_id'] ?? null);

        $found = $search->query($filters)
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? self::PER_PAGE, page: $filters['page'] ?? 1);

        return Response::structured([
            'transactions' => $found->getCollection()->map(fn (Transaction $transaction) => $this->describe($transaction))->all(),
            'found' => $found->total(),
            'page' => $found->currentPage(),
            'pages' => $found->lastPage(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'account_id' => $schema->string()->description('Only this account, including transfers into it. An id from list_accounts.'),
            'type' => $schema->string()->enum(['income', 'expense', 'transfer']),
            'search' => $schema->string()->description('Words in the description or the account name, or an amount.'),
            'date_from' => $schema->string()->description('First day, YYYY-MM-DD.'),
            'date_to' => $schema->string()->description('Last day, YYYY-MM-DD, included.'),
            'page' => $schema->integer()->min(1)->default(1),
            'per_page' => $schema->integer()->min(1)->max(100)->default(self::PER_PAGE),
        ];
    }
}
