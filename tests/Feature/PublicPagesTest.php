<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->withoutVite());

test('public pages render for guests', function (string $path, string $component) {
    $this->get($path)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component($component));
})->with([
    'landing' => ['/', 'Welcome'],
    'sign in' => ['/login', 'auth/Login'],
    'register' => ['/register', 'auth/Register'],
    'forgot password' => ['/forgot-password', 'auth/ForgotPassword'],
    'reset password' => ['/reset-password/token?email=someone@example.com', 'auth/ResetPassword'],
]);

test('switching to arabic renders the page right to left', function () {
    $this->post(route('locale.switch'), ['locale' => 'ar']);

    $this->get('/login')
        ->assertSee('lang="ar" dir="rtl"', false)
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'ar'));
});

test('a failed sign in is explained in arabic', function () {
    $user = User::factory()->create();

    $this->withSession(['locale' => 'ar'])
        ->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password'])
        ->assertSessionHasErrors(['email' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة.']);
});

test('registration errors are explained in arabic', function () {
    $this->withSession(['locale' => 'ar'])
        ->post(route('register.store'), ['name' => '', 'email' => 'someone@example.com', 'password' => 'short', 'password_confirmation' => 'short'])
        ->assertSessionHasErrors([
            'name' => 'حقل الاسم مطلوب.',
            'password' => 'يجب ألا يقل كلمة المرور عن 8 أحرف.',
        ]);
});

test('the public page strings exist in both languages', function () {
    $keys = fn (string $locale) => collect(Arr::dot(
        json_decode(file_get_contents(resource_path("js/i18n/locales/public/{$locale}.json")), true)['public']
    ))->keys()->sort()->values()->all();

    expect($keys('ar'))->toBe($keys('en'));
});
