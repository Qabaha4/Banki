<?php

use App\Models\Account;
use App\Models\Currency;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $currency = Currency::factory()->create(['code' => 'USD']);

    $this->account = fn (string $name, array $extra = []) => Account::factory()->create($extra + [
        'user_id' => $this->user->id,
        'currency_id' => $currency->id,
        'name' => $name,
        'is_active' => true,
        'balance' => 899964.58,
    ]);
});

test('the add form gets account names and currencies but no figures', function () {
    ($this->account)('Savings');

    $response = $this->getJson(route('transactions.accounts'))->assertOk()->assertJsonCount(1);

    expect($response->json('0'))->toHaveKeys(['id', 'name', 'currency.code'])
        ->and($response->getContent())->not->toContain('899964')->not->toContain('balance');
});

test('the most recently used account comes first', function () {
    ($this->account)('A');
    $used = ($this->account)('B');
    ($this->account)('C');
    Transaction::create(['account_id' => $used->id, 'type' => 'expense', 'amount' => 1, 'transaction_date' => now()]);

    $this->getJson(route('transactions.accounts'))->assertJsonPath('0.name', 'B')->assertJsonPath('1.name', 'A');
});

test('a locked account is never the first choice', function () {
    $this->user->forceFill(['passcode_hash' => bcrypt('1234')])->save();
    $locked = ($this->account)('A', ['is_locked' => true]);
    ($this->account)('B');
    Transaction::create(['account_id' => $locked->id, 'type' => 'expense', 'amount' => 1, 'transaction_date' => now()]);

    $this->getJson(route('transactions.accounts'))->assertJsonPath('0.name', 'B')->assertJsonPath('1.name', 'A');
});

test('inactive accounts and other people\'s accounts are left out', function () {
    ($this->account)('Closed', ['is_active' => false]);
    ($this->account)('Theirs', ['user_id' => User::factory()->create()->id]);

    $this->getJson(route('transactions.accounts'))->assertJsonCount(0);
});

test('guests cannot list accounts', function () {
    auth()->logout();

    $this->getJson(route('transactions.accounts'))->assertUnauthorized();
});

test('confirmation messages follow the language', function () {
    $account = ($this->account)('Savings');

    $this->withSession(['locale' => 'ar'])
        ->post(route('transactions.store'), ['account_id' => $account->id, 'type' => 'expense', 'amount' => 1, 'transaction_date' => now()->toDateTimeString()])
        ->assertSessionHas('success', 'تمت إضافة المعاملة.');
});
