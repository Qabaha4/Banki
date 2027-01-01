<?php

use App\Models\Account;
use App\Models\Currency;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    $this->usd = Currency::factory()->create(['code' => 'USD']);
    $this->jod = Currency::factory()->create(['code' => 'JOD']);

    $this->account = fn (Currency $currency, float $balance, array $extra = []) => Account::factory()->create([
        'user_id' => $this->user->id,
        'currency_id' => $currency->id,
        'initial_balance' => $balance,
        'balance' => $balance,
    ] + $extra);

    $this->record = fn (Account $account, string $type, float $amount, array $extra = []) => Transaction::create([
        'account_id' => $account->id,
        'type' => $type,
        'amount' => $amount,
        'transaction_date' => now()->subHour(),
    ] + $extra);
});

test('balances are added up within each currency', function (string $route) {
    ($this->account)($this->usd, 100);
    ($this->account)($this->usd, 50.5);
    ($this->account)($this->jod, 20.125);

    $this->get(route($route))->assertInertia(fn (Assert $page) => $page
        ->has('balances.totals', 2)
        ->where('balances.totals.0.currency.code', 'USD')
        ->where('balances.totals.0.total', 150.5)
        ->where('balances.totals.0.accounts', 2)
        ->where('balances.totals.1.currency.code', 'JOD')
        ->where('balances.totals.1.total', 20.125)
        ->where('balances.left_out', 0));
})->with(['dashboard', 'report.index']);

test('totals leave out locked and hidden accounts and say how many', function (string $route) {
    $this->user->forceFill(['passcode_hash' => Hash::make('1234')])->save();
    ($this->account)($this->usd, 100);
    ($this->account)($this->usd, 7, ['hide_balance' => true]);
    ($this->account)($this->jod, 20, ['is_locked' => true]);

    $this->get(route($route))->assertInertia(fn (Assert $page) => $page
        ->has('balances.totals', 1)
        ->where('balances.totals.0.total', 100)
        ->where('balances.left_out', 2));

    $this->withSession(['passcode_verified' => true])
        ->get(route($route))
        ->assertInertia(fn (Assert $page) => $page
            ->has('balances.totals', 2)
            ->where('balances.left_out', 1));
})->with(['dashboard', 'report.index']);

test('income and expenses are added up within each currency', function () {
    $dollars = ($this->account)($this->usd, 1000);
    $dinars = ($this->account)($this->jod, 1000);

    ($this->record)($dollars, 'income', 10);
    ($this->record)($dollars, 'expense', 4);
    ($this->record)($dollars, 'expense', 2.5);
    ($this->record)($dinars, 'expense', 3.125);
    ($this->record)($dollars, 'transfer', 99, ['transfer_to_account_id' => $dinars->id, 'converted_amount' => 70]);

    $this->get(route('transactions.index'))->assertInertia(fn (Assert $page) => $page
        ->has('stats.totals', 2)
        ->where('stats.totals.0.currency.code', 'USD')
        ->where('stats.totals.0.income', 10)
        ->where('stats.totals.0.expenses', 6.5)
        ->where('stats.totals.1.income', 0)
        ->where('stats.totals.1.expenses', 3.125)
        ->where('stats.transfers', 1));
});

test('totals cover every page of results and follow the filters', function () {
    $dollars = ($this->account)($this->usd, 1000);

    foreach (range(1, 22) as $ignored) {
        ($this->record)($dollars, 'expense', 1, ['description' => 'coffee']);
    }
    ($this->record)($dollars, 'expense', 50, ['description' => 'shoes']);

    $this->get(route('transactions.index', ['search' => 'coffee']))->assertInertia(fn (Assert $page) => $page
        ->has('transactions.data', 20)
        ->where('stats.totals.0.expenses', 22));
});

test('older transactions are listed without choosing dates', function () {
    ($this->record)(($this->account)($this->usd, 1000), 'expense', 5, ['transaction_date' => now()->subYear()]);

    $this->get(route('transactions.index'))->assertInertia(fn (Assert $page) => $page->has('transactions.data', 1));
});
