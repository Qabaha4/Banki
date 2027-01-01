<?php

use App\Models\Account;
use App\Models\Activity;
use App\Models\AiConnection;
use App\Models\Currency;
use App\Models\Transaction;
use App\Models\User;
use App\Services\AiAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Passport\Client;
use Laravel\Passport\Passport;

uses(RefreshDatabase::class);

/** What an AI app can read and change once it is in. */
beforeEach(function () {
    $this->withoutVite();
    $this->travelTo('2026-05-20 10:00:00');

    $this->user = User::factory()->create(['passcode_hash' => Hash::make('1234')]);
    app(AiAccess::class)->setDefaults(['view_accounts', 'view_transactions', 'add_entries', 'add_transfers', 'edit_transactions', 'delete_transactions']);

    $dollars = Currency::factory()->create(['code' => 'USD']);
    $dinars = Currency::factory()->create(['code' => 'JOD']);
    $account = fn (string $name, Currency $currency, array $more = []) => Account::factory()->for($this->user)->withBalance(100)->create(['name' => $name, 'currency_id' => $currency->id, ...$more]);

    $this->wallet = $account('Wallet', $dollars);
    $this->bank = $account('Bank', $dollars);
    $this->dinar = $account('Dinar', $dinars);
    $this->hidden = $account('Hidden', $dollars, ['hide_balance' => true, 'initial_balance' => 7777, 'balance' => 7777]);
    $this->locked = $account('Locked', $dollars, ['is_locked' => true, 'initial_balance' => 8888, 'balance' => 8888]);
    $this->old = $account('Old', $dollars, ['is_active' => false]);

    $this->connection = AiConnection::factory()->for($this->user)->create(['name' => 'Claude', 'timezone' => 'UTC']);

    $this->record = fn (Account $account, array $more = []) => Transaction::withoutEvents(fn () => Transaction::forceCreate([
        'id' => 'trn-'.fake()->unique()->numerify('######'),
        'user_id' => $this->user->id,
        'account_id' => $account->id,
        'type' => 'expense',
        'amount' => 5,
        'description' => 'Coffee',
        'transaction_date' => '2026-05-10 09:00:00',
        ...$more,
    ]));

    $this->send = function (string $method, array $params = []) {
        Passport::actingAs($this->user->fresh(), ['mcp:use'], 'api', (new Client)->forceFill(['id' => $this->connection->client_id]));

        return $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => (object) $params]);
    };

    $this->callTool = fn (string $tool, array $arguments = []) => ($this->send)('tools/call', ['name' => $tool, 'arguments' => (object) $arguments])->assertOk();

    // What a tool answers, when it does what it is asked.
    $this->ask = function (string $tool, array $arguments = []): array {
        $answer = ($this->callTool)($tool, $arguments);
        expect($answer->json('result.isError'))->toBeFalse($answer->getContent());

        return $answer->json('result.structuredContent');
    };

    // What a tool says, when it does not.
    $this->refused = function (string $tool, array $arguments = []): string {
        $answer = ($this->callTool)($tool, $arguments);
        expect($answer->json('result.isError'))->toBeTrue($answer->getContent());

        return $answer->json('result.content.0.text');
    };

    // Back to a person in a browser.
    $this->inBrowser = function (): void {
        auth()->forgetGuards();
        $this->actingAs($this->user->fresh(), 'web');
    };
});

test('accounts come with their balances, except hidden and locked ones', function () {
    $answer = ($this->ask)('list_accounts');
    $accounts = collect($answer['accounts'])->keyBy('name');

    expect($answer['today'])->toBe('2026-05-20')
        ->and($accounts)->toHaveCount(6)
        ->and($accounts['Wallet'])->toMatchArray(['id' => $this->wallet->id, 'currency' => 'USD', 'balance' => 100])
        ->and($accounts['Hidden'])->not->toHaveKey('balance')
        ->and($accounts['Locked'])->not->toHaveKey('balance')
        ->and($accounts['Old']['active'])->toBeFalse()
        ->and(json_encode($answer))->not->toContain('7777')->not->toContain('8888');
});

test('balances take their own permission, but names are needed to add anything', function () {
    $this->connection->update(['permissions' => ['add_entries']]);

    expect(json_encode(($this->ask)('list_accounts')))->toContain('Wallet')->not->toContain('"balance"');
});

