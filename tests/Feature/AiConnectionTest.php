<?php

use App\Filament\Admin\Pages\AiApps;
use App\Filament\Admin\Resources\Users\Pages\EditUser;
use App\Mcp\Permission;
use App\Models\AiConnection;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AiAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Passport;
use League\OAuth2\Server\Exception\OAuthServerException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/** Getting an AI app in, deciding what it may do, and getting it out again. */
beforeEach(function () {
    $this->withoutVite();

    static $keys;
    $keys ??= (function () {
        $pair = openssl_pkey_new(['private_key_bits' => 2048]);
        openssl_pkey_export($pair, $private);

        return [$private, openssl_pkey_get_details($pair)['key']];
    })();
    config(['passport.private_key' => $keys[0], 'passport.public_key' => $keys[1]]);

    $this->user = User::factory()->create();
    app(AiAccess::class)->setDefaults(['view_accounts', 'view_transactions', 'add_entries']);

    $this->verifier = Str::random(64);
    $this->callback = 'https://claude.ai/api/mcp/auth_callback';

    // As the app does it: introduce itself, then send the user over.
    $this->register = fn (?string $callback = null): TestResponse => $this->postJson('/oauth/register', [
        'client_name' => 'Claude',
        'redirect_uris' => [$callback ?? $this->callback],
    ]);

    $this->askUrl = fn (string $client) => '/oauth/authorize?'.http_build_query([
        'client_id' => $client,
        'redirect_uri' => $this->callback,
        'response_type' => 'code',
        'scope' => 'mcp:use',
        'state' => 'abc',
        'code_challenge' => strtr(rtrim(base64_encode(hash('sha256', $this->verifier, true)), '='), '+/', '-_'),
        'code_challenge_method' => 'S256',
    ]);

    $this->letIn = function (array $permissions, ?string $client = null): array {
        $client ??= ($this->register)()->assertCreated()->json('client_id');
        $page = $this->actingAs($this->user, 'web')->get(($this->askUrl)($client))->assertOk();

        $answer = $this->post('/oauth/authorize', [
            'auth_token' => $page->viewData('page')['props']['authToken'],
            'permissions' => $permissions,
            'timezone' => 'Asia/Amman',
        ])->assertRedirect();
        parse_str(parse_url($answer->headers->get('Location'), PHP_URL_QUERY), $query);

        return [$client, $query];
    };

    $this->exchange = fn (string $client, array $with) => $this->postJson('/oauth/token', ['client_id' => $client, ...$with]);

    $this->tools = function (string $token): TestResponse {
        auth()->forgetGuards();

        return $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'], ['Authorization' => "Bearer {$token}"]);
    };
});

test('an app finds the way in, is let in, and comes back with a new token', function () {
    $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])
        ->assertUnauthorized()
        ->assertHeader('WWW-Authenticate', 'Bearer realm="mcp", resource_metadata="'.url('/.well-known/oauth-protected-resource/mcp').'"');
    $this->getJson('/.well-known/oauth-protected-resource/mcp')->assertOk()->assertJson(['resource' => url('/mcp')]);
    $this->getJson('/.well-known/oauth-authorization-server')->assertOk()->assertJson([
        'registration_endpoint' => url('/oauth/register'),
        'code_challenge_methods_supported' => ['S256'],
    ]);

    [$client, $query] = ($this->letIn)(['view_accounts', 'add_entries']);
    expect($query['state'])->toBe('abc');

    $tokens = ($this->exchange)($client, [
        'grant_type' => 'authorization_code',
        'code' => $query['code'],
        'code_verifier' => $this->verifier,
        'redirect_uri' => $this->callback,
    ])->assertOk()->json();
    expect($tokens['expires_in'])->toBeLessThanOrEqual(3600);

    $connection = AiConnection::sole();
    expect($connection->only(['user_id', 'client_id', 'name', 'permissions', 'timezone']))->toBe([
        'user_id' => $this->user->id,
        'client_id' => $client,
        'name' => 'Claude',
        'permissions' => ['view_accounts', 'add_entries'],
        'timezone' => 'Asia/Amman',
    ])->and($connection->isLive())->toBeTrue();

    $names = ($this->tools)($tokens['access_token'])->assertOk()->json('result.tools.*.name');
    expect($names)->toBe(['list_accounts', 'add_transaction'])
        ->and($connection->refresh()->last_used_at)->not->toBeNull();

    $newer = ($this->exchange)($client, ['grant_type' => 'refresh_token', 'refresh_token' => $tokens['refresh_token']])->assertOk()->json();
    ($this->tools)($newer['access_token'])->assertOk();

    // A used token is spent. The newest lasts thirty days without being used.
    ($this->exchange)($client, ['grant_type' => 'refresh_token', 'refresh_token' => $tokens['refresh_token']])->assertStatus(400);
    expect(Passport::refreshToken()->newQuery()->where('revoked', false)->sole()->expires_at->diffInDays(now(), true))->toEqualWithDelta(30, 0.01);

    $this->travel(31)->days();
    expect($connection->isLive())->toBeFalse();
});

