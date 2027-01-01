<?php

use App\Helpers\PkSwapHelper;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

test('indexes that were lost when the ids changed come back', function () {
    Schema::table('accounts', fn (Blueprint $table) => $table->index('user_id', 'kept_for_the_link'));
    Schema::table('accounts', fn (Blueprint $table) => $table->dropUnique(['user_id', 'name']));
    Schema::table('sessions', fn (Blueprint $table) => $table->dropIndex(['user_id']));

    $restore = require database_path('migrations/2026_08_01_000003_restore_indexes_lost_when_ids_changed.php');
    $restore->up();
    // Again, on a database that has them all.
    $restore->up();

    expect(Schema::hasIndex('accounts', ['user_id', 'name'], 'unique'))->toBeTrue()
        ->and(Schema::hasIndex('sessions', ['user_id']))->toBeTrue();

    Schema::table('accounts', fn (Blueprint $table) => $table->dropIndex('kept_for_the_link'));
});

test('logs that pointed at whole numbers can point at text', function () {
    Schema::table('activities', fn (Blueprint $table) => $table->unsignedBigInteger('subject_id')->nullable()->change());
    Schema::table('audit_logs', fn (Blueprint $table) => $table->unsignedBigInteger('model_id')->change());
    expect(PkSwapHelper::isIntegerColumn('activities', 'subject_id'))->toBeTrue();

    PkSwapHelper::letLogsPointAtText();

    expect(PkSwapHelper::isIntegerColumn('activities', 'subject_id'))->toBeFalse()
        ->and(PkSwapHelper::isIntegerColumn('audit_logs', 'model_id'))->toBeFalse();
});

test('owners are linked in the same kind of number everywhere', function (string $table) {
    expect(PkSwapHelper::isIntegerColumn($table, 'user_id'))->toBe(PkSwapHelper::isIntegerColumn('users', 'id'));
})->with(['accounts', 'transactions', 'activities', 'audit_logs']);
