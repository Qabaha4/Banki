<?php

namespace App\Mcp\Tools;

use App\Mcp\Permission;
use App\Mcp\Tools\Concerns\AddsTransactions;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;

#[Description('Adds income or an expense to an account. The amount is in the currency of that account. If it is unclear which account the user means, ask. To move money between two accounts, use add_transfer.')]
#[IsDestructive(false)]
#[IsOpenWorld(false)]
class AddTransaction extends MoneyTool
{
    use AddsTransactions;

    protected function permissions(): array
    {
        return [Permission::AddEntries];
    }

    public function handle(Request $request): ResponseFactory
    {
        $asked = $request->validate([
            'account_id' => ['required', 'string'],
            'type' => ['required', 'in:income,expense'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'description' => ['nullable', 'string', 'max:255'],
            'date' => ['nullable', 'string'],
            'add_again' => ['nullable', 'boolean'],
        ]);

        $account = $this->openAccount($asked['account_id'], 'account_id');

        return $this->add([
            'account_id' => $account->id,
            'type' => $asked['type'],
            'amount' => $asked['amount'],
            'description' => $asked['description'] ?? null,
            'transaction_date' => $this->moment($asked['date'] ?? null),
        ], Arr::except($asked, 'add_again'), $asked['add_again'] ?? false);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'account_id' => $schema->string()->description('An id from list_accounts.')->required(),
            'type' => $schema->string()->enum(['income', 'expense'])->required(),
            'amount' => $schema->number()->description('Always above zero, for expenses too.')->required(),
            'description' => $schema->string()->description('What it was for, in the words and language of the user.')->max(255),
            'date' => $schema->string()->description('YYYY-MM-DD, or YYYY-MM-DD HH:MM, in the time zone of the user. Now when left out.'),
            'add_again' => $schema->boolean()->description('Only when the user confirms that a second, identical transaction is meant.'),
        ];
    }
}