test('a disconnected app is out at once and cannot come back by itself', function () {
    [$client, $query] = ($this->letIn)(['view_accounts']);
    $tokens = ($this->exchange)($client, ['grant_type' => 'authorization_code', 'code' => $query['code'], 'code_verifier' => $this->verifier, 'redirect_uri' => $this->callback])->json();
    ($this->tools)($tokens['access_token'])->assertOk();

    auth()->forgetGuards();
    $this->actingAs($this->user, 'web')->delete(route('ai.destroy', AiConnection::sole()))->assertRedirect();

    expect(AiConnection::count())->toBe(0);
    ($this->tools)($tokens['access_token'])->assertUnauthorized();
    ($this->exchange)($client, ['grant_type' => 'refresh_token', 'refresh_token' => $tokens['refresh_token']])->assertStatus(400);
});

test('only known apps can introduce themselves', function (string $callback, int $status) {
    ($this->register)($callback)->assertStatus($status);
})->with([
    'Claude' => ['https://claude.ai/api/mcp/auth_callback', 201],
    'ChatGPT' => ['https://chatgpt.com/connector_platform_oauth_redirect', 201],
    'Claude Code' => ['http://localhost:51234/callback', 201],
    'another site' => ['https://evil.example/callback', 400],
    'a name that looks alike' => ['https://claude.ai.evil.example/callback', 400],
]);

test('the page to let an app in shows what the admin allows, with only reading ticked', function () {
    $client = ($this->register)()->json('client_id');

    $this->actingAs($this->user, 'web')->get(($this->askUrl)($client))->assertInertia(fn ($page) => $page
        ->component('auth/ConnectApp')
        ->where('app', 'Claude')
        ->where('host', 'claude.ai')
        ->where('onThisComputer', false)
        ->where('permissions', [
            ['name' => 'view_accounts', 'onlyReads' => true],
            ['name' => 'view_transactions', 'onlyReads' => true],
            ['name' => 'add_entries', 'onlyReads' => false],
        ]));
});

test('a guest signs in first, and the page then opens in full', function () {
    $url = ($this->askUrl)(($this->register)()->json('client_id'));

    $this->get($url)->assertRedirect(route('login'));
    $this->get($url, ['X-Inertia' => 'true'])->assertStatus(409)->assertHeader('X-Inertia-Location');
});

test('an address has to be verified before an app is let in', function () {
    $this->user->forceFill(['email_verified_at' => null])->save();

    $this->actingAs($this->user, 'web')->get(($this->askUrl)(($this->register)()->json('client_id')))
        ->assertRedirect(route('verification.notice'));
});

test('a user cannot hand out what the admin has not allowed', function () {
    $client = ($this->register)()->json('client_id');
    $page = $this->actingAs($this->user, 'web')->get(($this->askUrl)($client));

    $this->post('/oauth/authorize', [
        'auth_token' => $page->viewData('page')['props']['authToken'],
        'permissions' => ['view_accounts', 'delete_transactions'],
    ])->assertSessionHasErrors('permissions.1');
    expect(AiConnection::count())->toBe(0);

    $connection = AiConnection::factory()->for($this->user)->create(['permissions' => ['view_accounts']]);
    $this->patch(route('ai.update', $connection), ['permissions' => ['delete_transactions']])->assertSessionHasErrors('permissions.0');
    expect($connection->refresh()->permissions)->toBe(['view_accounts']);
});

