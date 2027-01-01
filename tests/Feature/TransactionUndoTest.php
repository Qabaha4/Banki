<?php

use App\Models\Account;
use App\Models\Activity;
use App\Models\Currency;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    $make = fn (string $name, string $code) => Account::factory()->create([
        'user_id' => $this->user->id,
        'name' => $name,
        'currency_id' => Currency::factory()->create(['code' => $code])->id,
        'initial_balance' => 100,
        'balance' => 100,
    ]);
    $this->wallet = $make('Wallet', 'USD');
    $this->dinars = $make('Dinars', 'JOD');

    $this->transfer = Transaction::create([
        'account_id' => $this->wallet->id,
        'transfer_to_account_id' => $this->dinars->id,
        'type' => 'transfer',
        'amount' => 10,
        'exchange_rate' => 0.7,
        'converted_amount' => 7,
        'description' => 'Exchange',
        'transaction_date' => '2026-01-05 10:00:00',
    ]);

    $this->balances = fn (): array => [(float) $this->wallet->fresh()->balance, (float) $this->dinars->fresh()->balance];
    $this->remove = fn () => $this->withHeader('X-Inertia', 'true')->delete(route('transactions.destroy', $this->transfer));
    $this->undo = fn () => $this->post(route('transactions.restore', $this->transfer->id));
});

test('undo puts a deleted transaction back exactly as it was', function () {
    $before = (array) DB::table('transactions')->where('id', $this->transfer->id)->first();

    ($this->remove)()->assertSessionHas('undo', $this->transfer->id);
    expect(($this->balances)())->toBe([100.0, 100.0])->and(Transaction::count())->toBe(0);

    $this->travel(2)->minutes();
    ($this->undo)()->assertSessionHas('success');

    expect((array) DB::table('transactions')->where('id', $this->transfer->id)->first())->toEqual($before)
        ->and(($this->balances)())->toBe([90.0, 107.0]);
});

test('activity says it was deleted and restored, not created again', function () {
    Activity::query()->delete();
    ($this->remove)();
    ($this->undo)();

    expect(Activity::orderBy('id')->pluck('action')->all())->toBe(['deleted', 'restored']);

    $entry = $this->flushHeaders()->withSession(['locale' => 'ar'])->get(route('activity.index', ['search' => 'استعادة']))
        ->viewData('page')['props']['activities']['data'];
    expect($entry)->toHaveCount(1)->and($entry[0]['description'])->toContain('تمت استعادة تحويل');
});

test('undo works once, and only for a while', function () {
    ($this->remove)();
    ($this->undo)()->assertSessionHas('success');
    ($this->undo)()->assertSessionHas('error');
    expect(Transaction::count())->toBe(1);

    ($this->remove)();
    $this->travel(11)->minutes();
    ($this->undo)()->assertSessionHas('error');
    expect(Transaction::count())->toBe(0);
});

test('nothing is put back into an account that is gone', function () {
    ($this->remove)();
    $this->dinars->delete();

    ($this->undo)()->assertSessionHas('error');
    expect(Transaction::count())->toBe(0);
});

test('undo does not get around a locked account', function () {
    ($this->remove)();
    $this->user->forceFill(['passcode_hash' => Hash::make('1234')])->save();
    $this->dinars->update(['is_locked' => true]);

    ($this->undo)()->assertSessionHasErrors('passcode');
    expect(Transaction::count())->toBe(0);

    $this->withSession(['passcode_verified' => true]);
    ($this->undo)()->assertSessionHas('success');
    expect(Transaction::count())->toBe(1);
});

test('someone else cannot put it back', function () {
    ($this->remove)();
    $this->flushSession();
    $this->actingAs(User::factory()->create());

    ($this->undo)()->assertSessionHas('error');
    expect(Transaction::withoutGlobalScopes()->count())->toBe(0);
});

test('a message is sent once and stays out of the page\'s own data', function () {
    ($this->remove)();
    $this->flushHeaders();

    $page = $this->get(route('transactions.index'))->viewData('page');
    expect($page['flash'])->toMatchArray(['undo' => $this->transfer->id])->toHaveKey('success')
        ->and($page['props'])->not->toHaveKey('flash')
        ->and($this->get(route('transactions.index'))->viewData('page'))->not->toHaveKey('flash');
});

test('a new account is confirmed without reloading the app', function () {
    $this->withHeader('X-Inertia', 'true')->from(route('accounts.index'))->post(route('accounts.store'), [
        'name' => 'Pocket money',
        'type' => 'cash',
        'currency_id' => $this->wallet->currency_id,
        'is_active' => true,
    ])->assertRedirect(route('accounts.index'))->assertSessionHas('success');
});

test('adding another entry in between does not stand in the way', function () {
    ($this->remove)();
    Transaction::create([
        'account_id' => $this->wallet->id,
        'type' => 'expense',
        'amount' => 5,
        'transaction_date' => '2026-01-06 10:00:00',
    ]);

    ($this->undo)()->assertSessionHas('success');
    expect(Transaction::count())->toBe(2)->and(($this->balances)())->toBe([85.0, 107.0]);
});
