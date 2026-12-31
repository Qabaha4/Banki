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
        // Unknown for a passcode set before this, until it is next entered.
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('passcode_length')->nullable()->after('passcode_hash');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('passcode_length');
        });
    }
};
