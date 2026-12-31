<?php

use App\Models\Account;
use App\Models\Currency;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

/** Pages stay light however much a person has recorded. */
beforeEach(function () {
    $this->withoutVite();
    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    $this->accounts = collect(['USD', 'JOD', 'EUR'])->map(fn (string $code) => Account::factory()->create([
        'user_id' => $this->user->id,
        'name' => "{$code} account",
        'currency_id' => Currency::factory()->create(['code' => $code, 'notes' => 'for the admin only'])->id,
        'initial_balance' => 1000,
        'balance' => 1000,
    ]));

    $this->record = function (int $count): void {
        foreach (range(1, $count) as $i) {
            Transaction::create([
                'account_id' => $this->accounts[$i % 3]->id,
                'transfer_to_account_id' => $i % 4 ? null : $this->accounts[($i + 1) % 3]->id,
                'type' => $i % 4 ? 'expense' : 'transfer',
                'amount' => 2,
                'exchange_rate' => $i % 4 ? null : 1.5,
                'converted_amount' => $i % 4 ? null : 3,
                'description' => "Entry {$i}",
                'transaction_date' => now()->subHours($i),
            ]);
        }
    };

    $this->measure = function (string $url): array {
        $seen = ['queries' => 0, 'records' => 0];
        $watching = true;
        DB::listen(function () use (&$seen, &$watching) {
            $seen['queries'] += (int) $watching;
        });
        Event::listen('eloquent.retrieved: *', function () use (&$seen, &$watching) {
            $seen['records'] += (int) $watching;
        });
        $this->get($url)->assertOk();
        $watching = false;

        return $seen;
    };
});

dataset('pages', [
    'dashboard' => fn () => route('dashboard'),
    'accounts' => fn () => route('accounts.index'),
    'one account' => fn () => route('accounts.show', $this->accounts[0]),
    'transactions' => fn () => route('transactions.index'),
    'report' => fn () => route('report.index'),
    'account report' => fn () => route('accounts.report', $this->accounts[0]),
    'activity' => fn () => route('activity.index'),
    'search' => fn () => route('search', ['query' => 'Entry']),
]);

test('a page asks the database the same few questions with more entries', function (string $url) {
    ($this->record)(12);
    $few = ($this->measure)($url);
    ($this->record)(60);
    $many = ($this->measure)($url);

    expect($many['queries'])->toBeLessThanOrEqual(15)->toBeLessThanOrEqual($few['queries'] + 1);
})->with('pages');

test('an account page reads only the entries it shows', function () {
    ($this->record)(90);

    expect(($this->measure)(route('accounts.show', $this->accounts[0]))['records'])->toBeLessThan(40);
});

test('more entries of an account come without the lists for the forms', function () {
    ($this->record)(40);

    $this->get(route('accounts.show', $this->accounts[0]))->assertInertia(fn ($page) => $page
        ->has('accounts', 3)
        ->has('currencies', 3)
        ->reloadOnly(['account', 'transactionsMeta'], fn ($more) => $more
            ->has('account.transactions', 10)
            ->missing('accounts')
            ->missing('currencies')));
});

test('rows carry no balances, and currencies no admin notes', function (string $url) {
    ($this->record)(12);

    $response = $this->get($url);
    $data = $response->headers->get('content-type') === 'application/json' ? $response->json() : $response->viewData('page')['props'];
    $data = json_decode(json_encode($data), true);
    $rows = $data['transactions']['data'] ?? $data['recentTransactions'] ?? $data['account']['transactions'] ?? $data['transactions'] ?? [];

    foreach ($rows as $row) {
        expect(Arr::dot($row))->not->toHaveKeys(['account.balance', 'transfer_to_account.balance']);
    }

    expect(json_encode($data))->not->toContain('for the admin only');
})->with('pages');

test('the database adds up what moved, in the currency of the account', function () {
    [$dollars, $dinars] = [$this->accounts[0], $this->accounts[1]];
    $add = fn (array $entry) => Transaction::create([...['account_id' => $dollars->id, 'transaction_date' => '2026-01-10 10:00:00'], ...$entry]);
    $add(['type' => 'income', 'amount' => 50.25]);
    $add(['type' => 'expense', 'amount' => 20]);
    $add(['type' => 'transfer', 'amount' => 10, 'transfer_to_account_id' => $dinars->id, 'exchange_rate' => 0.7, 'converted_amount' => 7]);
    $add(['type' => 'income', 'amount' => 5, 'transaction_date' => '2026-02-10 10:00:00']);

    expect($dollars->netMovement())->toBe(25.25)
        ->and($dinars->netMovement())->toBe(7.0)
        ->and($dollars->netMovement(fn ($entries) => $entries->where('transaction_date', '>', '2026-02-01')))->toBe(5.0)
        ->and((float) $dollars->fresh()->balance)->toBe(1025.25)
        ->and((float) $dinars->fresh()->balance)->toBe(1007.0);
});

test('searching has a limit of its own', function () {
    foreach (range(1, 120) as $try) {
        $this->getJson(route('search', ['query' => 'a']))->assertOk();
    }

    $this->getJson(route('search', ['query' => 'a']))->assertTooManyRequests();
    $this->get(route('accounts.index'))->assertOk();
});

test('looking around does not use up the tries at saving', function () {
    foreach (range(1, 180) as $visit) {
        $this->getJson(route('transactions.accounts'));
    }

    $this->getJson(route('transactions.accounts'))->assertTooManyRequests();
    $this->post(route('transactions.store'), [
        'account_id' => $this->accounts[0]->id,
        'type' => 'expense',
        'amount' => 5,
        'transaction_date' => '2026-01-10 10:00:00',
    ])->assertSessionHasNoErrors()->assertRedirect();
});

test('both languages have the same texts', function (string $file) {
    $keys = fn (string $language) => array_keys(Arr::dot(json_decode(file_get_contents(resource_path("js/i18n/locales/{$file}{$language}.json")), true)));

    expect(array_diff($keys('en'), $keys('ar')))->toBe([])->and(array_diff($keys('ar'), $keys('en')))->toBe([]);
})->with(['app' => '', 'public pages' => 'public/']);

test('pages behind sign-in leave the texts of the public pages alone', function () {
    $pages = collect(File::allFiles(resource_path('js/pages')))
        ->reject(fn ($file) => $file->getFilename() === 'Welcome.vue' || str_starts_with($file->getRelativePath(), 'auth'));
    $shared = collect(File::files(resource_path('js/components')));

    foreach ($pages->concat($shared) as $file) {
        expect($file->getContents())->not->toMatch('/[\'"`]public\\./');
    }
});
