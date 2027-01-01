<?php

use App\Filament\Admin\Resources\AuditLogs\Pages\ListAuditLogs;
use App\Filament\Admin\Resources\Backups\Pages\ListBackups;
use App\Filament\Admin\Resources\Currencies\Pages\ListCurrencies;
use App\Filament\Admin\Resources\Users\Pages\CreateUser;
use App\Filament\Admin\Resources\Users\Pages\EditUser;
use App\Filament\Admin\Resources\Users\Pages\ListUsers;
use App\Filament\Admin\Widgets\AdminStats;
use App\Filament\Admin\Widgets\LatestChanges;
use App\Filament\Admin\Widgets\NewUsersChart;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Backup;
use App\Models\Currency;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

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
    'AI apps' => '/admin/ai-apps',
    'audit logs' => '/admin/audit-logs',
    'backups' => '/admin/backups',
    'profile' => '/admin/profile',
]);

test('admin panel is forbidden to regular users', function () {
    $this->actingAs(User::factory()->create(['role' => 'user']))
        ->get('/admin')
        ->assertForbidden();
});

test('an admin can change the role of others, but never their own', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $other = User::factory()->create();
    $this->actingAs($admin);

    Livewire::test(EditUser::class, ['record' => $other->id])
        ->assertFormFieldEnabled('role')
        ->fillForm(['role' => 'admin'])
        ->call('save')
        ->assertHasNoFormErrors();
    expect($other->refresh()->role)->toBe('admin');

    Livewire::test(EditUser::class, ['record' => $admin->id])
        ->assertFormFieldDisabled('role')
        ->fillForm(['role' => 'user'])
        ->assertFormFieldDisabled('role')
        ->call('save')
        ->assertHasNoFormErrors();
    expect($admin->refresh()->role)->toBe('admin');
});

