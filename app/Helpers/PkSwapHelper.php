<?php

namespace App\Helpers;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class PkSwapHelper
{
    public static function isIntegerColumn(string $table, string $column): bool
    {
        if (! Schema::hasColumn($table, $column)) {
            return false;
        }

        return in_array(Schema::getColumnType($table, $column), ['integer', 'bigint']);
    }

    /**
     * The owner of a row, in the kind of number that users have at that
     * moment. MySQL only links columns of the same kind.
     */
    public static function foreignUser(Blueprint $table): void
    {
        $column = self::isIntegerColumn('users', 'id') ? $table->foreignId('user_id') : $table->foreignUuid('user_id');

        $column->constrained()->onDelete('cascade');
    }

    /**
     * Makes room for text in what the logs point at, which held only whole
     * numbers at first. Call it before giving those rows their new ones.
     */
    public static function letLogsPointAtText(): void
    {
        if (self::isIntegerColumn('activities', 'subject_id')) {
            Schema::table('activities', fn (Blueprint $table) => $table->string('subject_id')->nullable()->change());
        }

        if (self::isIntegerColumn('audit_logs', 'model_id')) {
            Schema::table('audit_logs', fn (Blueprint $table) => $table->string('model_id')->change());
        }
    }
}
