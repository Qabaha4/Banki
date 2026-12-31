<?php

namespace App\Services;

use App\Http\Requests\TransactionRequest;
use App\Models\Account;
use App\Models\Activity;
use App\Models\Currency;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Puts an account or a transaction back to how it was before an edit, going
 * by what the history recorded. Only what that edit changed is put back.
 */
class EditRestorer
{
    private const FIELDS = [
        Account::class => ['name', 'currency_id', 'type', 'description', 'is_active', 'is_locked', 'hide_balance'],
        Transaction::class => [
            'account_id', 'type', 'amount', 'description', 'transaction_date', 'transfer_to_account_id',
            'exchange_rate', 'converted_amount', 'exchange_rate_source',
        ],
    ];

    /**
     * Marks each entry that is an edit: "ready" can be restored, "done" is
     * already back to how it was, null cannot be restored.
     *
     * @param  Collection<int, Activity>  $activities
     */
    public function mark(Collection $activities): void
    {
        $edits = $activities->filter(fn (Activity $activity) => $this->isEdit($activity));
        $records = collect(array_keys(self::FIELDS))->mapWithKeys(fn (string $type) => [
            $type => $type::query()->findMany($edits->where('subject_type', $type)->pluck('subject_id')->unique())->keyBy('id'),
        ]);

        foreach ($activities as $activity) {
            $record = $edits->contains($activity) ? $records[$activity->subject_type]->get($activity->subject_id) : null;
            $before = $record ? $this->before($activity) : null;

            $activity->setAttribute('restorable', $before === null ? null : ($this->differs($record, $before) ? 'ready' : 'done'));
        }
    }

    /**
     * What the edit changed, as it was before: ready to save.
     *
     * @return array<string, mixed>|null
     */
    public function before(Activity $activity): ?array
    {
        if (! $this->isEdit($activity)) {
            return null;
        }

        $fields = self::FIELDS[$activity->subject_type];
        $before = $activity->metadata['before'] ?? $this->readBack($activity->metadata['changes']);

        return $before === null ? null : (array_intersect_key($before, array_flip($fields)) ?: null);
    }

    /**
     * @param  array<string, mixed>  $before
     */
    public function differs(Model $record, array $before): bool
    {
        return (clone $record)->forceFill($before)->isDirty(array_keys($before));
    }

    /**
     * @param  array<string, mixed>  $before
     *
     * @throws ValidationException
     */
    public function restore(Account|Transaction $record, array $before): void
    {
        $data = $record instanceof Transaction
            ? $this->checkedTransaction($record, $before)
            : $this->checkedAccount($record, $before);

        DB::transaction(function () use ($record, $data): void {
            $record->update($data);

            // The edit has just been logged like any other. Say what it was.
            $entry = Activity::query()
                ->where('subject_type', $record::class)
                ->where('subject_id', $record->id)
                ->latest('id')
                ->first();

            $entry?->update([
                'action' => 'restored',
                'description' => preg_replace('/^Updated/', 'Restored', $entry->description),
            ]);
        });
    }

    private function isEdit(Activity $activity): bool
    {
        return isset(self::FIELDS[$activity->subject_type])
            && in_array($activity->action, ['updated', 'restored'], true)
            && ! empty($activity->metadata['changes']);
    }

    /**
     * Other fields may have changed since, so the whole is checked again by
     * the rules of the form.
     *
     * @param  array<string, mixed>  $before
     * @return array<string, mixed>
     */
    private function checkedTransaction(Transaction $transaction, array $before): array
    {
        $current = array_intersect_key($transaction->getRawOriginal(), array_flip(self::FIELDS[Transaction::class]));
        $data = [...$current, ...$before];

        $rate = (float) ($data['exchange_rate'] ?? 0);
        $received = round((float) $data['amount'] * $rate, 2);

        // The amount and what arrived can come from different edits.
        if ($rate > 0 && abs($received - (float) $data['converted_amount']) > max(0.01, $received * 0.001)) {
            $data['converted_amount'] = $received;
        }

        $request = TransactionRequest::create('/', 'PUT', $data);
        $request->setContainer(app())->setRedirector(app('redirect'))->validateResolved();

        return $request->transactionData();
    }

    /**
     * @param  array<string, mixed>  $before
     * @return array<string, mixed>
     */
    private function checkedAccount(Account $account, array $before): array
    {
        validator($before, [
            'name' => ['sometimes', Rule::unique('accounts')->where('user_id', $account->user_id)->ignore($account->id)],
            'currency_id' => ['sometimes', Rule::exists('currencies', 'id')],
        ], [
            'name.unique' => __('You already have an account with this name.'),
        ])->validate();

        return $before;
    }

    /**
     * Older entries kept only what the reader sees: names in place of numbers.
     *
     * @param  array<string, array{from?: mixed, to?: mixed}>  $changes
     * @return array<string, mixed>|null
     */
    private function readBack(array $changes): ?array
    {
        $before = [];

        foreach ($changes as $field => $change) {
            $value = $change['from'] ?? null;

            if ($value !== null && in_array($field, ['account_id', 'transfer_to_account_id', 'currency_id'], true)) {
                $found = $field === 'currency_id'
                    ? Currency::query()->where('code', $value)->limit(2)->pluck('id')
                    : Account::query()->where('name', $value)->limit(2)->pluck('id');

                // Gone, renamed, or two of the same name: no telling which it was.
                if ($found->count() !== 1) {
                    return null;
                }

                $value = $found->first();
            } elseif ($value !== null && $field === 'transaction_date') {
                $value = Carbon::parse($value)->utc()->format('Y-m-d H:i:s');
            }

            $before[$field] = $value;
        }

        return $before;
    }
}
