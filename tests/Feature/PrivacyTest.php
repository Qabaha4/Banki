<?php

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Currency;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/*
 * The locked account opens with 900,000. Its balance (899,964.58) and opening
 * figure must never leave the server until the passcode has been entered.
 */
beforeEach(function () {
    $this->withoutVite();
    $this->user = User::factory()->create(['passcode_hash' => Hash::make('1234')]);
    $this->actingAs($this->user);

    $currency = Currency::factory()->create(['code' => 'USD']);
    $make = fn (string $name, float $opening, array $extra = []) => Account::factory()->create([
        'user_id' => $this->user->id,
        'currency_id' => $currency->id,
        'name' => $name,
        'initial_balance' => $opening,
        'balance' => $opening,
    ] + $extra);

    $this->open = $make('Open account', 1000);
    $this->vault = $make('Vault', 900000, ['is_locked' => true]);

    $record = fn (array $attributes) => Transaction::create($attributes + ['transaction_date' => now()->subHour()]);

    $this->secret = $record(['account_id' => $this->vault->id, 'type' => 'expense', 'amount' => 42.42, 'description' => 'secret purchase']);
    $this->toVault = $record(['account_id' => $this->open->id, 'transfer_to_account_id' => $this->vault->id, 'type' => 'transfer', 'amount' => 7, 'description' => 'to the vault']);
    $record(['account_id' => $this->open->id, 'type' => 'expense', 'amount' => 3, 'description' => 'groceries']);
});

/** Every place that lists accounts or transactions. */
dataset('screens', [
    'dashboard' => fn () => route('dashboard'),
    'accounts' => fn () => route('accounts.index'),
    'balance range filter' => fn () => route('accounts.index', ['balance_min' => 899000]),
    'open account' => fn () => route('accounts.show', $this->open),
    'open account report' => fn () => route('accounts.report', $this->open),
    'locked account' => fn () => route('accounts.show', $this->vault),
    'locked account report' => fn () => route('accounts.report', $this->vault),
    'transactions' => fn () => route('transactions.index'),
    'reports' => fn () => route('report.index'),
    'activity' => fn () => route('activity.index'),
    'search by account' => fn () => route('search', ['query' => 'Vault']),
    'search by purchase' => fn () => route('search', ['query' => 'purchase']),
]);

/** The page data as the browser receives it. */
function payload(string $url): string
{
    $response = test()->get($url)->assertOk();
    $data = json_decode(json_encode(str_contains($url, '/search') ? $response->json() : $response->viewData('page')), true);

    return json_encode($data);
}

test('a locked account gives nothing away', function (string $url) {
    expect(payload($url))
        ->not->toContain('secret purchase')
        ->not->toContain('899964')
        ->not->toContain('900000')
        ->not->toContain('42.42');
})->with('screens');

test('the passcode opens a locked account for the session', function () {
    $this->withSession(['passcode_verified' => true]);

    expect(payload(route('transactions.index')))->toContain('secret purchase')
        ->and(payload(route('accounts.show', $this->vault)))->toContain('899964');
});

test('a lock does nothing until a passcode exists', function () {
    $this->user->forceFill(['passcode_hash' => null])->save();

    expect(payload(route('transactions.index')))->toContain('secret purchase');
});

test('a transfer between an open and a locked account stays in the open ledger', function () {
    expect(payload(route('transactions.index')))->toContain('to the vault');
});

test('totals on the transactions page leave out hidden entries', function () {
    $this->get(route('transactions.index'))
        ->assertInertia(fn (Assert $page) => $page->where('stats.totals.0.expenses', 3));
});

test('a locked transaction cannot be changed or deleted without the passcode', function (string $which) {
    $transaction = $this->{$which};

    $this->put(route('transactions.update', $transaction), [
        'account_id' => $this->open->id,
        'type' => 'expense',
        'amount' => 1,
        'transaction_date' => now()->toDateTimeString(),
    ])->assertSessionHasErrors('passcode');

    $this->delete(route('transactions.destroy', $transaction))->assertSessionHasErrors('passcode');

    expect((float) Transaction::find($transaction->id)->amount)->not->toBe(1.0);
})->with(['secret', 'toVault']);

test('an entry cannot be moved into a locked account without the passcode', function () {
    $transaction = Transaction::where('description', 'groceries')->first();

    $this->put(route('transactions.update', $transaction), [
        'account_id' => $this->vault->id,
        'type' => 'expense',
        'amount' => 3,
        'transaction_date' => now()->toDateTimeString(),
    ])->assertSessionHasErrors('passcode');

    expect($transaction->fresh()->account_id)->toBe($this->open->id);
});

test('the passcode allows a locked transaction to be deleted', function () {
    $this->withSession(['passcode_verified' => true])
        ->delete(route('transactions.destroy', $this->secret))
        ->assertSessionHasNoErrors();

    expect(Transaction::find($this->secret->id))->toBeNull();
});

test('a hidden balance is not sent to search or the reports list', function () {
    $this->open->update(['hide_balance' => true]);

    expect(payload(route('search', ['query' => 'Open account'])))->not->toContain('"balance":990')
        ->and(payload(route('report.index')))->not->toContain('"balance":"990');
});

test('the report of a hidden account sends no balances', function () {
    $this->open->update(['hide_balance' => true]);

    $this->get(route('accounts.report', $this->open))
        ->assertInertia(fn (Assert $page) => $page
            ->where('account.balance', null)
            ->where('statistics.opening_balance', null)
            ->where('statistics.closing_balance', null));

    expect(payload(route('accounts.report', $this->open)))->not->toContain('990.0000');
});

test('two-factor secrets never reach the browser', function () {
    $this->user->forceFill(['two_factor_secret' => encrypt('SECRET'), 'two_factor_recovery_codes' => encrypt('[]')])->save();

    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('auth.user.email', $this->user->email)
        ->missing('auth.user.two_factor_secret')
        ->missing('auth.user.two_factor_recovery_codes'));
});

test('the audit log keeps no secrets', function () {
    AuditLog::query()->delete();

    $this->user->forceFill(['two_factor_secret' => encrypt('SECRET'), 'name' => 'Renamed'])->save();

    $entry = AuditLog::latest('id')->first();

    expect($entry->new_values)->toHaveKey('name', 'Renamed')
        ->not->toHaveKeys(['password', 'passcode_hash', 'two_factor_secret', 'remember_token'])
        ->and($entry->old_values)->not->toHaveKeys(['password', 'passcode_hash', 'two_factor_secret', 'remember_token']);
});

test('the navigation test page is gone', function () {
    $this->get('/navigation-test')->assertNotFound();
});

test('browsing does not use up the unlock attempts', function () {
    foreach (range(1, 8) as $visit) {
        $this->get(route('transactions.index'))->assertOk();
    }

    $this->post(route('passcode.verify'), ['passcode' => '1234'])->assertSessionHasNoErrors();

    expect(session('passcode_verified'))->toBeTrue();
});
