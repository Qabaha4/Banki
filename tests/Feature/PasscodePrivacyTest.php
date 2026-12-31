<?php

use App\Models\Account;
use App\Models\User;
use App\Services\PasscodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create(['passcode_hash' => Hash::make('1234')]);
    $this->actingAs($this->user);
    $this->account = Account::factory()->create(['user_id' => $this->user->id, 'balance' => 500, 'hide_balance' => true]);
});

test('a hidden balance is not sent until the passcode is given', function (string $route) {
    $path = $route === 'accounts.show' ? 'account.balance' : 'accounts.0.balance';
    $url = route($route, $route === 'accounts.show' ? $this->account : []);

    $this->get($url)->assertInertia(fn ($page) => $page->where($path, null));

    $this->post(route('passcode.verify'), ['passcode' => '1234']);

    $this->get($url)->assertInertia(fn ($page) => $page->where($path, fn ($balance) => (float) $balance === 500.0));
})->with(['accounts.index', 'accounts.show']);

test('showing a hidden balance again takes the passcode', function () {
    $this->post(route('accounts.toggle-hide-balance', $this->account))->assertSessionHasErrors('passcode');
    expect($this->account->refresh()->hide_balance)->toBeTrue();

    $this->post(route('accounts.toggle-hide-balance', $this->account), ['passcode' => '1234']);
    expect($this->account->refresh()->hide_balance)->toBeFalse();
});

test('deleting an account takes the passcode', function () {
    $this->delete(route('accounts.destroy', $this->account))->assertSessionHasErrors('passcode');
    expect(Account::find($this->account->id))->not->toBeNull();

    $this->delete(route('accounts.destroy', $this->account), ['passcode' => '1234']);
    expect(Account::find($this->account->id))->toBeNull();
});

test('the passcode is asked for again after a while without a request', function () {
    $this->post(route('passcode.verify'), ['passcode' => '1234']);

    $this->travel(PasscodeService::IDLE_SECONDS - 10)->seconds();
    $this->get(route('accounts.index'))->assertInertia(fn ($page) => $page->where('passcodeUnlocked', true));

    // Busy a moment ago, so the time started again.
    $this->travel(PasscodeService::IDLE_SECONDS - 10)->seconds();
    $this->get(route('accounts.index'))->assertInertia(fn ($page) => $page->where('passcodeUnlocked', true));

    $this->travel(PasscodeService::IDLE_SECONDS)->seconds();
    $this->get(route('accounts.index'))->assertInertia(fn ($page) => $page
        ->where('passcodeUnlocked', false)
        ->where('accounts.0.balance', null));
});
