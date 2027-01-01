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
        'currency_id' => Currency::factory()->create(['code' => 'USD'])->id,
        'initial_balance' => 1000,
        'balance' => 1000,
    ]);

    $this->spend = fn (string $description, string $storedAt) => Transaction::create([
        'account_id' => $this->account->id,
        'type' => 'expense',
        'amount' => 10,
        'description' => $description,
        'transaction_date' => $storedAt,
    ]);
});

test('a day covers the hours it has on the reader\'s clock', function (string $timezone, string $before, string $first, string $last, string $after) {
    ($this->spend)('before', $before);
    ($this->spend)('first', $first);
    ($this->spend)('last', $last);
    ($this->spend)('after', $after);

    $this->withUnencryptedCookie('timezone', $timezone)
        ->get(route('transactions.index', ['date_from' => '2026-03-10', 'date_to' => '2026-03-10']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('transactions.data', 2)
            ->where('transactions.data.0.description', 'last')
            ->where('transactions.data.1.description', 'first'));
})->with([
    'east of London' => ['Asia/Amman', '2026-03-09 20:59:59', '2026-03-09 21:00:00', '2026-03-10 20:59:59', '2026-03-10 21:00:00'],
    'west of London' => ['America/New_York', '2026-03-10 03:59:59', '2026-03-10 04:00:00', '2026-03-11 03:59:59', '2026-03-11 04:00:00'],
    'unknown zone uses the server\'s days' => ['Mars/Base', '2026-03-09 23:59:59', '2026-03-10 00:00:00', '2026-03-10 23:59:59', '2026-03-11 00:00:00'],
]);

test('activity is filtered by the reader\'s days', function (string $serverTimezone, string $storedAt) {
    config(['app.timezone' => $serverTimezone]);
    Activity::query()->delete();
    $entry = Activity::log('passcode_set', null, $this->user, 'Set app passcode', null, 'passcode');
    // 01:30 on March 10 in Amman, as each server writes it down.
    Activity::query()->toBase()->where('id', $entry->id)->update(['created_at' => $storedAt]);

    $count = fn (string $day): int => $this->withUnencryptedCookie('timezone', 'Asia/Amman')
        ->get(route('activity.index', ['date_from' => $day, 'date_to' => $day]))
        ->viewData('page')['props']['activities']['total'];

    expect($count('2026-03-10'))->toBe(1)->and($count('2026-03-09'))->toBe(0);
})->with([
    'server on UTC' => ['UTC', '2026-03-09 22:30:00'],
    'server elsewhere' => ['Asia/Tokyo', '2026-03-10 07:30:00'],
]);

test('a report covers the reader\'s days and still adds up', function () {
    ($this->spend)('before', '2026-03-09 20:00:00');
    ($this->spend)('early', '2026-03-09 22:00:00');
    ($this->spend)('after', '2026-03-10 22:00:00');

    $this->withUnencryptedCookie('timezone', 'Asia/Amman')
        ->get(route('accounts.report', ['account' => $this->account, 'start_date' => '2026-03-10', 'end_date' => '2026-03-10']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('transactions', 1)
            ->where('transactions.0.description', 'early')
            ->where('startDate', '2026-03-10')
            ->where('endDate', '2026-03-10')
            ->where('statistics.opening_balance', 990)
            ->where('statistics.closing_balance', 980));
});

test('a report without dates ends on the reader\'s today', function () {
    $this->travelTo('2026-03-09 22:30:00');

    $this->withUnencryptedCookie('timezone', 'Asia/Amman')
        ->get(route('accounts.report', $this->account))
        ->assertInertia(fn (Assert $page) => $page->where('startDate', '2026-02-10')->where('endDate', '2026-03-10'));
});

test('a date that makes no sense is ignored', function (string $route) {
    $this->get(route($route, ['account' => $this->account, 'date_from' => 'soon', 'start_date' => 'soon']))->assertOk();
})->with(['transactions.index', 'activity.index', 'accounts.report']);
