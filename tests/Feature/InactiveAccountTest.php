<?php

use App\Models\Account;
use App\Models\Currency;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->usd = Currency::factory()->create(['code' => 'USD']);

    $make = fn (string $name) => Account::factory()->create([
        'user_id' => $this->user->id,
        'currency_id' => $this->usd->id,
        'name' => $name,
        'initial_balance' => 500,
        'balance' => 500,
    ]);

    $this->open = $make('Everyday');
    $this->closed = $make('Old card');

    $this->enter = fn (array $values = []) => Transaction::create([
        'account_id' => $this->closed->id,
        'type' => 'expense',
        'amount' => 20,
        'transaction_date' => now(),
        ...$values,
    ]);

    $this->values = fn (array $values = []) => [
        'account_id' => $this->open->id,
        'type' => 'expense',
        'amount' => 5,
        'transaction_date' => now()->toDateTimeString(),
        ...$values,
    ];

    $this->close = fn () => $this->closed->update(['is_active' => false]);
    $this->balances = fn () => [(float) $this->open->fresh()->balance, (float) $this->closed->fresh()->balance];
});

test('an account is made inactive and active again', function () {
    $this->put(route('accounts.active', $this->closed), ['is_active' => false])->assertSessionHas('success');
    expect($this->closed->fresh()->is_active)->toBeFalse();

    $this->put(route('accounts.active', $this->closed), ['is_active' => true])->assertSessionHas('success');
    expect($this->closed->fresh()->is_active)->toBeTrue();
});

test('both ways need the passcode when there is one', function (bool $active) {
    $this->user->update(['passcode_hash' => Hash::make('1234')]);
    $this->closed->update(['is_active' => ! $active]);

    foreach ([[], ['passcode' => '9999']] as $wrong) {
        $this->put(route('accounts.active', $this->closed), ['is_active' => $active, ...$wrong])->assertSessionHasErrors('passcode');
    }
    expect($this->closed->fresh()->is_active)->toBe(! $active);

    $this->put(route('accounts.active', $this->closed), ['is_active' => $active, 'passcode' => '1234'])->assertSessionHasNoErrors();
    expect($this->closed->fresh()->is_active)->toBe($active);
})->with([true, false]);

test('guessing the passcode this way is slowed down', function () {
    $this->user->update(['passcode_hash' => Hash::make('1234')]);

    foreach (range(1, 5) as $try) {
        $this->put(route('accounts.active', $this->closed), ['is_active' => false, 'passcode' => '9999']);
    }

    $this->put(route('accounts.active', $this->closed), ['is_active' => false, 'passcode' => '1234'])
        ->assertSessionHasErrors(['passcode' => 'too_many_attempts']);
    expect($this->closed->fresh()->is_active)->toBeTrue();
});

test('someone else\'s account cannot be changed', function () {
    $this->actingAs(User::factory()->create());

    $this->put(route('accounts.active', $this->closed), ['is_active' => false])->assertNotFound();
    expect(Account::withoutGlobalScopes()->find($this->closed->id)->is_active)->toBeTrue();
});

test('the form does not change it', function () {
    ($this->close)();

    $this->put(route('accounts.update', $this->closed), [
        'name' => 'Renamed', 'type' => 'credit', 'currency_id' => $this->usd->id, 'is_active' => true,
    ])->assertSessionHasNoErrors();

    expect($this->closed->fresh())->name->toBe('Renamed')->is_active->toBeFalse();
});

test('nothing can be added to it or moved into it', function () {
    ($this->close)();

    $this->post(route('transactions.store'), ($this->values)(['account_id' => $this->closed->id]))
        ->assertSessionHasErrors('account_id');
    $this->post(route('transactions.store'), ($this->values)(['type' => 'transfer', 'transfer_to_account_id' => $this->closed->id]))
        ->assertSessionHasErrors('transfer_to_account_id');

    expect(Transaction::count())->toBe(0)->and(($this->balances)())->toBe([500.0, 500.0]);
});

