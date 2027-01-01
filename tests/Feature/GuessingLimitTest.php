<?php

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('the passcode has one limit wherever it is typed', function () {
    $user = User::factory()->create(['passcode_hash' => Hash::make('1234')]);
    $account = Account::factory()->create(['user_id' => $user->id]);
    $this->actingAs($user);

    foreach (range(1, 5) as $try) {
        $this->put(route('accounts.update', $account), ['passcode' => '0000']);
    }

    $this->put(route('accounts.update', $account), ['passcode' => '1234'])
        ->assertSessionHasErrors(['passcode' => 'too_many_attempts']);
    $this->post(route('passcode.verify'), ['passcode' => '1234'])
        ->assertSessionHasErrors(['passcode' => 'too_many_attempts']);
});

test('a password asked for again cannot be guessed without end', function (string $method, string $route, string $field) {
    $this->actingAs(User::factory()->create());

    foreach (range(1, 6) as $try) {
        $this->{$method}(route($route), [$field => 'wrong']);
    }

    $this->{$method}(route($route), [$field => 'password'])->assertSessionHasErrors($field);
    expect(session('errors')->first($field))->toContain('seconds');
})->with([
    ['delete', 'profile.destroy', 'password'],
    ['delete', 'passcode.destroy', 'current_password'],
]);

test('sign-up and password emails are limited', function (string $route) {
    foreach (range(1, 6) as $try) {
        $this->post(route($route), []);
    }

    $this->post(route($route), []);
    expect(session('errors')->first('email'))->toContain('seconds');
})->with(['register.store', 'password.email', 'password.store']);
