<?php

use App\Models\Account;
use App\Models\Activity;
use App\Models\Currency;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    $account = Account::factory()->create([
        'user_id' => $this->user->id,
        'currency_id' => Currency::factory()->create(['code' => 'JOD'])->id,
        'name' => 'مدخرات',
    ]);
    $add = fn (string $type, float $amount) => Transaction::create([
        'account_id' => $account->id,
        'type' => $type,
        'amount' => $amount,
        'transaction_date' => now(),
    ]);

    $add('income', 1234.5);
    $add('expense', 20.25)->update(['amount' => 30.75]);
    $add('expense', 99)->delete();
    Activity::log('passcode_failed', null, $this->user, 'Failed passcode verification attempt', null, 'passcode');

    $this->found = fn (string $search, string $locale): array => collect(
        $this->withSession(['locale' => $locale])
            ->get(route('activity.index', ['search' => $search]))
            ->assertOk()
            ->viewData('page')['props']['activities']['data']
    )->map(fn (array $entry) => class_basename($entry['subject_type']).' '.$entry['action'].' '.(float) ($entry['metadata']['amount'] ?? 0))->sort()->values()->all();
});

test('activity is found by the words shown in arabic', function (string $search, array $expected) {
    expect(($this->found)($search, 'ar'))->toBe($expected);
})->with([
    'type' => ['دخل', ['Transaction created 1234.5']],
    'action' => ['تعديل', ['Transaction updated 30.75']],
    'whole sentence' => ['تم حذف مصروف', ['Transaction deleted 99']],
    'without hamza and dots' => ['اضافه مصروف', ['Transaction created 20.25', 'Transaction created 99']],
    'amount' => ['1,234.500', ['Transaction created 1234.5']],
    'arabic digits' => ['٣٠٫٧٥', ['Transaction updated 30.75']],
    'copied from the page' => ["بقيمة \u{2066}JOD\u{00A0}30.750\u{2069}", ['Transaction updated 30.75']],
    'passcode' => ['محاولة خاطئة', ['passcode passcode_failed 0']],
    'account' => ['إنشاء الحساب', ['Account created 0']],
    'account name' => ['مدخرات حذف', ['Transaction deleted 99']],
    'nothing' => ['قطار', []],
]);

test('activity is found by the words shown in english', function (string $search, array $expected) {
    expect(($this->found)($search, 'en'))->toBe($expected);
})->with([
    'reworded entry' => ['Updated expense', ['Transaction updated 30.75']],
    'deleted entry' => ['deleted expense of JOD 99', ['Transaction deleted 99']],
    'passcode' => ['failed passcode', ['passcode passcode_failed 0']],
    'account' => ["created account 'مدخرات'", ['Account created 0']],
]);

test('searching does not reach other people\'s activity', function () {
    $this->actingAs(User::factory()->create());

    expect(($this->found)('مصروف', 'ar'))->toBe([])->and(($this->found)('JOD', 'en'))->toBe([]);
});

test('searching does not reach entries about a locked account', function () {
    $this->user->forceFill(['passcode_hash' => Hash::make('1234')])->save();
    Account::query()->update(['is_locked' => true]);

    expect(($this->found)('مصروف', 'ar'))->toBe([])->and(($this->found)('مدخرات', 'ar'))->toBe([]);
});