describe('as an admin', function () {
    beforeEach(function () {
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->person = User::factory()->create();
        $this->actingAs($this->admin);
    });

    test('there is one dashboard, and it is ours', function () {
        $this->get('/admin')->assertOk()->assertSeeLivewire(AdminStats::class);

        Filament::setCurrentPanel('admin');
        $labels = collect(Filament::getNavigation())->flatMap(fn ($group) => collect($group->getItems())->map->getLabel());
        expect($labels->countBy()->get('Dashboard'))->toBe(1);
    });

    test('the dashboard counts everyone, not only the admin', function () {
        Account::factory()->count(2)->create();

        Livewire::test(AdminStats::class)->assertSee('Accounts')->assertSeeInOrder(['Accounts', '2', 'Transactions']);
        Livewire::test(NewUsersChart::class)->assertOk();
        Livewire::test(LatestChanges::class)->assertCanSeeTableRecords(AuditLog::latest('id')->limit(1)->get());
    });

    test('each user is listed with their own accounts', function () {
        Account::factory()->count(3)->for($this->person)->create();

        Livewire::test(ListUsers::class)->assertTableColumnStateSet('accounts_count', 3, $this->person);
    });

    test('turning off two-factor really turns it off', function () {
        $this->person->forceFill(['two_factor_secret' => encrypt('x'), 'two_factor_recovery_codes' => encrypt('[]'), 'two_factor_confirmed_at' => now()])->save();

        Livewire::test(ListUsers::class)->callAction(TestAction::make('reset_2fa')->table($this->person));

        expect($this->person->refresh()->only(['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at']))->each->toBeNull();
    });

    test('an email is verified from the form, and the day then stays', function () {
        $this->person->forceFill(['email_verified_at' => null])->save();
        $edit = fn () => Livewire::test(EditUser::class, ['record' => $this->person->id]);

        $edit()->assertSchemaStateSet(['email_verified' => false])->fillForm(['email_verified' => true])->call('save')->assertHasNoFormErrors();
        $day = $this->person->refresh()->email_verified_at;
        expect($day)->not->toBeNull();

        $this->travel(1)->day();
        $edit()->fillForm(['name' => 'New name'])->call('save')->assertHasNoFormErrors();
        expect($this->person->refresh()->email_verified_at->equalTo($day))->toBeTrue()
            ->and($this->person->name)->toBe('New name');

        $edit()->fillForm(['email_verified' => false])->call('save');
        expect($this->person->refresh()->email_verified_at)->toBeNull();
    });

    test('a new user can sign in with what the admin typed', function () {
        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Sara', 'email' => 'sara@example.com', 'password' => 'a-long-password', 'email_verified' => true, 'role' => 'user'])
            ->call('create')
            ->assertHasNoFormErrors();

        $sara = User::where('email', 'sara@example.com')->sole();
        expect($sara->hasVerifiedEmail())->toBeTrue()
            ->and(Hash::check('a-long-password', $sara->password))->toBeTrue();
    });

    test('an admin cannot delete themselves, alone or among others', function () {
        Livewire::test(EditUser::class, ['record' => $this->admin->id])->assertActionHidden(DeleteAction::class);
        Livewire::test(ListUsers::class)
            ->assertActionHidden(TestAction::make(DeleteAction::class)->table($this->admin))
            ->selectTableRecords([$this->admin->id, $this->person->id])
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

        expect($this->admin->fresh()->trashed())->toBeFalse()
            ->and(User::withTrashed()->find($this->person->id)->trashed())->toBeTrue();
    });

    test('a deleted user can be opened and restored', function () {
        $this->person->delete();

        Livewire::test(EditUser::class, ['record' => $this->person->id])->callAction('restore');

        expect($this->person->fresh()->trashed())->toBeFalse();
    });

    test('a new rate is saved', function () {
        $euro = Currency::factory()->create(['code' => 'EUR', 'exchange_rate' => null]);

        Livewire::test(ListCurrencies::class)
            ->callAction(TestAction::make('update_exchange_rate')->table($euro), ['exchange_rate' => 1.08, 'notes' => 'From the bank'])
            ->assertHasNoFormErrors();

        expect($euro->refresh()->only(['exchange_rate', 'rate_source', 'notes']))->toBe(['exchange_rate' => '1.080000', 'rate_source' => 'Manual', 'notes' => 'From the bank']);
    });

    test('a currency that someone uses cannot be deleted', function () {
        $used = Account::factory()->for($this->person)->create()->currency;
        $unused = Currency::factory()->create();

        Livewire::test(ListCurrencies::class)
            ->assertActionHidden(TestAction::make(DeleteAction::class)->table($used))
            ->assertActionVisible(TestAction::make(DeleteAction::class)->table($unused))
            ->selectTableRecords([$used->id, $unused->id])
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

        expect($used->fresh()->trashed())->toBeFalse()
            ->and(Currency::withTrashed()->find($unused->id)->trashed())->toBeTrue();

        Livewire::test(ListCurrencies::class)
            ->filterTable('trashed', true)
            ->selectTableRecords([$used->id, $unused->id])
            ->callAction(TestAction::make(ForceDeleteBulkAction::class)->table()->bulk());

        expect(Currency::withTrashed()->find($unused->id))->toBeNull()
            ->and($used->fresh())->not->toBeNull();
    });

    test('the details of a change show only what changed', function () {
        $this->person->update(['name' => 'Another name']);

        Livewire::test(ListAuditLogs::class)
            ->mountAction(TestAction::make('view')->table(AuditLog::where('action', 'updated')->latest('id')->first()))
            ->assertMountedActionModalSee(['Name', 'Another name'])
            ->assertMountedActionModalDontSee(['Created At', 'Email Verified At', 'Role']);
    });

    test('a backup is made, and one is uploaded', function () {
        Storage::fake('backups');

        Livewire::test(ListBackups::class)->callAction('createBackup')->assertNotified('Backup created');
        $made = Backup::sole();
        expect($made->isCompleted())->toBeTrue();

        $zip = UploadedFile::fake()->createWithContent('mine.zip', Storage::disk('backups')->get($made->file_path));
        Livewire::test(ListBackups::class)->callAction('uploadBackup', ['file' => $zip])->assertHasNoFormErrors()->assertNotified('Backup uploaded');

        $uploaded = Backup::whereKeyNot($made->id)->sole();
        expect($uploaded->filename)->toStartWith('mine-');
        Storage::disk('backups')->assertExists($uploaded->file_path);
    });
});
