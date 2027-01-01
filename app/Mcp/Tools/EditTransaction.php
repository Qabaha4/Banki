<?php

namespace App\Mcp\Tools;

use App\Http\Requests\TransactionRequest;
use App\Mcp\Permission;
use App\Mcp\Tools\Concerns\ConvertsCurrencies;
use App\Models\Account;
use App\Models\Transaction;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;

#[Description('Changes a transaction. Send its id and only what should change. Income can become an expense and the other way round, but a transfer stays a transfer. What is in a locked account cannot be changed. The user can restore the earlier version in the activity history of the app.')]
#[IsDestructive]
#[IsIdempotent]
#[IsOpenWorld(false)]
class EditTransaction extends MoneyTool
{
    use ConvertsCurrencies;

    protected function permissions(): array
    {
        return [Permission::EditTransactions];
    }

    public function handle(Request $request): ResponseFactory
    {
        $asked = $request->validate([
            'transaction_id' => ['required', 'string'],
            'type' => ['nullable', 'in:income,expense'],
            'amount' => ['nullable', 'numeric', 'min:0.01'],
            'description' => ['nullable', 'string', 'max:255'],
            'date' => ['nullable', 'string'],
            'account_id' => ['nullable', 'string'],
            'to_account_id' => ['nullable', 'string'],
            'exchange_rate' => ['nullable', 'numeric', 'min:0.000001'],
            'amount_received' => ['nullable', 'numeric', 'min:0.01'],
        ]);

        $transaction = $this->changeableTransaction($asked['transaction_id']);
        $isTransfer = $transaction->type === 'transfer';

        if ($isTransfer && isset($asked['type'])) {
            $this->refuse('A transfer cannot become income or an expense.', 'type');
        }

        if (! $isTransfer && array_intersect_key(array_filter($asked), array_flip(['to_account_id', 'exchange_rate', 'amount_received']))) {
            $this->refuse('Only a transfer has a second account, an exchange rate or an amount received.', 'to_account_id');
        }

        $from = $this->openAccount($asked['account_id'] ?? $transaction->account_id, 'account_id');
        $this->refuseLocked($from->id, $asked['to_account_id'] ?? null);

        $data = [
            'account_id' => $from->id,
            'type' => $asked['type'] ?? $transaction->type,
            'amount' => $asked['amount'] ?? $transaction->amount,
            'description' => array_key_exists('description', $asked) ? $asked['description'] : $transaction->description,
            'transaction_date' => isset($asked['date']) ? $this->moment($asked['date']) : $transaction->getRawOriginal('transaction_date'),
        ];

        if ($isTransfer) {
            $to = $this->openAccount($asked['to_account_id'] ?? $transaction->transfer_to_account_id ?? $this->refuse('The account this went to no longer exists. Give a to_account_id.', 'to_account_id'), 'to_account_id');

            $data = [...$data, 'transfer_to_account_id' => $to->id, ...$this->newConversion($transaction, $from, $to, $data['amount'], $asked)];
        }

        DB::transaction(fn () => $transaction->update(TransactionRequest::check($data)));

        return Response::structured(['saved' => true, 'transaction' => $this->describe($transaction->fresh())]);
    }

    /**
     * The rate the user once gave stays, as long as the currencies do.
     *
     * @param  array<string, mixed>  $asked
     * @return array<string, mixed>
     */
    private function newConversion(Transaction $transaction, Account $from, Account $to, float $amount, array $asked): array
    {
        $rate = $asked['exchange_rate'] ?? null;
        $received = $asked['amount_received'] ?? null;

        $pair = Account::query()->whereKey([$transaction->account_id, $transaction->transfer_to_account_id])->pluck('currency_id', 'id');
        $sameCurrencies = $pair->get($transaction->account_id) === $from->currency_id
            && $pair->get($transaction->transfer_to_account_id) === $to->currency_id;

        if ($rate === null && $received === null && $sameCurrencies && $transaction->converted_amount !== null) {
            if ((float) $transaction->amount === $amount) {
                return $transaction->only(['exchange_rate', 'converted_amount', 'exchange_rate_source']);
            }

            $rate = (float) $transaction->exchange_rate;
        }

        return $this->conversion($from, $to, $amount, $rate, $received);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'transaction_id' => $schema->string()->description('An id from search_transactions, or from when it was added.')->required(),
            'type' => $schema->string()->enum(['income', 'expense']),
            'amount' => $schema->number()->description('Above zero. For a transfer between currencies the earlier rate is kept, unless a new one is sent.'),
            'description' => $schema->string()->max(255),
            'date' => $schema->string()->description('YYYY-MM-DD, or YYYY-MM-DD HH:MM, in the time zone of the user.'),
            'account_id' => $schema->string()->description('To move it to another account. For a transfer, the account the money leaves.'),
            'to_account_id' => $schema->string()->description('Transfers only: the account the money goes to.'),
            'exchange_rate' => $schema->number()->description('Transfers between currencies only, as the user said it. Send this or amount_received.'),
            'amount_received' => $schema->number()->description('Transfers between currencies only, as the user said it. Send this or exchange_rate.'),
        ];
    }
}
