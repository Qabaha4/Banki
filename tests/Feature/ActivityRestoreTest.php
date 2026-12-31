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
        'type' => 'cash',
        'currency_id' => Currency::factory()->create(['code' => $code])->id,
        'initial_balance' => 100,
        'balance' => 100,
    ]);
    $this->wallet = $make('Wallet', 'USD');
    $this->dinars = $make('Dinars', 'JOD');

    $this->lunch = Transaction::create([
        'account_id' => $this->wallet->id,
        'type' => 'expense',
        'amount' => 10,
        'description' => 'Lunch',
        'transaction_date' => '2026-01-05 10:00:00',
    ]);

    $this->row = fn (): array => collect((array) DB::table('transactions')->where('id', $this->lunch->id)->first())->except(['updated_at', 'exchange_rate_source'])->all();
    $this->balances = fn (): array => [(float) $this->wallet->fresh()->balance, (float) $this->dinars->fresh()->balance];
    $this->lastEdit = fn (): Activity => Activity::latest('id')->firstOrFail();
    $this->restore = fn (Activity $entry, array $data = []) => $this->post(route('activity.restore', $entry), $data);
    $this->shown = fn (): array => $this->get(route('activity.index'))->viewData('page')['props']['activities']['data'];
});

test('an edited transaction goes back to how it was, balances included', function () {
    $before = ($this->row)();
    $this->lunch->update([
        'type' => 'transfer', 'transfer_to_account_id' => $this->dinars->id, 'amount' => 20, 'exchange_rate' => 0.7,
        'converted_amount' => 14, 'description' => 'Exchange', 'transaction_date' => '2026-02-01 08:30:00',
    ]);
    expect(($this->balances)())->toBe([80.0, 114.0]);

    ($this->restore)(($this->lastEdit)())->assertSessionHas('success');

    expect(($this->row)())->toEqual($before)->and(($this->balances)())->toBe([90.0, 100.0]);
});

test('restoring is written down once, and can itself be restored', function () {
    $this->lunch->update(['amount' => 20]);
    $edit = ($this->lastEdit)();
    $entries = Activity::count();

    ($this->restore)($edit)->assertSessionHas('success');
    expect(Activity::count())->toBe($entries + 1)->and(($this->lastEdit)()->action)->toBe('restored');

    ($this->restore)(($this->lastEdit)())->assertSessionHas('success');
    expect((float) $this->lunch->fresh()->amount)->toBe(20.0);
});

test('only what that edit changed is put back', function () {
    $this->lunch->update(['amount' => 20]);
    $edit = ($this->lastEdit)();
    $this->lunch->update(['description' => 'Dinner']);

    ($this->restore)($edit)->assertSessionHas('success');

    expect((float) $this->lunch->fresh()->amount)->toBe(10.0)->and($this->lunch->fresh()->description)->toBe('Dinner');
});

test('what arrived follows the amount when they come from different edits', function () {
    $this->lunch->update(['type' => 'transfer', 'transfer_to_account_id' => $this->dinars->id, 'amount' => 20, 'exchange_rate' => 0.7, 'converted_amount' => 14]);
    $this->lunch->update(['description' => 'Exchange', 'amount' => 30, 'exchange_rate' => 0.7, 'converted_amount' => 21]);
    $edit = ($this->lastEdit)();
    $this->lunch->update(['exchange_rate' => 0.5, 'converted_amount' => 15]);

    ($this->restore)($edit)->assertSessionHas('success');

    expect((float) $this->lunch->fresh()->amount)->toBe(20.0)
        ->and((float) $this->lunch->fresh()->converted_amount)->toBe(10.0);
});

test('entries from before the numbers were kept are read back from the names', function () {
    $before = ($this->row)();
    $this->lunch->update(['account_id' => $this->dinars->id, 'amount' => 25, 'transaction_date' => '2026-02-01 08:30:00']);
    $edit = ($this->lastEdit)();
    $edit->update(['metadata' => collect($edit->metadata)->except('before')->all()]);

    ($this->restore)($edit)->assertSessionHas('success');
    expect(($this->row)())->toEqual($before);

    // The name no longer says which account it was.
    ($this->restore)(($this->lastEdit)());
    $edit->update(['metadata' => collect($edit->fresh()->metadata)->except('before')->all()]);
    $this->wallet->update(['name' => 'Purse']);
    ($this->restore)($edit)->assertSessionHas('error');
});