test('its entries stay as they are until it is active again', function (array $entry) {
    $entry = ($this->enter)(array_map(fn ($value) => $value instanceof Closure ? $value->call($this) : $value, $entry));
    ($this->close)();
    $before = ($this->balances)();

    // Moving the entry to an active account would change this one too.
    $this->put(route('transactions.update', $entry), ($this->values)())->assertSessionHasErrors('account_id');
    $this->delete(route('transactions.destroy', $entry))->assertSessionHasErrors('account_id');
    expect(Transaction::count())->toBe(1)->and(($this->balances)())->toBe($before);

    $this->closed->update(['is_active' => true]);
    $this->delete(route('transactions.destroy', $entry))->assertSessionHasNoErrors();
    expect(Transaction::count())->toBe(0);
})->with([
    'an expense' => [[]],
    'a transfer out' => [['type' => 'transfer', 'transfer_to_account_id' => fn () => $this->open->id]],
    'a transfer in' => [['type' => 'transfer', 'account_id' => fn () => $this->open->id, 'transfer_to_account_id' => fn () => $this->closed->id]],
]);

test('an active account\'s entry cannot be moved into it', function () {
    $entry = ($this->enter)(['account_id' => $this->open->id]);
    ($this->close)();

    $this->put(route('transactions.update', $entry), ($this->values)(['account_id' => $this->closed->id]))->assertSessionHasErrors('account_id');
    expect($entry->fresh()->account_id)->toBe($this->open->id);
});

test('a deleted entry is not put back into it', function () {
    $entry = ($this->enter)();
    $this->delete(route('transactions.destroy', $entry));
    ($this->close)();

    $this->post(route('transactions.restore', $entry->id))->assertSessionHasErrors('account_id');
    expect(Transaction::count())->toBe(0);
});

test('it leaves the total and the dashboard, and is not counted as left out', function () {
    ($this->close)();

    $this->get(route('dashboard'))->assertInertia(fn ($page) => $page
        ->has('accounts', 1)
        ->where('accounts.0.name', 'Everyday')
        ->where('accountsCount', 2)
        ->has('balances.totals', 1)
        ->where('balances.totals.0.total', 500)
        ->where('balances.left_out', 0));

    $this->get(route('report.index'))->assertInertia(fn ($page) => $page
        ->has('accounts', 2)
        ->where('balances.totals.0.total', 500));
});

test('it is still found, with its history', function () {
    ($this->enter)(['description' => 'Last purchase']);
    ($this->close)();

    $this->get(route('accounts.show', $this->closed))->assertInertia(fn ($page) => $page
        ->where('account.is_active', false)
        ->has('account.transactions', 1)
        ->where('account.transactions.0.account.is_active', false));
    $this->get(route('accounts.index'))->assertInertia(fn ($page) => $page->has('accounts', 2));
    $this->get(route('transactions.index', ['account_id' => $this->closed->id]))->assertInertia(fn ($page) => $page
        ->has('transactions.data', 1)
        ->has('accounts', 2));
    $this->get(route('accounts.report', $this->closed))->assertInertia(fn ($page) => $page->has('transactions', 1));
    $this->getJson(route('search', ['query' => 'Old']))->assertJsonPath('accounts.0.is_active', false);
});

test('the dashboard adds up this month on the reader\'s calendar', function () {
    $this->travelTo('2026-05-15 12:00:00');
    $day = fn (string $moment, array $values = []) => ($this->enter)(['transaction_date' => $moment, 'account_id' => $this->open->id, ...$values]);
    $day('2026-04-30 20:59:00', ['amount' => 1000]);
    $day('2026-04-30 21:30:00', ['amount' => 7]);
    $day('2026-05-10 09:00:00', ['type' => 'income', 'amount' => 90]);
    $day('2026-05-31 21:30:00', ['amount' => 1000]);
    $day('2026-05-11 09:00:00', ['type' => 'transfer', 'amount' => 50, 'transfer_to_account_id' => $this->closed->id]);

    $this->withUnencryptedCookie('timezone', 'Asia/Amman')->get(route('dashboard'))->assertInertia(fn ($page) => $page
        ->where('month.started', '2026-05-01')
        ->has('month.totals', 1)
        ->where('month.totals.0.income', 90)
        ->where('month.totals.0.expenses', 7));

    $this->user->update(['hide_dashboard_balance' => true]);
    $this->get(route('dashboard'))->assertInertia(fn ($page) => $page->where('month', null)->where('balances', null));
});
