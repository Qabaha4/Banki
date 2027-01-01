<?php

use App\Http\Middleware\AdminOnly;
use App\Models\Account;
use App\Models\Activity;
use App\Models\AiConnection;
use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustHosts;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\HtmlString;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->withoutVite());

describe('accounts whose balance is withheld', function () {
    test('are listed after the others when sorting by balance, whatever they hold', function (string $order) {
        $user = User::factory()->create(['passcode_hash' => Hash::make('1234')]);
        $make = fn (string $name, int $balance, array $more = []) => Account::factory()
            ->withBalance($balance)->create(['user_id' => $user->id, 'name' => $name, ...$more]);

        $make('Middle', 500);
        $make('Locked rich', 900, ['is_locked' => true]);
        $make('Hidden poor', 1, ['hide_balance' => true]);
        $make('Small', 100);

        $this->actingAs($user)
            ->get(route('accounts.index', ['sort_by' => $order]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('accounts.2.name', 'Hidden poor')
                ->where('accounts.3.name', 'Locked rich'));
    })->with(['balance_asc', 'balance_desc']);
});

describe('guessing the passcode', function () {
    test('stops after 15 wrong ones in an hour, even for the right one', function () {
        $user = User::factory()->create(['passcode_hash' => Hash::make('1234')]);
        $this->actingAs($user);

        // Five a minute is what the route allows.
        foreach (range(1, 3) as $minute) {
            foreach (range(1, 5) as $attempt) {
                $this->post(route('passcode.verify'), ['passcode' => '0000']);
            }

            $this->travel(2)->minutes();
        }

        $this->post(route('passcode.verify'), ['passcode' => '1234'])
            ->assertSessionHasErrors(['passcode' => 'too_many_attempts'])
            ->assertSessionMissing('passcode_verified');
    });

    test('is recorded when the wrong one is typed anywhere, not only to unlock', function () {
        $user = User::factory()->create(['passcode_hash' => Hash::make('1234')]);
        $account = Account::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->delete(route('accounts.destroy', $account), ['passcode' => '0000']);

        expect(Activity::where('action', 'passcode_failed')->count())->toBe(1);
    });

    test('a passcode that is not text is refused', function () {
        $user = User::factory()->create(['passcode_hash' => Hash::make('1234')]);
        $account = Account::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->delete(route('accounts.destroy', $account), ['passcode' => ['1234']])
            ->assertSessionHasErrors('passcode');

        $this->assertModelExists($account);
    });
});

describe('a session that should no longer work', function () {
    test('is signed out once the password has changed elsewhere', function () {
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
        $this->get(route('dashboard'))->assertOk();

        $user->forceFill(['password' => Hash::make('changed-elsewhere')])->save();
        auth()->forgetGuards();

        $this->get(route('dashboard'))->assertRedirect(route('login'));
    });

    test('stays signed in for the one who changed the password', function () {
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
        $this->get(route('dashboard'));
        $this->put(route('password.update'), [
            'current_password' => 'password',
            'password' => 'a-new-password',
            'password_confirmation' => 'a-new-password',
        ])->assertSessionHasNoErrors();

        $this->get(route('dashboard'))->assertOk();
    });

    test('an AI app is shut out when the password is reset', function () {
        $user = User::factory()->create();
        AiConnection::factory()->create(['user_id' => $user->id]);

        $this->post(route('password.store'), [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'a-new-password',
            'password_confirmation' => 'a-new-password',
        ])->assertSessionHasNoErrors();

        expect($user->aiConnections()->count())->toBe(0);
    });
});

test('a password reset does not tell whether the address is registered', function (string $email) {
    User::factory()->create(['email' => 'known@example.com']);

    $this->post(route('password.store'), [
        'token' => 'wrong',
        'email' => $email,
        'password' => 'a-new-password',
        'password_confirmation' => 'a-new-password',
    ])->assertSessionHasErrors(['email' => __('passwords.token')]);
})->with(['known@example.com', 'nobody@example.com']);

test('the email address cannot be changed without the password', function (array $password) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('profile.update'), ['name' => $user->name, 'email' => 'thief@example.com', ...$password])
        ->assertSessionHasErrors('current_password');

    expect($user->fresh()->email)->toBe($user->email);
})->with([
    'none' => [[]],
    'wrong' => [['current_password' => 'wrong']],
]);

