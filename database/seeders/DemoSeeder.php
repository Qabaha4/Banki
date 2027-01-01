<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Currency;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * One person with every kind of account and six months of entries, counted
 * back from today so the current month always has something in it.
 */
class DemoSeeder extends Seeder
{
    public const EMAIL = 'demo@example.com';

    public const PASSCODE = '1234';

    /** Name => type, currency, opening balance and anything special. */
    private const ACCOUNTS = [
        'Everyday' => ['checking', 'USD', 1200],
        'Savings' => ['savings', 'USD', 4000],
        'Cash' => ['cash', 'USD', 150],
        'Credit card' => ['credit', 'USD', 0],
        'Investments' => ['investment', 'USD', 2500],
        'Euro travel' => ['savings', 'EUR', 300, ['hide_balance' => true]],
        'Dinar savings' => ['savings', 'JOD', 500, ['is_locked' => true]],
        'Old card' => ['credit', 'USD', 0],
    ];

    /** Day of the month, account, type, amount, description. */
    private const MONTHLY = [
        [1, 'Everyday', 'income', 3200, 'Salary'],
        [2, 'Everyday', 'expense', 950, 'Rent'],
        [6, 'Everyday', 'expense', 35, 'Internet'],
        [8, 'Everyday', 'expense', 71.4, 'Electricity'],
        [10, 'Everyday', 'expense', 18.5, 'Phone plan'],
        [12, 'Credit card', 'expense', 11.99, 'Music subscription'],
        [18, 'Investments', 'income', 23.75, 'Dividend'],
    ];

    /** Day of the month, from, to, amount, description, exchange rate. */
    private const TRANSFERS = [
        [3, 'Everyday', 'Savings', 400, 'Monthly savings', null],
        [4, 'Everyday', 'Cash', 220, 'Cash withdrawal', null],
        [5, 'Everyday', 'Investments', 200, 'Monthly investment', null],
        [15, 'Everyday', 'Dinar savings', 150, 'Dinar savings', 0.709],
        [20, 'Everyday', 'Euro travel', 100, 'Travel fund', 0.92],
        [25, 'Everyday', 'Credit card', 420, 'Card payment', null],
    ];

    /** Every how many days, account, description, amounts used in turn. */
    private const REGULAR = [
        [4, 'Credit card', 'Groceries', [46.2, 58.75, 39.9, 64.1]],
        [9, 'Credit card', 'Fuel', [38, 41.5]],
        [3, 'Cash', 'Coffee', [3.5, 4.25, 3.75]],
        [7, 'Cash', 'Lunch out', [14, 18.5, 12.75]],
        [13, 'Cash', 'Taxi', [8, 11.5]],
        [40, 'Euro travel', 'Train tickets', [42.6, 29.9]],
    ];

    public function run(): void
    {
        // The password here is known to anyone who reads this file.
        if (app()->isProduction()) {
            return;
        }

        $this->call(CurrencySeeder::class);

        $user = User::withTrashed()->firstOrCreate(['email' => self::EMAIL], [
            'name' => 'Demo User',
            'password' => Hash::make('password'),
            'role' => 'user',
            'email_verified_at' => now(),
            'passcode_hash' => Hash::make(self::PASSCODE),
            'passcode_length' => strlen(self::PASSCODE),
        ]);

        if ($user->trashed() || $user->accounts()->exists()) {
            return;
        }

        $today = now()->toImmutable();
        $start = $today->startOfMonth()->subMonths(5);

        // Signed in, so that the activity page fills up as it would in use.
        Auth::setUser($user);

        try {
            DB::transaction(function () use ($start, $today): void {
                $accounts = Carbon::withTestNow($start, fn (): Collection => $this->openAccounts());

                foreach ($this->entries($start, $today) as $entry) {
                    Carbon::withTestNow($entry['at'], fn () => $this->record($entry, $accounts));
                }

                Carbon::withTestNow($start->addMonths(2), fn () => $accounts['Old card']->refresh()->update(['is_active' => false]));
            });
        } finally {
            Auth::forgetUser();
        }
    }

    /**
     * @return Collection<string, Account>
     */
    private function openAccounts(): Collection
    {
        $currencies = Currency::withTrashed()->pluck('id', 'code');

        return collect(self::ACCOUNTS)->map(fn (array $account, string $name): Account => Account::create([
            'name' => $name,
            'type' => $account[0],
            'currency_id' => $currencies[$account[1]],
            'initial_balance' => $account[2],
            'balance' => $account[2],
            'is_active' => true,
            ...$account[3] ?? [],
        ]));
    }

    /**
     * Everything that happened up to now, oldest first.
     *
     * @return Collection<int, array{at: CarbonInterface, account: string, type: string, amount: float|int, description: string, to?: string, rate?: float|null}>
     */
    private function entries(CarbonInterface $start, CarbonInterface $today): Collection
    {
        $entries = collect([
            ['at' => $start->addDays(9)->setTime(17, 20), 'account' => 'Old card', 'type' => 'expense', 'amount' => 89, 'description' => 'Headphones'],
            ['at' => $start->addDays(40)->setTime(10, 5), 'account' => 'Everyday', 'type' => 'transfer', 'amount' => 89, 'description' => 'Pay off old card', 'to' => 'Old card', 'rate' => null],
        ]);

        for ($month = $start; $month <= $today; $month = $month->addMonth()) {
            foreach (self::MONTHLY as [$day, $account, $type, $amount, $description]) {
                $entries->push(['at' => $month->setDay($day)->setTime(9, 0), 'account' => $account, 'type' => $type, 'amount' => $amount, 'description' => $description]);
            }

            foreach (self::TRANSFERS as [$day, $from, $to, $amount, $description, $rate]) {
                $entries->push(['at' => $month->setDay($day)->setTime(11, 30), 'account' => $from, 'type' => 'transfer', 'amount' => $amount, 'description' => $description, 'to' => $to, 'rate' => $rate]);
            }
        }

        foreach (self::REGULAR as $index => [$days, $account, $description, $amounts]) {
            for ($turn = 0, $at = $today->subMinutes(35 + 95 * $index); $at >= $start; $turn++, $at = $at->subDays($days)) {
                $entries->push(['at' => $at, 'account' => $account, 'type' => 'expense', 'amount' => $amounts[$turn % count($amounts)], 'description' => $description]);
            }
        }

        return $entries->where('at', '<=', $today)->sortBy('at')->values();
    }

    /**
     * @param  array{at: CarbonInterface, account: string, type: string, amount: float|int, description: string, to?: string, rate?: float|null}  $entry
     * @param  Collection<string, Account>  $accounts
     */
    private function record(array $entry, Collection $accounts): void
    {
        $rate = $entry['rate'] ?? null;

        Transaction::create([
            'account_id' => $accounts[$entry['account']]->id,
            'type' => $entry['type'],
            'amount' => $entry['amount'],
            'description' => $entry['description'],
            'transaction_date' => $entry['at']->utc(),
            'transfer_to_account_id' => isset($entry['to']) ? $accounts[$entry['to']]->id : null,
            'exchange_rate' => $rate,
            'converted_amount' => $rate ? round($entry['amount'] * $rate, 3) : null,
            'exchange_rate_source' => $rate ? 'manual' : null,
        ]);
    }
}
