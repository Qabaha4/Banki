<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Giving users, accounts and transactions new numbers dropped these on
     * the databases that had data. New databases still have them.
     */
    private const INDEXES = [
        ['transactions', ['user_id', 'transaction_date']],
        ['transactions', ['account_id', 'transaction_date']],
        ['activities', ['user_id', 'subject_type', 'action']],
        ['audit_logs', ['user_id', 'created_at']],
        ['sessions', ['user_id']],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as [$name, $columns]) {
            if (! Schema::hasIndex($name, $columns)) {
                Schema::table($name, fn (Blueprint $table) => $table->index($columns));
            }
        }

        if (! Schema::hasIndex('accounts', ['user_id', 'name'], 'unique') && ! $this->hasAccountsOfOneName()) {
            Schema::table('accounts', fn (Blueprint $table) => $table->unique(['user_id', 'name']));
        }
    }

    public function down(): void
    {
        // They belong to the tables from the start.
    }

    /**
     * Possible only where the rule was missing for a while. Those accounts
     * stay as they are.
     */
    private function hasAccountsOfOneName(): bool
    {
        return DB::table('accounts')->groupBy('user_id', 'name')->havingRaw('count(*) > 1')->select('user_id')->exists();
    }
};
