<?php

use App\Models\Currency;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('admin panel pages render for an admin', function (string $path) {
    $admin = User::factory()->create(['role' => 'admin']);
    $currency = Currency::factory()->create();

    $path = str_replace(['{user}', '{currency}'], [$admin->getKey(), $currency->getKey()], $path);

    $this->actingAs($admin)->get($path)->assertOk();
})->with([
    'dashboard' => '/admin',
    'users' => '/admin/users',
    'create user' => '/admin/users/create',
    'edit user' => '/admin/users/{user}/edit',
    'currencies' => '/admin/currencies',
    'create currency' => '/admin/currencies/create',
    'edit currency' => '/admin/currencies/{currency}/edit',
    'audit logs' => '/admin/audit-logs',
    'backups' => '/admin/backups',
    'profile' => '/admin/profile',
]);

test('admin panel is forbidden to regular users', function () {
    $this->actingAs(User::factory()->create(['role' => 'user']))
        ->get('/admin')
        ->assertForbidden();
});
