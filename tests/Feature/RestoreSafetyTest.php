<?php

use App\Models\AuditLog;
use App\Models\User;
use App\Services\BackupService;
use App\Services\RestoreService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    // Not in a transaction: a restore switches the foreign keys off, which
    // SQLite only does outside one.
    $this->artisan('migrate:fresh');

    Storage::fake('backups');

    // A restore writes into the public files.
    $this->storage = storage_path('framework/testing/restore-safety');
    File::ensureDirectoryExists("{$this->storage}/app/public");
    $this->app->useStoragePath($this->storage);
});

afterEach(fn () => File::deleteDirectory($this->storage));

test('restoring a backup does not erase what has happened since', function () {
    $user = User::factory()->create();
    $backup = app(BackupService::class)->create();
    AuditLog::record('sign_in_failed', $user, 'After the backup');

    app(RestoreService::class)->restore($backup);

    $this->assertDatabaseHas('audit_logs', ['description' => 'After the backup', 'user_id' => $user->id]);
    $this->assertDatabaseHas('audit_logs', ['action' => 'backup_restored']);
});

test('restoring a backup puts no file there that a server would run', function () {
    User::factory()->create();

    foreach (['photo.png', 'shell.php', 'shell.phtml', '.htaccess'] as $name) {
        File::put("{$this->storage}/app/public/{$name}", 'content');
    }

    $backup = app(BackupService::class)->create();
    File::cleanDirectory("{$this->storage}/app/public");

    app(RestoreService::class)->restore($backup);

    expect(collect(File::files("{$this->storage}/app/public", hidden: true))->map->getFilename()->all())
        ->toBe(['photo.png']);
});