test('one address cannot go on trying one account after another', function () {
    foreach (range(1, 20) as $attempt) {
        $this->post(route('login.store'), ['email' => "someone{$attempt}@example.com", 'password' => 'guess']);
    }

    $this->post(route('login.store'), ['email' => 'another@example.com', 'password' => 'guess'])
        ->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toContain('Too many');
});

describe('what the browser is told', function () {
    test('only scripts of the app run on its pages', function () {
        config(['app.debug' => false]);
        // As when built: the development server running or not makes no difference.
        Vite::clearResolvedInstance();
        $this->swap(Illuminate\Foundation\Vite::class, new class extends Illuminate\Foundation\Vite
        {
            public function __invoke($entrypoints, $buildDirectory = null): HtmlString
            {
                return new HtmlString('');
            }

            public function isRunningHot(): bool
            {
                return false;
            }
        });

        $response = $this->get(route('home'))->assertOk();
        $policy = $response->headers->get('Content-Security-Policy');

        preg_match("/script-src 'self' 'nonce-([^']+)'/", $policy, $nonce);

        expect($nonce)->toHaveCount(2)
            ->and(preg_match_all('/<script(?![^>]*application\/json)(?![^>]*nonce="'.preg_quote($nonce[1] ?? 'none', '/').'")[^>]*>/', $response->getContent()))->toBe(0);
    });

    test('the admin panel cannot be framed by another site either', function () {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get('/admin')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Content-Security-Policy', "base-uri 'self'; object-src 'none'; frame-ancestors 'self'");
    });

    test('a forged appearance cookie does not reach the page', function () {
        $this->withUnencryptedCookie('appearance', 'x\\')
            ->get(route('home'))
            ->assertSee("const appearance = 'dark';", false);
    });

    test('a secure visit is to stay secure', function () {
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
        $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security');
    });
});

test('only the address of the app is answered to', function (string $host, bool $answered) {
    config(['app.url' => 'https://www.banki.example']);

    $patterns = array_filter((new TrustHosts(app()))->hosts());

    expect(collect($patterns)->contains(fn (string $pattern) => preg_match("#{$pattern}#i", $host) === 1))->toBe($answered);
})->with([
    ['banki.example', true],
    ['www.banki.example', true],
    ['evil.example', false],
    ['banki.example.evil.example', false],
    ['evilbanki.example', false],
]);

test('admin rights are checked on every action in the panel', function () {
    $this->get('/admin');

    expect(Livewire::getPersistentMiddleware())->toContain(AdminOnly::class);
});

describe('the audit log', function () {
    test('records signing in, failing to, and signing out', function () {
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong']);
        $this->post(route('login.store'), ['email' => 'nobody@example.com', 'password' => 'wrong']);
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
        $this->post(route('logout'));

        expect(AuditLog::whereIn('action', ['signed_in', 'signed_out', 'sign_in_failed'])->orderBy('id')->pluck('action')->all())
            ->toBe(['sign_in_failed', 'sign_in_failed', 'signed_in', 'signed_out']);
    });

    test('keeps what a user did after that user is deleted for good', function () {
        $user = User::factory()->create();
        AuditLog::record('signed_in', $user, 'Signed in');

        $user->forceDelete();

        $this->assertDatabaseHas('audit_logs', ['action' => 'signed_in', 'user_id' => null]);
    });
});

test('an address bar filled with nonsense still gets a page', function (string $route) {
    $this->actingAs(User::factory()->create())
        ->get(route($route, ['search' => ['x'], 'type' => ['x'], 'sort_by' => ['x'], 'subject_type' => ['x']]))
        ->assertOk();
})->with(['accounts.index', 'transactions.index', 'activity.index']);

test('an amount larger than can be stored is refused', function () {
    $user = User::factory()->create();
    $account = Account::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->post(route('transactions.store'), ['account_id' => $account->id, 'type' => 'income', 'amount' => '1e30', 'transaction_date' => now()->toDateString()])
        ->assertSessionHasErrors('amount');
});

test('people with a password anyone can read are not created in production', function (string $seeder) {
    app()->detectEnvironment(fn () => 'production');

    app($seeder)->run();

    expect(User::count())->toBe(0);
})->with([AdminUserSeeder::class, DemoSeeder::class]);

test('registering AI apps is limited', function () {
    $register = fn () => $this->postJson('/oauth/register', ['client_name' => 'App', 'redirect_uris' => ['http://localhost/callback']]);

    foreach (range(1, 10) as $time) {
        $register()->assertCreated();
    }

    $register()->assertTooManyRequests();
});