test('the page says what can be restored, and keeps the numbers to itself', function () {
    $this->lunch->update(['amount' => 20]);
    $edit = ($this->lastEdit)();

    $entries = collect(($this->shown)())->keyBy('id');
    expect($entries[$edit->id])->restorable->toBe('ready')
        ->and($entries[$edit->id]['metadata'])->not->toHaveKey('before')
        ->and($entries->where('action', 'created')->pluck('restorable')->unique()->all())->toBe([null]);

    ($this->restore)($edit);
    expect(collect(($this->shown)())->keyBy('id')[$edit->id])->restorable->toBe('done');
    ($this->restore)($edit)->assertSessionHas('error');

    $this->lunch->delete();
    expect(collect(($this->shown)())->keyBy('id')[$edit->id])->restorable->toBeNull();
    ($this->restore)($edit)->assertSessionHas('error');
});

test('an account goes back to how it was, with the passcode', function () {
    $this->wallet->update(['name' => 'Purse', 'type' => 'savings', 'hide_balance' => true]);
    $edit = ($this->lastEdit)();
    $this->user->forceFill(['passcode_hash' => Hash::make('1234')])->save();

    ($this->restore)($edit)->assertSessionHasErrors('passcode');
    ($this->restore)($edit, ['passcode' => '9999'])->assertSessionHasErrors('passcode');
    expect($this->wallet->fresh()->name)->toBe('Purse');

    ($this->restore)($edit, ['passcode' => '1234'])->assertSessionHas('success');
    expect($this->wallet->fresh())->name->toBe('Wallet')->type->toBe('cash')->hide_balance->toBeFalse()
        ->and(($this->lastEdit)()->description)->toBe("Restored account 'Wallet'");
});

test('the passcode cannot be guessed here', function () {
    $this->wallet->update(['name' => 'Purse']);
    $edit = ($this->lastEdit)();
    $this->user->forceFill(['passcode_hash' => Hash::make('1234')])->save();

    foreach (range(1, 5) as $try) {
        ($this->restore)($edit, ['passcode' => '9999']);
    }

    ($this->restore)($edit, ['passcode' => '1234'])->assertSessionHasErrors(['passcode' => 'too_many_attempts']);
    expect($this->wallet->fresh()->name)->toBe('Purse');
});

test('a name that is taken by now is not given twice', function () {
    $this->wallet->update(['name' => 'Purse']);
    $edit = ($this->lastEdit)();
    $this->dinars->update(['name' => 'Wallet']);

    ($this->restore)($edit)->assertSessionHas('error');
    expect($this->wallet->fresh()->name)->toBe('Purse');
});

test('restoring does not get around a locked or an inactive account', function () {
    $this->lunch->update(['account_id' => $this->dinars->id]);
    $edit = ($this->lastEdit)();

    $this->wallet->update(['is_active' => false]);
    ($this->restore)($edit)->assertSessionHas('error');

    $this->wallet->update(['is_active' => true, 'is_locked' => true]);
    $this->user->forceFill(['passcode_hash' => Hash::make('1234')])->save();
    ($this->restore)($edit)->assertSessionHas('error');

    expect($this->lunch->fresh()->account_id)->toBe($this->dinars->id);
});

test('someone else cannot restore it', function () {
    $this->lunch->update(['amount' => 20]);
    $edit = ($this->lastEdit)();
    $this->actingAs(User::factory()->create());

    ($this->restore)($edit)->assertForbidden();
});

test('a transaction deleted a moment ago can be put back from here too', function () {
    $this->withHeader('X-Inertia', 'true')->delete(route('transactions.destroy', $this->lunch));
    $this->flushHeaders();
    $deleted = fn (): ?string => collect(($this->shown)())->firstWhere('action', 'deleted')['restorable'];

    expect($deleted())->toBe('undo');

    $this->travel(11)->minutes();
    expect($deleted())->toBeNull();
});
