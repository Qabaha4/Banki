<?php

use App\Models\Account;
use App\Models\Currency;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->withoutVite());

/**
 * Every page a person can go to, by who can open it. Each entry gives the
 * address, made once there is something to show on it.
 *
 * @return array<string, array<string, Closure(Account, User): string>>
 */
function pagesByVisitor(): array
{
    $plain = fn (string ...$names) => collect($names)->mapWithKeys(fn (string $name) => [$name => fn () => route($name)])->all();

    return [
        'guest' => [
            ...$plain('home', 'login', 'register', 'password.request'),
            'password.reset' => fn () => route('password.reset', ['token' => 'token', 'email' => 'someone@example.com']),
        ],
        'halfway' => $plain('two-factor.login'),
        'unverified' => $plain('verification.notice'),
        'member' => [
            ...$plain('dashboard', 'accounts.index', 'transactions.index', 'report.index', 'activity.index'),
            ...$plain('profile.edit', 'password.edit', 'passcode.show', 'appearance.edit', 'ai.index', 'two-factor.show', 'password.confirm'),
            'accounts.show' => fn (Account $account) => route('accounts.show', $account),
            'accounts.report' => fn (Account $account) => route('accounts.report', $account),
        ],
        'admin' => [
            ...$plain('filament.admin.pages.dashboard', 'filament.admin.auth.profile', 'filament.admin.pages.ai-apps', 'filament.admin.resources.audit-logs.index', 'filament.admin.resources.backups.index'),
            ...$plain('filament.admin.resources.currencies.index', 'filament.admin.resources.currencies.create', 'filament.admin.resources.users.index', 'filament.admin.resources.users.create'),
            'filament.admin.resources.currencies.edit' => fn (Account $account) => route('filament.admin.resources.currencies.edit', $account->currency_id),
            'filament.admin.resources.users.edit' => fn (Account $account, User $user) => route('filament.admin.resources.users.edit', $user),
        ],
    ];
}

/** Addresses that answer with data, a file or a redirect. */
const NOT_PAGES = [
    'search', 'manifest', 'transactions.accounts', 'verification.verify', 'admin.backups.download', 'storage.local',
    'passport.authorizations.authorize', // Opens with a request from an app: see AiConnectionTest.
    'mcp.oauth.protected-resource', 'mcp.oauth.protected-resource.nested',
    'mcp.oauth.authorization-server', 'mcp.oauth.authorization-server.nested',
    'password.confirmation', 'two-factor.qr-code', 'two-factor.recovery-codes', 'two-factor.secret-key',
];

test('every page opens in both languages', function (string $visitor, string $name, string $locale) {
    $user = match ($visitor) {
        'unverified' => User::factory()->unverified()->create(),
        'admin' => User::factory()->create(['role' => 'admin']),
        default => User::factory()->create(),
    };
    $account = Account::factory()->for($user)->for(Currency::factory())->create();
    Transaction::factory()->for($user)->for($account)->count(3)->create();

    if (in_array($visitor, ['unverified', 'member', 'admin'], true)) {
        $this->actingAs($user);
    }

    if ($visitor === 'halfway') {
        $user->forceFill(['two_factor_secret' => encrypt('secret'), 'two_factor_confirmed_at' => now()])->save();
    }

    $this->withSession(['locale' => $locale, 'auth.password_confirmed_at' => time(), ...$visitor === 'halfway' ? ['login.id' => $user->id] : []])
        ->get(pagesByVisitor()[$visitor][$name]($account, $user))
        ->assertOk()
        ->assertSee('lang="'.$locale.'"', false);
})->with(function () {
    foreach (pagesByVisitor() as $visitor => $pages) {
        foreach (array_keys($pages) as $name) {
            foreach ($visitor === 'admin' ? ['en'] : ['en', 'ar'] as $locale) {
                yield "{$name} ({$locale})" => [$visitor, $name, $locale];
            }
        }
    }
});

test('no page is missing from the list above', function () {
    $listed = collect(pagesByVisitor())->flatMap(fn (array $pages) => array_keys($pages));

    $unlisted = collect(Route::getRoutes()->get('GET'))
        ->map->getName()
        ->filter()
        ->reject(fn (string $name) => str($name)->is(['filament.admin.auth.email-verification.*', 'filament.admin.auth.password-reset.*', 'filament.exports.*', 'filament.imports.*', 'livewire.*', '*livewire*', 'inertia.*', 'boost.*']))
        ->diff([...$listed, ...NOT_PAGES]);

    expect($unlisted->values()->all())->toBe([]);
});

test('every text the screens ask for exists in both languages', function (string $locale) {
    $texts = collect(["{$locale}.json", "public/{$locale}.json"])
        ->flatMap(fn (string $file) => array_keys(Arr::dot(File::json(resource_path("js/i18n/locales/{$file}")))));

    $asked = collect(File::allFiles(resource_path('js')))
        ->filter(fn ($file) => in_array($file->getExtension(), ['vue', 'ts'], true))
        ->flatMap(function ($file) {
            preg_match_all('/\bt\(\s*[\'"]([a-z0-9_]+(?:\.[a-z0-9_]+)+)[\'"]/', $file->getContents(), $found);

            return $found[1];
        })
        ->unique();

    expect($asked->count())->toBeGreaterThan(200)
        ->and($asked->diff($texts)->values()->all())->toBe([]);
})->with(['en', 'ar']);

test('a missing page says so in the language in use', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->withSession(['locale' => 'ar'])
        ->get('/accounts/acc-nope')
        ->assertNotFound()
        ->assertSee('dir="rtl"', false)
        ->assertSee('هذه الصفحة غير موجودة')
        ->assertSee(url('/dashboard'));
});

test('an address the app does not know goes by the language of the browser', function (string $header, string $text) {
    $this->get('/no-such-page', ['Accept-Language' => $header])->assertNotFound()->assertSee($text);
})->with([
    ['ar-JO,ar;q=0.9', 'هذه الصفحة غير موجودة'],
    ['en-US,en;q=0.9', "This page isn't here"],
    ['fr', "This page isn't here"],
]);

test('every error page has its own words, in both languages', function (int $code, string $locale) {
    Route::get('/fail', fn () => abort($code))->middleware('web');
    config(['app.debug' => false]);

    $page = $this->withSession(['locale' => $locale])->get('/fail')->assertStatus($code)->getContent();
    preg_match('/<h1>(.+?)<\/h1>/', $page, $title);

    expect((bool) preg_match('/\p{Arabic}/u', $title[1]))->toBe($locale === 'ar');
})->with([401, 403, 404, 419, 429, 500, 503])->with(['en', 'ar']);

test('a page from before an update is told to load anew', function () {
    $version = fn (?string $version) => $this->actingAs(User::factory()->create())
        ->get('/dashboard', ['X-Inertia' => 'true', 'X-Inertia-Version' => $version]);
    config(['app.asset_url' => 'https://assets.example.com/new']);

    $version('old')->assertStatus(409);
    $version(hash('xxh128', 'https://assets.example.com/new'))->assertOk();
});
