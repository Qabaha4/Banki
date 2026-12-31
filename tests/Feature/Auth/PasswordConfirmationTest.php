<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('confirm password screen can be rendered', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('password.confirm'));

    $response->assertStatus(200);

    $response->assertInertia(fn (Assert $page) => $page
        ->component('auth/ConfirmPassword')
    );
});

test('password confirmation requires authentication', function () {
    $response = $this->get(route('password.confirm'));

    $response->assertRedirect(route('login'));
});

test('browsing the app does not use up the tries at confirming a password', function () {
    $user = User::factory()->create();

    foreach (range(1, 8) as $visit) {
        $this->actingAs($user)->get(route('report.index'))->assertOk();
    }

    $this->actingAs($user)
        ->post(route('password.confirm.store'), ['password' => 'password'])
        ->assertSessionHasNoErrors()
        ->assertRedirect();
});

test('too many wrong passwords are explained beside the field', function () {
    $user = User::factory()->create();

    foreach (range(1, 6) as $attempt) {
        $this->actingAs($user)->post(route('password.confirm.store'), ['password' => 'wrong-password']);
    }

    $response = $this->actingAs($user)
        ->from(route('password.confirm'))
        ->post(route('password.confirm.store'), ['password' => 'password']);

    $response->assertRedirect(route('password.confirm'));
    expect(session('errors')->first('password'))->toContain('Too many');
});
