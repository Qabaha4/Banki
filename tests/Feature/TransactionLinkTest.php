<?php

use App\Models\Account;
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
    ]);

    // Newest first: entry 0 today, entry 24 the oldest.
    $this->entries = collect(range(0, 24))->map(fn (int $daysAgo) => Transaction::create([
        'account_id' => $this->account->id,
        'type' => 'expense',
        'amount' => 1,
        'transaction_date' => now()->subDays($daysAgo),
    ]));
});

test('a link to an entry opens the page that holds it', function (int $entry, int $page) {
    $id = $this->entries[$entry]->id;

    $this->get(route('accounts.show', ['account' => $this->account, 'highlight' => $id]))
        ->assertInertia(fn (Assert $response) => $response
            ->where('transactionsMeta.current_page', $page)
            ->where('account.transactions', fn ($rows) => collect($rows)->pluck('id')->contains($id)));
})->with([[0, 1], [9, 1], [10, 2], [24, 3]]);

test('other pages can still be loaded from there', function () {
    $this->get(route('accounts.show', ['account' => $this->account, 'highlight' => $this->entries[24]->id, 'page' => 2]))
        ->assertInertia(fn (Assert $response) => $response
            ->where('transactionsMeta.current_page', 2)
            ->where('account.transactions.0.id', $this->entries[10]->id));
});

test('a link to an entry that is gone opens the newest ones', function () {
    $this->get(route('accounts.show', ['account' => $this->account, 'highlight' => 'trn-gone']))
        ->assertInertia(fn (Assert $response) => $response->where('transactionsMeta.current_page', 1));
});

test('search says which accounts a transfer is between, and in which currencies', function () {
    $dinars = Account::factory()->create([
        'user_id' => $this->user->id,
        'currency_id' => Currency::factory()->create(['code' => 'JOD'])->id,
    ]);
    Transaction::create([
        'account_id' => $this->account->id,
        'transfer_to_account_id' => $dinars->id,
        'type' => 'transfer',
        'amount' => 10,
        'exchange_rate' => 0.7,
        'converted_amount' => 7,
        'description' => 'Moved to dinars',
        'transaction_date' => now(),
    ]);

    $this->getJson(route('search', ['query' => 'dinars']))
        ->assertJsonPath('transactions.0.account.id', $this->account->id)
        ->assertJsonPath('transactions.0.account.currency.code', 'USD')
        ->assertJsonPath('transactions.0.transfer_to_account.id', $dinars->id)
        ->assertJsonPath('transactions.0.transfer_to_account.currency.code', 'JOD')
        ->assertJsonPath('transactions.0.converted_amount', '7.0000');
});
