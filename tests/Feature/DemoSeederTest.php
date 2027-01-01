<?php

use App\Models\Account;
use App\Models\Activity;
use App\Models\Currency;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->withoutVite());

test('the demo user has every kind of account with balances that add up', function (string $today) {
    $this->travelTo($today);
    $this->seed(DemoSeeder::class);

    $accounts = Account::with('currency')->get()->keyBy('name');

    expect($accounts->pluck('type')->unique()->sort()->values()->all())->toBe(['cash', 'checking', 'credit', 'investment', 'savings'])
        ->and($accounts['Dinar savings']->is_locked)->toBeTrue()
        ->and($accounts['Euro travel']->hide_balance)->toBeTrue()
        ->and($accounts['Old card']->is_active)->toBeFalse()
        ->and((float) $accounts['Old card']->balance)->toBe(0.0)
        ->and(Auth::check())->toBeFalse();

    foreach ($accounts as $account) {
        expect((float) $account->balance)->toBe(round($account->initial_balance + $account->netMovement(), 4));

        if ($account->type !== 'credit') {
            expect((float) $account->balance)->toBeGreaterThan(0);
        }
    }

    $dates = Transaction::query()->toBase()->pluck('transaction_date');

    expect($dates->max())->toBeLessThanOrEqual(Carbon::parse($today)->utc()->toDateTimeString())
        ->and($dates->count())->toBeGreaterThan(150)
        ->and(Activity::count())->toBeGreaterThan(150);
})->with(['2027-01-01 00:30', '2027-03-31 18:00', '2028-02-29 12:00']);

test('seeding again adds nothing', function () {
    $this->seed(DatabaseSeeder::class);
    $counts = fn (): array => [User::count(), Currency::count(), Account::count(), Transaction::count()];
    $before = $counts();

    $this->seed(DatabaseSeeder::class);

    expect($counts())->toBe($before);
});

test('seeding again leaves deleted people and currencies deleted', function () {
    $this->seed(DatabaseSeeder::class);
    User::firstWhere('email', 'john@example.com')->delete();
    Currency::firstWhere('code', 'JPY')->delete();

    $this->seed(DatabaseSeeder::class);

    expect(User::where('email', 'john@example.com')->exists())->toBeFalse()
        ->and(Currency::where('code', 'JPY')->exists())->toBeFalse();
});

test('an account someone already has is left alone', function () {
    $user = User::factory()->create(['email' => DemoSeeder::EMAIL]);
    Account::factory()->create(['user_id' => $user->id, 'name' => 'Mine']);

    $this->seed(DemoSeeder::class);

    expect(Account::pluck('name')->all())->toBe(['Mine'])
        ->and(Transaction::count())->toBe(0)
        ->and($user->fresh()->passcode_hash)->toBeNull();
});

test('on a live server only the currencies are added', function () {
    $this->app->detectEnvironment(fn (): string => 'production');

    $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

    expect(User::count())->toBe(0)
        ->and(Currency::count())->toBe(12);
});

test('the demo user can sign in and open the pages', function () {
    $this->seed(DatabaseSeeder::class);

    $this->post(route('login.store'), ['email' => DemoSeeder::EMAIL, 'password' => 'password']);
    $this->assertAuthenticatedAs(User::firstWhere('email', DemoSeeder::EMAIL));

    foreach (['/dashboard', '/accounts', '/transactions', '/activity', '/report'] as $page) {
        $this->get($page)->assertOk();
    }
});
