<?php

namespace App\Mcp\Tools;

use App\Mcp\Permission;
use App\Models\Account;
use App\Models\AiConnection;
use App\Models\Transaction;
use App\Services\PasscodeService;
use App\Services\ReaderCalendar;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Server\Tool;

/**
 * What every tool shares. An app is only told about the tools it may use, and
 * the others do not answer.
 */
abstract class MoneyTool extends Tool
{
    public function __construct(protected PasscodeService $passcodes, protected ReaderCalendar $calendar) {}

    public function name(): string
    {
        return Str::snake(class_basename($this));
    }

    /**
     * Any one of these opens the tool.
     *
     * @return array<int, Permission>
     */
    abstract protected function permissions(): array;

    public function shouldRegister(): bool
    {
        $connection = AiConnection::current();

        return $connection !== null && array_any($this->permissions(), $connection->allows(...));
    }

    /**
     * @throws ValidationException
     */
    protected function refuse(string $message, string $field = 'request'): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    /**
     * An account of this user that takes new entries. Locked ones do.
     *
     * @throws ValidationException
     */
    protected function openAccount(string $id, string $field): Account
    {
        $account = Account::with('currency')->find($id)
            ?? $this->refuse("There is no account with the id {$id}. Call list_accounts to see the ids.", $field);

        if (! $account->is_active) {
            $this->refuse("The account \"{$account->name}\" is inactive. The user has to make it active in the app first.", $field);
        }

        return $account;
    }

    /**
     * A transaction that can be changed: nothing about it is locked or inactive.
     *
     * @throws ValidationException
     */
    protected function changeableTransaction(string $id): Transaction
    {
        $transaction = Transaction::find($id)
            ?? $this->refuse("There is no transaction with the id {$id}.", 'transaction_id');

        $this->refuseLocked($transaction->account_id, $transaction->transfer_to_account_id);

        if (Account::anyInactive($transaction->account_id, $transaction->transfer_to_account_id)) {
            $this->refuse('This transaction belongs to an inactive account. The user has to make it active in the app first.', 'transaction_id');
        }

        return $transaction;
    }

    /**
     * @throws ValidationException
     */
    protected function refuseLocked(?string ...$accountIds): void
    {
        if ($this->passcodes->touchesLockedAccount(...$accountIds)) {
            $this->refuse('This involves a locked account. Only the user can see or change what is in it, in the app. Do not ask for the passcode.');
        }
    }

    /**
     * The moment meant by a date on the user's calendar, as it is stored. Today
     * means now, and another day without a time means the middle of it.
     *
     * @throws ValidationException
     */
    protected function moment(?string $date): string
    {
        $now = $this->calendar->now();

        $moment = match (true) {
            $date === null, $date === $now->toDateString() => $now,
            Carbon::hasFormat($date, 'Y-m-d') => Carbon::createFromFormat('!Y-m-d', $date, $now->timezone)->setTime(12, 0),
            Carbon::hasFormat($date, 'Y-m-d H:i') => Carbon::createFromFormat('!Y-m-d H:i', $date, $now->timezone),
            default => $this->refuse('Give the date as YYYY-MM-DD, or as YYYY-MM-DD HH:MM.', 'date'),
        };

        return $moment->copy()->utc()->format('Y-m-d H:i:s');
    }

    /**
     * What an app gets to read about a transaction. Never a balance.
     *
     * @return array<string, mixed>
     */
    protected function describe(Transaction $transaction): array
    {
        $transaction->loadMissing(Transaction::PARTIES);
        $crossesCurrencies = $transaction->converted_amount !== null;

        return [
            'id' => $transaction->id,
            'type' => $transaction->type,
            'amount' => (float) $transaction->amount,
            'currency' => $transaction->account?->currency?->code,
            'description' => $transaction->description,
            'date' => Carbon::parse($transaction->transaction_date)->timezone($this->calendar->timezone())->format('Y-m-d H:i'),
            'account' => ['id' => $transaction->account_id, 'name' => $transaction->account?->name],
            ...$transaction->type === 'transfer' ? [
                'to_account' => ['id' => $transaction->transfer_to_account_id, 'name' => $transaction->transferToAccount?->name],
            ] : [],
            ...$crossesCurrencies ? [
                'exchange_rate' => (float) $transaction->exchange_rate,
                'amount_received' => (float) $transaction->converted_amount,
                'currency_received' => $transaction->transferToAccount?->currency?->code,
            ] : [],
        ];
    }
}
