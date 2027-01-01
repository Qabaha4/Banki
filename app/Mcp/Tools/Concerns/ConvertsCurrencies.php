<?php

namespace App\Mcp\Tools\Concerns;

use App\Models\Account;

trait ConvertsCurrencies
{
    /**
     * The rate and the amount received, from whichever of the two was given.
     * A rate is never made up: without either, the user has to be asked.
     *
     * @return array<string, mixed>
     */
    private function conversion(Account $from, Account $to, float $amount, ?float $rate, ?float $received): array
    {
        if ($from->currency_id === $to->currency_id) {
            return [];
        }

        if ($rate !== null && $received !== null) {
            $this->refuse('Send either exchange_rate or amount_received, not both.', 'exchange_rate');
        }

        if ($rate === null && $received === null) {
            $this->refuse("This transfer goes from {$from->currency->code} to {$to->currency->code}. Ask the user for the exchange rate or for the amount received in {$to->currency->code}. Do not guess or look up a rate.", 'exchange_rate');
        }

        return [
            'exchange_rate' => round($rate ?? $received / $amount, 6),
            'converted_amount' => $received ?? round($amount * $rate, 2),
            'exchange_rate_source' => 'manual',
        ];
    }
}