test('an app only has the tools it is allowed, from one moment to the next', function () {
    $names = fn () => ($this->send)('tools/list')->assertOk()->json('result.tools.*.name');

    expect($names())->toBe(['list_accounts', 'search_transactions', 'get_summary', 'add_transaction', 'add_transfer', 'edit_transaction', 'delete_transaction']);

    $entry = ($this->record)($this->wallet);
    app(AiAccess::class)->setDefaults(['view_transactions', 'edit_transactions']);
    expect($names())->toBe(['list_accounts', 'search_transactions', 'get_summary', 'edit_transaction']);
    ($this->send)('tools/call', ['name' => 'delete_transaction', 'arguments' => ['transaction_id' => $entry->id]])->assertJsonPath('error.message', 'Tool [delete_transaction] not found.');
    expect(Transaction::whereKey($entry->id)->exists())->toBeTrue();

    app(AiAccess::class)->setDefaults([]);
    expect($names())->toBe([]);
});

test('history is searched without what is locked', function () {
    ($this->record)($this->wallet, ['description' => 'Taxi']);
    ($this->record)($this->hidden, ['description' => 'Book']);
    ($this->record)($this->locked, ['description' => 'Secret']);
    ($this->record)($this->wallet, ['description' => 'Earlier', 'transaction_date' => '2026-04-01 09:00:00']);

    $found = ($this->ask)('search_transactions', ['date_from' => '2026-05-01', 'date_to' => '2026-05-31']);
    expect(collect($found['transactions'])->pluck('description')->sort()->values()->all())->toBe(['Book', 'Taxi'])
        ->and($found['transactions'][0])->toMatchArray(['amount' => 5, 'currency' => 'USD', 'date' => '2026-05-10 09:00']);

    expect(($this->ask)('search_transactions', ['search' => 'Secret'])['found'])->toBe(0)
        ->and(($this->ask)('search_transactions', ['account_id' => $this->hidden->id])['found'])->toBe(1)
        ->and(($this->refused)('search_transactions', ['account_id' => $this->locked->id]))->toContain('locked');
});

test('a summary leaves hidden and locked accounts out of every total, and says so', function () {
    ($this->record)($this->wallet, ['amount' => 20]);
    ($this->record)($this->wallet, ['amount' => 50, 'type' => 'income']);
    ($this->record)($this->hidden, ['amount' => 300]);
    ($this->record)($this->locked, ['amount' => 400]);
    ($this->record)($this->wallet, ['amount' => 999, 'transaction_date' => '2026-04-30 09:00:00']);

    $summary = ($this->ask)('get_summary');

    expect($summary)->toMatchArray(['from' => '2026-05-01', 'to' => '2026-05-20', 'accounts_left_out' => 2])
        ->and($summary['totals'])->toBe([['currency' => 'USD', 'income' => 50, 'expenses' => 20, 'net' => 30, 'transactions' => 2]])
        ->and(collect($summary['balances_now'])->pluck('total', 'currency')->all())->toEqual(['USD' => 200, 'JOD' => 100]);

    $this->connection->update(['permissions' => ['view_transactions']]);
    expect(($this->ask)('get_summary'))->not->toHaveKey('balances_now');
});

test('an expense is added, changes the balance and is marked with the app', function () {
    $answer = ($this->ask)('add_transaction', ['account_id' => $this->wallet->id, 'type' => 'expense', 'amount' => 20, 'description' => 'Lunch']);

    expect($answer['added'])->toBeTrue()
        ->and($answer['transaction'])->toMatchArray(['amount' => 20, 'description' => 'Lunch', 'date' => '2026-05-20 10:00'])
        ->and((float) $this->wallet->fresh()->balance)->toBe(80.0)
        ->and(Activity::latest('id')->first()->metadata['via'])->toBe('Claude');

    ($this->inBrowser)();
    $this->get(route('activity.index'))->assertInertia(fn ($page) => $page->where('activities.data.0.metadata.via', 'Claude'));
});

test('hidden and locked accounts take new entries without giving the balance away', function (string $name) {
    $answer = ($this->ask)('add_transaction', ['account_id' => $this->{$name}->id, 'type' => 'income', 'amount' => 1]);

    expect($answer['added'])->toBeTrue()
        ->and(json_encode($answer))->not->toContain('balance')->not->toContain('7778')->not->toContain('8889')
        ->and((float) $this->{$name}->fresh()->balance)->toBe($name === 'hidden' ? 7778.0 : 8889.0);
})->with(['hidden', 'locked']);

test('the same thing sent twice is added once, unless it is meant', function () {
    $lunch = ['account_id' => $this->wallet->id, 'type' => 'expense', 'amount' => 20, 'description' => 'Lunch'];

    $first = ($this->ask)('add_transaction', $lunch);
    $second = ($this->ask)('add_transaction', $lunch);
    expect($second['added'])->toBeFalse()
        ->and($second['transaction']['id'])->toBe($first['transaction']['id'])
        ->and(Transaction::count())->toBe(1);

    expect(($this->ask)('add_transaction', [...$lunch, 'add_again' => true])['added'])->toBeTrue()
        ->and(($this->ask)('add_transaction', [...$lunch, 'amount' => 21])['added'])->toBeTrue();

    $this->travel(11)->minutes();
    expect(($this->ask)('add_transaction', $lunch)['added'])->toBeTrue()
        ->and(Transaction::count())->toBe(4);
});