test('an app that is refused gets nothing', function () {
    $client = ($this->register)()->json('client_id');
    $page = $this->actingAs($this->user, 'web')->get(($this->askUrl)($client));

    $location = $this->delete('/oauth/authorize', ['auth_token' => $page->viewData('page')['props']['authToken']])->headers->get('Location');

    expect($location)->toStartWith($this->callback)->toContain('error=access_denied')
        ->and(AiConnection::count())->toBe(0);
});

test('nothing is allowed until the admin says so, and one user can differ', function () {
    $access = app(AiAccess::class);
    $access->setDefaults([]);
    $connection = AiConnection::factory()->for($this->user)->create();

    expect($connection->granted())->toBe([]);

    $access->setDefaults(['view_accounts', 'edit_transactions']);
    expect($connection->granted())->toBe([Permission::ViewAccounts, Permission::EditTransactions]);

    $this->user->update(['ai_permissions' => ['view_accounts']]);
    expect($connection->refresh()->granted())->toBe([Permission::ViewAccounts]);

    $this->user->update(['ai_permissions' => []]);
    expect($connection->refresh()->granted())->toBe([]);
});

test('the admin sets the default, and it is written down', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']), 'web');

    Livewire::test(AiApps::class)
        ->assertSchemaStateSet(['permissions' => ['view_accounts', 'view_transactions', 'add_entries']])
        ->fillForm(['permissions' => ['view_accounts']])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    expect(app(AiAccess::class)->defaults())->toBe([Permission::ViewAccounts])
        ->and(AuditLog::where('model_type', 'App\Models\Setting')->latest('id')->first()->new_values['value'])->toBe(['view_accounts']);
});

test('the admin decides for one user, and can go back to the default', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']), 'web');
    $edit = fn () => Livewire::test(EditUser::class, ['record' => $this->user->id]);

    $edit()->call('save')->assertHasNoFormErrors();
    expect($this->user->refresh()->ai_permissions)->toBeNull();

    $edit()->fillForm(['has_own_ai_permissions' => true, 'ai_permissions' => ['add_entries']])->call('save')->assertHasNoFormErrors();
    expect($this->user->refresh()->ai_permissions)->toBe(['add_entries']);

    $edit()->fillForm(['has_own_ai_permissions' => true, 'ai_permissions' => []])->call('save')->assertHasNoFormErrors();
    expect($this->user->refresh()->ai_permissions)->toBe([]);

    $edit()->assertSchemaStateSet(['has_own_ai_permissions' => true])->fillForm(['has_own_ai_permissions' => false])->call('save')->assertHasNoFormErrors();
    expect($this->user->refresh()->ai_permissions)->toBeNull();
});

test('a user changes what an app may do, and its time zone', function () {
    $connection = AiConnection::factory()->for($this->user)->create(['permissions' => ['view_accounts']]);
    $this->actingAs($this->user, 'web');

    $this->patch(route('ai.update', $connection), ['permissions' => ['add_entries']])->assertSessionHasNoErrors();
    $this->patch(route('ai.update', $connection), ['timezone' => 'Asia/Riyadh'])->assertSessionHasNoErrors();
    expect($connection->refresh()->only(['permissions', 'timezone']))->toBe(['permissions' => ['add_entries'], 'timezone' => 'Asia/Riyadh']);

    $this->patch(route('ai.update', $connection), ['timezone' => 'Mars/Base'])->assertSessionHasErrors('timezone');

    $this->get(route('ai.index'))->assertInertia(fn ($page) => $page
        ->component('settings/AiApps')
        ->where('address', url('/mcp'))
        ->where('connections.0.permissions', ['add_entries']));
});

test('a connection belongs to one user only', function () {
    $connection = AiConnection::factory()->create();
    $this->actingAs($this->user, 'web');

    $this->patch(route('ai.update', $connection), ['permissions' => []])->assertForbidden();
    $this->delete(route('ai.destroy', $connection))->assertForbidden();
    $this->get(route('ai.index'))->assertInertia(fn ($page) => $page->has('connections', 0));
});

test('an old token does not fill the log, but a fault of the server is written down', function () {
    Exceptions::fake();

    ($this->tools)('not.a.token')->assertUnauthorized();
    Exceptions::assertNothingReported();

    report(OAuthServerException::serverError('broken'));
    Exceptions::assertReported(OAuthServerException::class);
});
