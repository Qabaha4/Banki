<?php

use App\Models\Account;
use App\Models\Activity;
use App\Models\Currency;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    $this->usd = Currency::factory()->create(['code' => 'USD']);
    $this->jod = Currency::factory()->create(['code' => 'JOD']);

    $make = fn (string $name, Currency $currency) => Account::factory()->create([
        'user_id' => $this->user->id,
        'currency_id' => $currency->id,
        'name' => $name,
        'initial_balance' => 500,
        'balance' => 500,
    ]);

    $this->checking = $make('Checking', $this->usd);
    $this->savings = $make('Savings', $this->usd);
    $this->dinar = $make('Dinar', $this->jod);

    $this->transfer = [
        'account_id' => $this->checking->id,
        'type' => 'transfer',
        'amount' => 100,
        'transaction_date' => now()->toDateTimeString(),
    ];
});

test('a transfer needs a destination', function (array $destination) {
    $this->post(route('transactions.store'), $this->transfer + $destination)
        ->assertSessionHasErrors('transfer_to_account_id');

    expect(Transaction::count())->toBe(0)
        ->and((float) $this->checking->fresh()->balance)->toBe(500.0);
})->with([
    'left out' => [[]],
    'null' => [['transfer_to_account_id' => null]],
    'empty' => [['transfer_to_account_id' => '']],
]);

test('a transfer cannot go back into the same account', function () {
    $this->post(route('transactions.store'), $this->transfer + ['transfer_to_account_id' => $this->checking->id])
        ->assertSessionHasErrors('transfer_to_account_id');

    expect(Transaction::count())->toBe(0);
});

test('a transfer between currencies needs the rate and the received amount', function () {
    $this->post(route('transactions.store'), $this->transfer + ['transfer_to_account_id' => $this->dinar->id])
        ->assertSessionHasErrors(['exchange_rate', 'converted_amount']);

    expect(Transaction::count())->toBe(0);
});

test('a transfer between currencies credits the received amount', function () {
    $this->post(route('transactions.store'), $this->transfer + [
        'transfer_to_account_id' => $this->dinar->id,
        'exchange_rate' => 0.709,
        'converted_amount' => 70.9,
    ])->assertSessionHasNoErrors();

    expect((float) $this->checking->fresh()->balance)->toBe(400.0)
        ->and((float) $this->dinar->fresh()->balance)->toBe(570.9);
});

test('a transfer in one currency ignores a stray rate and amount', function () {
    $this->post(route('transactions.store'), $this->transfer + [
        'transfer_to_account_id' => $this->savings->id,
        'exchange_rate' => 3,
        'converted_amount' => 300,
    ])->assertSessionHasNoErrors();

    expect(Transaction::first()->converted_amount)->toBeNull()
        ->and((float) $this->savings->fresh()->balance)->toBe(600.0);
});

test('accounts belonging to someone else are refused', function () {
    $stranger = Account::factory()->create(['user_id' => User::factory()->create()->id, 'currency_id' => $this->usd->id]);

    $this->post(route('transactions.store'), $this->transfer + ['transfer_to_account_id' => $stranger->id])
        ->assertSessionHasErrors('transfer_to_account_id');

    expect(Transaction::withoutGlobalScopes()->count())->toBe(0);
});

test('an edit cannot strip the destination from a transfer', function () {
    $transaction = Transaction::create($this->transfer + ['transfer_to_account_id' => $this->savings->id]);

    $this->put(route('transactions.update', $transaction), $this->transfer)
        ->assertSessionHasErrors('transfer_to_account_id');

    expect($transaction->fresh()->transfer_to_account_id)->toBe($this->savings->id);
});

test('changing a transfer into an expense gives the money back to the destination', function () {
    $transaction = Transaction::create($this->transfer + ['transfer_to_account_id' => $this->savings->id]);

    $this->put(route('transactions.update', $transaction), ['type' => 'expense'] + $this->transfer)
        ->assertSessionHasNoErrors();

    expect((float) $this->savings->fresh()->balance)->toBe(500.0)
        ->and((float) $this->checking->fresh()->balance)->toBe(400.0);
});

test('a failure while saving leaves nothing half done', function () {
    Activity::creating(fn () => throw new RuntimeException('disk full'));

    $this->post(route('transactions.store'), $this->transfer + ['transfer_to_account_id' => $this->savings->id])
        ->assertServerError();

    expect(Transaction::count())->toBe(0)
        ->and((float) $this->checking->fresh()->balance)->toBe(500.0)
        ->and((float) $this->savings->fresh()->balance)->toBe(500.0);
});

test('transfer errors are explained in arabic', function () {
    $this->withSession(['locale' => 'ar'])
        ->post(route('transactions.store'), $this->transfer)
        ->assertSessionHasErrors(['transfer_to_account_id' => 'اختر الحساب الذي ستحوّل إليه.']);
});

test('an account that received transfers cannot be deleted from under them', function () {
    $transaction = Transaction::create($this->transfer + ['transfer_to_account_id' => $this->savings->id]);

    $this->delete(route('accounts.destroy', $this->savings))->assertSessionHas('error');

    expect(Account::find($this->savings->id))->not->toBeNull()
        ->and($transaction->fresh()->transfer_to_account_id)->toBe($this->savings->id);
});

test('every account type the form offers can be saved', function (string $type) {
    $this->withoutVite();
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('accounts.store'), [
        'name' => 'Pocket money',
        'type' => $type,
        'currency_id' => Currency::factory()->create(['is_active' => true])->id,
        'is_active' => true,
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('accounts', ['user_id' => $user->id, 'type' => $type]);
})->with(['checking', 'savings', 'credit', 'investment', 'cash', 'other']);