test('a day is a day on the clock of the user', function () {
    $this->connection->update(['timezone' => 'Asia/Amman']);
    $this->travelTo('2026-05-20 22:30:00'); // 01:30 on the 21st in Amman.
    $add = fn (?string $date) => ($this->ask)('add_transaction', array_filter(['account_id' => $this->wallet->id, 'type' => 'expense', 'amount' => 1, 'date' => $date]))['transaction'];

    expect(($this->ask)('list_accounts')['today'])->toBe('2026-05-21')
        ->and($add(null)['date'])->toBe('2026-05-21 01:30')
        ->and($add('2026-05-19')['date'])->toBe('2026-05-19 12:00')
        ->and($add('2026-05-19 23:45')['date'])->toBe('2026-05-19 23:45')
        ->and(Transaction::latest('transaction_date')->first()->getRawOriginal('transaction_date'))->toBe('2026-05-20 22:30:00')
        ->and(($this->ask)('search_transactions', ['date_from' => '2026-05-21'])['found'])->toBe(1)
        ->and(($this->refused)('add_transaction', ['account_id' => $this->wallet->id, 'type' => 'expense', 'amount' => 1, 'date' => 'yesterday']))->toContain('YYYY-MM-DD');
});

test('a transfer between currencies takes a rate from the user', function () {
    $transfer = ['from_account_id' => $this->wallet->id, 'to_account_id' => $this->dinar->id, 'amount' => 10];

    expect(($this->refused)('add_transfer', $transfer))->toContain('Ask the user')
        ->and(($this->refused)('add_transfer', [...$transfer, 'exchange_rate' => 0.7, 'amount_received' => 7]))->toContain('not both')
        ->and(Transaction::count())->toBe(0);

    expect(($this->ask)('add_transfer', [...$transfer, 'exchange_rate' => 0.71])['transaction'])->toMatchArray(['amount_received' => 7.1, 'currency_received' => 'JOD'])
        ->and(($this->ask)('add_transfer', [...$transfer, 'amount_received' => 7])['transaction'])->toMatchArray(['exchange_rate' => 0.7, 'amount_received' => 7])
        ->and((float) $this->wallet->fresh()->balance)->toBe(80.0)
        ->and((float) $this->dinar->fresh()->balance)->toBe(114.1);
});

test('a transfer within one currency needs no rate', function () {
    $answer = ($this->ask)('add_transfer', ['from_account_id' => $this->wallet->id, 'to_account_id' => $this->bank->id, 'amount' => 10]);

    expect($answer['transaction'])->toMatchArray(['type' => 'transfer', 'to_account' => ['id' => $this->bank->id, 'name' => 'Bank']])
        ->and((float) $this->bank->fresh()->balance)->toBe(110.0);
});

test('an edit changes only what was sent, and can be restored', function () {
    $entry = ($this->record)($this->wallet);

    $answer = ($this->ask)('edit_transaction', ['transaction_id' => $entry->id, 'amount' => 8]);
    expect($answer['transaction'])->toMatchArray(['amount' => 8, 'description' => 'Coffee', 'date' => '2026-05-10 09:00'])
        ->and((float) $this->wallet->fresh()->balance)->toBe(92.0);

    ($this->inBrowser)();
    $this->post(route('activity.restore', Activity::latest('id')->first()))->assertSessionHas('success');
    expect((float) $entry->fresh()->amount)->toBe(5.0);
});

test('an edited transfer keeps the rate the user gave', function () {
    $id = ($this->ask)('add_transfer', ['from_account_id' => $this->wallet->id, 'to_account_id' => $this->dinar->id, 'amount' => 10, 'exchange_rate' => 0.7])['transaction']['id'];

    expect(($this->ask)('edit_transaction', ['transaction_id' => $id, 'description' => 'Trip'])['transaction'])->toMatchArray(['description' => 'Trip', 'amount_received' => 7])
        ->and(($this->ask)('edit_transaction', ['transaction_id' => $id, 'amount' => 20])['transaction'])->toMatchArray(['exchange_rate' => 0.7, 'amount_received' => 14])
        ->and(($this->refused)('edit_transaction', ['transaction_id' => $id, 'type' => 'expense']))->toContain('transfer');
});

