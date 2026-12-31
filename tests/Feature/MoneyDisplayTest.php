<?php

use App\Models\Account;
use App\Models\Activity;
use App\Models\Currency;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    $this->account = Account::factory()->create([
        'user_id' => $this->user->id,
        'currency_id' => Currency::factory()->create(['code' => 'JOD'])->id,
        'initial_balance' => 1000,
        'balance' => 1000,
    ]);

    $this->spend = fn (float $amount, $when) => Transaction::create([
        'account_id' => $this->account->id,
        'type' => 'expense',
        'amount' => $amount,
        'transaction_date' => $when,
    ]);
});

test('a report for a past period shows the balances of that period', function () {
    ($this->spend)(100, now()->subMonths(3));
    ($this->spend)(50, now()->subDay());

    $this->get(route('accounts.report', [
        'account' => $this->account,
        'start_date' => now()->subMonths(4)->toDateString(),
        'end_date' => now()->subMonths(2)->toDateString(),
    ]))->assertInertia(fn (Assert $page) => $page
        ->where('statistics.opening_balance', 1000)
        ->where('statistics.closing_balance', 900));
});

test('a report up to today still ends on the current balance', function () {
    ($this->spend)(100, now()->subMonths(3));
    ($this->spend)(50, now()->subDay());

    $this->get(route('accounts.report', $this->account))->assertInertia(fn (Assert $page) => $page
        ->where('statistics.opening_balance', 900)
        ->where('statistics.closing_balance', 850));
});

test('activity writes amounts in the account currency', function () {
    ($this->spend)(20.25, now());

    $this->get(route('activity.index', ['subject_type' => Transaction::class]))->assertInertia(fn (Assert $page) => $page
        ->where('activities.data.0.description', fn (string $text) => str_contains($text, 'JOD') && str_contains($text, '20.250') && ! str_contains($text, '$')));
});

test('older activity entries are rewritten in the account currency too', function () {
    $transaction = ($this->spend)(20.25, now());

    Activity::where('subject_id', $transaction->id)->update([
        'description' => 'Created expense of $20.2500',
        'metadata->currency' => null,
    ]);

    $this->get(route('activity.index', ['subject_type' => Transaction::class]))->assertInertia(fn (Assert $page) => $page
        ->where('activities.data.0.description', fn (string $text) => str_contains($text, '20.250') && ! str_contains($text, '$')));
});

test('activity amounts are described in arabic', function () {
    ($this->spend)(20.25, now());

    $this->withSession(['locale' => 'ar'])->get(route('activity.index', ['subject_type' => Transaction::class]))->assertInertia(fn (Assert $page) => $page
        ->where('activities.data.0.description', fn (string $text) => str_contains($text, 'مصروف') && ! str_contains($text, 'expense')));
});

test('changed and deleted entries say what they were', function () {
    $transaction = ($this->spend)(20.25, now());
    $transaction->update(['amount' => 30]);
    $transaction->delete();

    $descriptions = collect($this->get(route('activity.index', ['subject_type' => Transaction::class]))
        ->assertOk()
        ->viewData('page')['props']['activities']['data'])->pluck('description', 'action');

    expect($descriptions['updated'])->toStartWith('Updated expense of')->toContain('30.000')
        ->and($descriptions['deleted'])->toStartWith('Deleted expense of')->toContain('30.000');
});

test('account activity is described in arabic and keeps the account name', function () {
    $this->account->update(['name' => "Sam's cash"]);

    $activity = $this->withSession(['locale' => 'ar'])
        ->get(route('activity.index', ['subject_type' => Account::class, 'action' => 'updated']))
        ->assertOk()
        ->viewData('page')['props']['activities']['data'][0];

    expect($activity['description'])->toContain("Sam's cash")->toContain('الحساب')->not->toContain('Updated')
        ->and($activity['currency'])->toBe('JOD');
});

test('a transaction says what kind of account it was in, for its icon', function () {
    $savings = Account::factory()->create([
        'user_id' => $this->user->id,
        'currency_id' => $this->account->currency_id,
        'type' => 'savings',
    ]);
    $this->account->update(['type' => 'cash']);

    Transaction::create([
        'account_id' => $this->account->id,
        'transfer_to_account_id' => $savings->id,
        'type' => 'transfer',
        'amount' => 20,
        'transaction_date' => now(),
    ]);

    foreach (['transactions.index' => 'transactions.data.0', 'dashboard' => 'recentTransactions.0'] as $page => $entry) {
        $this->get(route($page))->assertInertia(fn (Assert $page) => $page
            ->where("{$entry}.account.type", 'cash')
            ->where("{$entry}.transfer_to_account.type", 'savings'));
    }
});
