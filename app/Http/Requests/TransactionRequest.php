<?php

namespace App\Http\Requests;

use App\Models\Account;
use Carbon\Carbon;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TransactionRequest extends FormRequest
{
    /**
     * Holds data that did not come from the form to the rules of the form.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public static function check(array $data): array
    {
        $request = static::create('/', 'PUT', $data);
        $request->setContainer(app())->setRedirector(app('redirect'))->validateResolved();

        return $request->transactionData();
    }

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $ownAccount = Rule::exists('accounts', 'id')->where('user_id', Auth::id());
        $active = function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && Account::anyInactive($value)) {
                $fail(__('This account is inactive. Make it active first.'));
            }
        };
        $transfer = Rule::requiredIf($this->input('type') === 'transfer');
        $conversion = Rule::requiredIf($this->isCrossCurrencyTransfer());

        return [
            'account_id' => ['required', 'string', $ownAccount, $active],
            'type' => ['required', 'in:income,expense,transfer'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999999'],
            'description' => ['nullable', 'string', 'max:255'],
            'transaction_date' => ['required', 'date'],
            'transfer_to_account_id' => $this->input('type') === 'transfer'
                ? [$transfer, 'string', 'different:account_id', $ownAccount, $active]
                : ['nullable'],
            'exchange_rate' => [$conversion, 'nullable', 'numeric', 'min:0.000001', 'max:999999999'],
            'converted_amount' => [$conversion, 'nullable', 'numeric', 'min:0.01', 'max:99999999999'],
            'exchange_rate_source' => ['nullable', 'string', 'in:manual,api'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'transfer_to_account_id.required' => __('Choose the account you are transferring to.'),
            'transfer_to_account_id.different' => __('Choose a different account to transfer to.'),
            'exchange_rate.required' => __('Enter the exchange rate for a transfer between currencies.'),
            'converted_amount.required' => __('Enter the amount received in the other currency.'),
        ];
    }

    /**
     * The attributes to save, with every transfer field set or cleared so that
     * nothing stale can keep affecting a balance.
     *
     * @return array<string, mixed>
     */
    public function transactionData(): array
    {
        $data = $this->validated();

        $data['transaction_date'] = Carbon::parse($data['transaction_date'])->format('Y-m-d H:i:s');

        if ($data['type'] !== 'transfer') {
            $data['transfer_to_account_id'] = null;
        }

        if (! $this->isCrossCurrencyTransfer()) {
            $data['exchange_rate'] = null;
            $data['converted_amount'] = null;
            $data['exchange_rate_source'] = null;
        }

        return $data;
    }

    private function isCrossCurrencyTransfer(): bool
    {
        if ($this->input('type') !== 'transfer') {
            return false;
        }

        $currencies = Account::query()
            ->whereIn('id', array_filter([$this->input('account_id'), $this->input('transfer_to_account_id')], 'is_string'))
            ->pluck('currency_id');

        return $currencies->count() === 2 && $currencies->unique()->count() === 2;
    }
}