test('what is locked or inactive cannot be edited or deleted', function () {
    $locked = ($this->record)($this->locked);
    $intoLocked = ($this->record)($this->wallet, ['type' => 'transfer', 'transfer_to_account_id' => $this->locked->id]);
    $inactive = ($this->record)($this->old);
    $open = ($this->record)($this->wallet);

    foreach ([$locked, $intoLocked] as $entry) {
        expect(($this->refused)('edit_transaction', ['transaction_id' => $entry->id, 'amount' => 1]))->toContain('locked')
            ->and(($this->refused)('delete_transaction', ['transaction_id' => $entry->id]))->toContain('locked');
    }

    expect(($this->refused)('delete_transaction', ['transaction_id' => $inactive->id]))->toContain('inactive')
        ->and(($this->refused)('edit_transaction', ['transaction_id' => $open->id, 'account_id' => $this->locked->id]))->toContain('locked')
        ->and(($this->refused)('add_transaction', ['account_id' => $this->old->id, 'type' => 'expense', 'amount' => 1]))->toContain('inactive')
        ->and(Transaction::count())->toBe(4);
});

test('what an app deletes can be brought back long after', function () {
    $entry = ($this->record)($this->wallet);
    $row = $entry->fresh()->getRawOriginal();

    ($this->ask)('delete_transaction', ['transaction_id' => $entry->id]);
    expect(Transaction::whereKey($entry->id)->exists())->toBeFalse();

    $this->travel(90)->days();
    ($this->inBrowser)();

    $this->get(route('activity.index'))->assertInertia(fn ($page) => $page
        ->where('activities.data.0.restorable', 'undo')
        ->missing('activities.data.0.metadata.row'));
    $this->post(route('transactions.restore', $entry->id))->assertSessionHas('success');

    expect($entry->fresh()->getRawOriginal())->toBe($row)
        ->and((float) $this->wallet->fresh()->balance)->toBe(95.0);

    $this->get(route('activity.index'))->assertInertia(fn ($page) => $page->where('activities.data.1.restorable', null));
});

test('a deleted transaction can only be brought back by its owner', function () {
    $entry = ($this->record)($this->wallet);
    ($this->ask)('delete_transaction', ['transaction_id' => $entry->id]);

    auth()->forgetGuards();
    $this->actingAs(User::factory()->create(), 'web')->post(route('transactions.restore', $entry->id))->assertSessionHas('error');
    expect(Transaction::withoutGlobalScopes()->whereKey($entry->id)->exists())->toBeFalse();
});

test('the data of someone else does not exist', function () {
    $other = Account::factory()->create(['name' => 'Not mine']);
    $theirs = Transaction::withoutEvents(fn () => Transaction::forceCreate(['id' => 'trn-other', 'user_id' => $other->user_id, 'account_id' => $other->id, 'type' => 'expense', 'amount' => 3, 'description' => 'Theirs', 'transaction_date' => now()]));

    expect(json_encode(($this->ask)('list_accounts')))->not->toContain('Not mine')
        ->and(($this->ask)('search_transactions')['found'])->toBe(0)
        ->and(($this->ask)('search_transactions', ['account_id' => $other->id])['found'])->toBe(0)
        ->and(($this->refused)('add_transaction', ['account_id' => $other->id, 'type' => 'expense', 'amount' => 1]))->toContain('no account')
        ->and(($this->refused)('edit_transaction', ['transaction_id' => $theirs->id, 'amount' => 1]))->toContain('no transaction')
        ->and(($this->refused)('delete_transaction', ['transaction_id' => $theirs->id]))->toContain('no transaction');
});

test('a token without a connection does not open anything', function () {
    $this->connection->delete();

    ($this->send)('tools/list')->assertUnauthorized();
});

test('the AI tab of the activity lists what AI apps added, edited and deleted, and nothing else', function () {
    $mine = ($this->record)($this->wallet);
    ($this->inBrowser)();
    $this->put(route('transactions.update', $mine), ['account_id' => $this->wallet->id, 'type' => 'expense', 'amount' => 6, 'transaction_date' => '2026-05-10']);

    $added = ($this->ask)('add_transaction', ['account_id' => $this->wallet->id, 'type' => 'expense', 'amount' => 20])['transaction']['id'];
    ($this->ask)('edit_transaction', ['transaction_id' => $added, 'amount' => 25]);
    ($this->ask)('delete_transaction', ['transaction_id' => $added]);
    // Kept back here as on the other tab.
    ($this->ask)('add_transaction', ['account_id' => $this->locked->id, 'type' => 'income', 'amount' => 1]);

    ($this->inBrowser)();

    $this->get(route('activity.index'))->assertInertia(fn ($page) => $page->has('activities.data', 4));
    $this->get(route('activity.index', ['source' => 'ai']))->assertInertia(fn ($page) => $page
        ->where('filters.source', 'ai')
        ->where('activities.data', fn ($entries) => collect($entries)->pluck('action')->sort()->values()->all() === ['created', 'deleted', 'updated']
            && collect($entries)->every(fn ($entry) => $entry['metadata']['via'] === 'Claude')));
});
