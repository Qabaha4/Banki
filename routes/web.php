<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AccountReportController;
use App\Http\Controllers\ActivityHistoryController;
use App\Http\Controllers\Admin\BackupDownloadController;
use App\Http\Controllers\PasscodeController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\TransactionController;
use App\Http\Middleware\AdminOnly;
use App\Models\Account;
use App\Models\Currency;
use App\Models\Transaction;
use App\Services\CurrencyTotals;
use App\Services\PasscodeService;
use App\Services\ReaderCalendar;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

// Served by the app so an installed copy carries the name set in .env.
Route::get('/site.webmanifest', function () {
    $icon = fn (int $size): array => [
        'src' => "/web-app-manifest-{$size}x{$size}.png?v=2",
        'sizes' => "{$size}x{$size}",
        'type' => 'image/png',
        'purpose' => 'maskable any',
    ];

    return response()->json([
        'name' => config('app.name'),
        'short_name' => config('app.name'),
        'start_url' => '/dashboard',
        'scope' => '/',
        'icons' => [$icon(192), $icon(512)],
        'theme_color' => '#00684f',
        'background_color' => '#ffffff',
        'display' => 'standalone',
    ], headers: ['Content-Type' => 'application/manifest+json']);
})->name('manifest');

Route::post('/locale', function () {
    $locale = request('locale');
    $supportedLocales = ['en', 'ar'];

    if (in_array($locale, $supportedLocales)) {
        session(['locale' => $locale]);
        app()->setLocale($locale);
    }

    return back();
})->name('locale.switch');

Route::get('dashboard', function () {
    $user = Auth::user();
    $passcodeService = app(PasscodeService::class);

    $allAccounts = Account::with('currency:'.Currency::SHOWN)
        ->where('user_id', $user->id)
        ->withMax('transactions', 'transaction_date')
        ->get();

    // Worked out first: the masking below removes the figures.
    $balances = $passcodeService->hideDashboardTotal()
        ? null
        : app(CurrencyTotals::class)->balances($allAccounts);

    $lockedAccountIds = $passcodeService->lockedAccountIds();

    // What came in and went out since the month began, on the reader's calendar.
    $month = null;

    if ($balances !== null) {
        $started = app(ReaderCalendar::class)->now()->startOfMonth();
        $month = [
            'started' => $started->toDateString(),
            ...app(CurrencyTotals::class)->movements(
                Transaction::query()
                    ->outsideAccounts($lockedAccountIds)
                    ->where('transaction_date', '>=', $started->copy()->utc())
                    ->where('transaction_date', '<', $started->copy()->addMonth()->utc()),
                $allAccounts,
            ),
        ];
    }

    // The active accounts used last
    $recentAccounts = $allAccounts->where('is_active', true)
        ->sortByDesc('transactions_max_transaction_date')
        ->values()
        ->take(4);

    // Apply passcode masking
    $recentAccounts = $passcodeService->concealLocked($passcodeService->maskAccounts($recentAccounts));

    // Get user's account IDs for filtering
    $userAccountIds = $allAccounts->pluck('id');

    // Get all transactions where either the from_account or to_account belongs to the user
    $recentTransactions = Transaction::query()
        ->withParties()
        ->where(function ($query) use ($user, $userAccountIds) {
            $query->where('user_id', $user->id) // Outgoing transactions
                ->orWhereIn('transfer_to_account_id', $userAccountIds); // Incoming transfers
        })
        ->outsideAccounts($lockedAccountIds)
        ->orderBy('transaction_date', 'desc')
        ->limit(6)
        ->get();

    // Add a flag to distinguish incoming transfers for UI purposes
    $recentTransactions = $recentTransactions->map(function ($transaction) use ($userAccountIds) {
        $transaction->is_incoming_transfer = $transaction->transfer_to_account_id &&
            in_array($transaction->transfer_to_account_id, $userAccountIds->toArray()) &&
            ! in_array($transaction->account_id, $userAccountIds->toArray());

        return $transaction;
    });

    return Inertia::render('Dashboard', [
        'accounts' => $recentAccounts,
        'accountsCount' => $allAccounts->count(),
        'balances' => $balances,
        'month' => $month,
        'recentTransactions' => $recentTransactions,
    ]);
})->middleware(['auth', 'verified'])->name('dashboard');

// Searching sends a request every few letters, so it has a limit of its own.
Route::get('/search', [SearchController::class, 'search'])
    ->middleware(['auth', 'verified', 'throttle:search'])
    ->name('search');

// Authenticated routes. The limits are in AppServiceProvider.
Route::middleware(['auth', 'verified', 'throttle:app'])->group(function () {
    Route::get('report', function () {
        $user = Auth::user();
        $accounts = Account::with('currency:'.Currency::SHOWN)
            ->where('user_id', $user->id)
            ->orderBy('name')
            ->get();

        // Worked out first: the masking below removes the figures.
        $balances = app(CurrencyTotals::class)->balances($accounts);

        $passcodes = app(PasscodeService::class);
        $passcodes->concealLocked($accounts);
        $accounts->filter(fn ($account) => $passcodes->hideAccountBalance($account))
            ->each(fn ($account) => $passcodes->redact($account));

        return Inertia::render('Report/Index', [
            'accounts' => $accounts,
            'balances' => $balances,
        ]);
    })->name('report.index');

    Route::resource('accounts', AccountController::class)->except(['create', 'edit'])
        ->middlewareFor(['update', 'destroy'], 'throttle:passcode');
    Route::post('accounts/{account}/toggle-hide-balance', [AccountController::class, 'toggleHideBalance'])
        ->middleware('throttle:passcode')
        ->name('accounts.toggle-hide-balance');
    Route::put('accounts/{account}/active', [AccountController::class, 'setActive'])
        ->middleware('throttle:passcode')
        ->name('accounts.active');
    Route::get('accounts/{account}/report', [AccountReportController::class, 'show'])->name('accounts.report');
    Route::get('transactions/accounts', [TransactionController::class, 'accounts'])->name('transactions.accounts');
    Route::post('transactions/{transaction}/restore', [TransactionController::class, 'restore'])->name('transactions.restore');
    Route::resource('transactions', TransactionController::class)->except(['create', 'edit', 'show']);

    // Activity history
    Route::get('/activity', [ActivityHistoryController::class, 'index'])->name('activity.index');
    Route::post('/activity/{activity}/restore', [ActivityHistoryController::class, 'restore'])
        ->middleware(['throttle:restore', 'throttle:passcode'])
        ->name('activity.restore');

    // Passcode verification
    Route::post('/passcode/verify', [PasscodeController::class, 'verify'])
        ->middleware('throttle:passcode')
        ->name('passcode.verify');
});

// Admin backup download route (within Filament's middleware context)
Route::middleware(['web', 'auth', AdminOnly::class])->prefix('admin')->group(function () {
    Route::get('/backups/{backup}/download', BackupDownloadController::class)
        ->name('admin.backups.download');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
