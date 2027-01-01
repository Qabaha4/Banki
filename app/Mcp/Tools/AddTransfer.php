<?php

namespace App\Mcp\Tools;

use App\Mcp\Permission;
use App\Mcp\Tools\Concerns\AddsTransactions;
use App\Mcp\Tools\Concerns\ConvertsCurrencies;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;

#[Description('Records a transfer between two accounts of the user. It only keeps the books: no real money moves. Between accounts with different currencies, the user has to say the exchange rate or the amount received. Never guess it.')]
#[IsDestructive(false)]
#[IsOpenWorld(false)]
class AddTransfer extends MoneyTool
{
    use AddsTransactions, ConvertsCurrencies;

    protected function permissions(): array
    {
        return [Permission::AddTransfers];
    }

    public function handle(Request $request): ResponseFactory
    {
        $asked = $request->validate([
            'from_account_id' => ['required', 'string'],
            'to_account_id' => ['required', 'string', 'different:from_account_id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'exchange_rate' => ['nullable', 'numeric', 'min:0.000001'],
            'amount_received' => ['nullable', 'numeric', 'min:0.01'],
            'description' => ['nullable', 'string', 'max:255'],
            'date' => ['nullable', 'string'],
            'add_again' => ['nullable', 'boolean'],
        ]);

        $from = $this->openAccount($asked['from_account_id'], 'from_account_id');
        $to = $this->openAccount($asked['to_account_id'], 'to_account_id');

        return $this->add([
            'account_id' => $from->id,
            'transfer_to_account_id' => $to->id,
            'type' => 'transfer',
            'amount' => $asked['amount'],
            'description' => $asked['description'] ?? null,
            'transaction_date' => $this->moment($asked['date'] ?? null),
            ...$this->conversion($from, $to, $asked['amount'], $asked['exchange_rate'] ?? null, $asked['amount_received'] ?? null),
        ], Arr::except($asked, 'add_again'), $asked['add_again'] ?? false);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'from_account_id' => $schema->string()->description('The account the money leaves. An id from list_accounts.')->required(),
            'to_account_id' => $schema->string()->description('The account the money goes to. An id from list_accounts.')->required(),
            'amount' => $schema->number()->description('What leaves the first account, in its currency. Above zero.')->required(),
            'exchange_rate' => $schema->number()->description('Only between currencies: how much of the second currency one unit of the first gives, as the user said it. Send this or amount_received.'),
            'amount_received' => $schema->number()->description('Only between currencies: what arrives in the second account, in its currency, as the user said it. Send this or exchange_rate.'),
            'description' => $schema->string()->description('What it was for, in the words and language of the user.')->max(255),
            'date' => $schema->string()->description('YYYY-MM-DD, or YYYY-MM-DD HH:MM, in the time zone of the user. Now when left out.'),
            'add_again' => $schema->boolean()->description('Only when the user confirms that a second, identical transfer is meant.'),
        ];
    }
}
