<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Activity;
use App\Models\Currency;
use App\Models\Transaction;
use App\Services\PasscodeService;
use App\Services\ReaderCalendar;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class AccountReportController extends Controller
{
    public function show(Request $request, Account $account)
    {
        $passcodeService = app(PasscodeService::class);
        $calendar = app(ReaderCalendar::class);

        // Verify ownership
        if ($account->user_id !== Auth::id()) {
            abort(403);
        }

        // Load account with currency
        $account->load('currency:'.Currency::SHOWN);

        // Check if account is locked
        if ($account->is_locked && $passcodeService->hasPasscode() && ! $passcodeService->verified()) {
            return Inertia::render('Accounts/Report', [
                'account' => $passcodeService->redact($account),
                'transactions' => collect(),
                'statistics' => [],
                'startDate' => $calendar->now()->subMonths(1)->toDateString(),
                'endDate' => $calendar->now()->toDateString(),
                'generatedAt' => Carbon::now()->toIso8601String(),
                'locked' => true,
            ]);
        }

        // Get date range from request or use defaults
        $startDate = $calendar->day($request->input('start_date')) ?? $calendar->now()->subMonths(1)->startOfDay();
        $endDate = ($calendar->day($request->input('end_date')) ?? $calendar->now())->endOfDay();

        // Transaction dates are stored in UTC.
        $period = [$startDate->copy()->utc(), $endDate->copy()->utc()];

        // Get all transactions for this account within the date range
        $allTransactions = Transaction::query()
            ->involving($account)
            ->withParties()
            ->whereBetween('transaction_date', $period)
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get()
            // Add a flag to distinguish incoming transfers
            ->each(fn (Transaction $transaction) => $transaction->is_incoming_transfer = $transaction->transfer_to_account_id === $account->id);

        // Calculate statistics
        $totalIncome = $allTransactions->where('type', 'income')->sum('amount');
        $totalExpense = $allTransactions->where('type', 'expense')->sum('amount');

        $transfersOut = $allTransactions->where('type', 'transfer')
            ->where('is_incoming_transfer', false)
            ->sum('amount');

        $transfersIn = $allTransactions->where('type', 'transfer')
            ->where('is_incoming_transfer', true)
            ->sum(function ($transaction) {
                return $transaction->converted_amount ?? $transaction->amount;
            });

        $netChange = $totalIncome - $totalExpense - $transfersOut + $transfersIn;

        // A hidden balance takes the opening and closing figures with it.
        $hidden = $passcodeService->hideAccountBalance($account);

        // The current balance includes everything since the period ended, so
        // that is taken back off to find where the period closed.
        $netAfterPeriod = $account->netMovement(fn (Builder $entries) => $entries->where('transaction_date', '>', $period[1]));

        // Calculate opening balance (balance at start of period)
        $currentBalance = $hidden ? null : $account->balance - $netAfterPeriod;
        $openingBalance = $hidden ? null : $currentBalance - $netChange;

        if ($hidden) {
            $passcodeService->redact($account);
        }

        $statistics = [
            'opening_balance' => $openingBalance,
            'closing_balance' => $currentBalance,
            'total_income' => $totalIncome,
            'total_expense' => $totalExpense,
            'transfers_in' => $transfersIn,
            'transfers_out' => $transfersOut,
            'net_change' => $netChange,
            'transaction_count' => $allTransactions->count(),
        ];

        if ($request->has('export')) {
            Activity::log('exported', $account, Auth::user(), "Exported report for account '{$account->name}'");
        }

        if ($request->has('print')) {
            Activity::log('printed', $account, Auth::user(), "Printed report for account '{$account->name}'");
        }

        return Inertia::render('Accounts/Report', [
            'account' => $account,
            'transactions' => $allTransactions,
            'statistics' => $statistics,
            'startDate' => $startDate->toDateString(),
            'endDate' => $endDate->toDateString(),
            'generatedAt' => Carbon::now()->toIso8601String(),
        ]);
    }
}
