<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database. Safe to run more than once.
     */
    public function run(): void
    {
        $this->call(CurrencySeeder::class);

        // The people below have a password anyone can guess.
        if (app()->isProduction()) {
            return;
        }

        $this->call(AdminUserSeeder::class);

        // Nothing in it yet, to see the app as a new person does.
        User::withTrashed()->firstOrCreate(['email' => 'test@example.com'], [
            'name' => 'Test User',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        $this->call(DemoSeeder::class);
    }
}
