<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Transfers into an account, newest first.
        Schema::table('transactions', function (Blueprint $table) {
            $table->index(['transfer_to_account_id', 'transaction_date']);
        });

        // A person's history, newest first.
        Schema::table('activities', function (Blueprint $table) {
            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // MySQL will not drop an index that a foreign key relies on, so the
        // key gets a plain one back first.
        Schema::table('transactions', function (Blueprint $table) {
            $table->index('transfer_to_account_id');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex(['transfer_to_account_id', 'transaction_date']);
        });

        Schema::table('activities', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'created_at']);
        });
    }
};
