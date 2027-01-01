<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransactionRequest;
use App\Models\Account;
use App\Models\Currency;
use App\Models\Transaction;
use App\Services\CurrencyTotals;
use App\Services\DeletedTransactions;
use App\Services\PasscodeService;
use App\Services\TransactionSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class TransactionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $baseQuery = app(TransactionSearch::class)->query($request->only(['account_id', 'type', 'search', 'date_from', 'date_to']));

        // Apply sorting
        $sortBy = $request->get('sort_by', 'transaction_date_desc');
        switch ($sortBy) {
            case 'transaction_date_asc':
                $baseQuery->orderBy('transaction_date', 'asc');
                break;
            case 'amount_desc':
                $baseQuery->orderBy('amount', 'desc');
                break;
            case 'amount_asc':
                $baseQuery->orderBy('amount', 'asc');
                break;
            case 'type_asc':
                $baseQuery->orderBy('type', 'asc');
                break;
            case 'description_asc':
                $baseQuery->orderBy('description', 'asc');
                break;
            case 'transaction_date_desc':
            default:
                $baseQuery->orderBy('transaction_date', 'desc');
                break;
        }

        // Same moment, same order: otherwise rows could repeat across pages.
        $baseQuery->orderBy('id', 'desc');

        $accounts = Account::choices();
        $userAccountIds = $accounts->pluck('id')->all();

        $stats = app(CurrencyTotals::class)->movements($baseQuery, $accounts);

        // Get paginated results
        $transactions = $baseQuery->paginate(20);

        // Add is_incoming_transfer flag to each transaction
        $transactions->getCollection()->transform(function ($transaction) use ($userAccountIds) {
            $transaction->is_incoming_transfer = in_array($transaction->transfer_to_account_id, $userAccountIds)
                && ! in_array($transaction->account_id, $userAccountIds);

            return $transaction;
        });

        return Inertia::render('Transactions/Index', [
            'transactions' => $transactions,
            'accounts' => $accounts,
            'filters' => $request->only(['account_id', 'type', 'search', 'sort_by', 'date_from', 'date_to']),
            'stats' => $stats,
        ]);
    }

    /**
     * Accounts to choose from when adding a transaction from any page, the
     * last used first. No figures: the form does not show them. Locked accounts
     * go last, since an entry added to one disappears from view.
     */
    public function accounts(PasscodeService $passcodes): JsonResponse
    {
        $accounts = Account::with('currency:'.Currency::SHOWN)
            ->active()
            ->withMax('transactions', 'created_at')
            ->orderByDesc('transactions_max_created_at')
            ->orderBy('name')
            ->get()
            ->sortBy(fn (Account $account) => $passcodes->isLocked($account))
            ->values();

        return response()->json($accounts->map(fn (Account $account) => [
            'id' => $account->id,
            'name' => $account->name,
            'currency' => $account->currency,
        ]));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $accounts = Account::where('user_id', Auth::id())->with('currency')->get();

        return Inertia::render('Transactions/Create', [
            'accounts' => $accounts,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(TransactionRequest $request, PasscodeService $passcodes)
    {
        // One database transaction: the row, both balances and the log, or nothing.
        $transaction = DB::transaction(fn () => Transaction::create($request->transactionData()));

        // Return Inertia response for Inertia.js requests (from modal)
        if ($request->header('X-Inertia')) {
            return back()->with('success', __('Transaction added.'));
        }

        // Return JSON response for other AJAX requests
        if ($request->expectsJson()) {
            $transaction->load(['account.currency', 'transferToAccount.currency']);
            $passcodes->concealTransactionAccounts([$transaction]);

            return response()->json([
                'message' => 'Transaction added.',
                'transaction' => $transaction,
            ]);
        }

        // Fallback redirect for non-AJAX requests
        return redirect()->route('transactions.index')
            ->with('success', __('Transaction added.'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Transaction $transaction)
    {
        // Verify ownership through account relationship
        if ($transaction->account->user_id !== Auth::id()) {
            abort(403);
        }

        $passcodes = app(PasscodeService::class);
        abort_if($passcodes->touchesLockedAccount($transaction->account_id, $transaction->transfer_to_account_id), 403);

        $transaction->load(['account.currency', 'transferToAccount.currency']);

        return Inertia::render('Transactions/Show', [
            'transaction' => $transaction,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Transaction $transaction)
    {
        // Verify ownership through account relationship
        if ($transaction->account->user_id !== Auth::id()) {
            abort(403);
        }

        $accounts = Account::where('user_id', Auth::id())->with('currency')->get();
        $transaction->load(['account.currency', 'transferToAccount.currency']);

        return Inertia::render('Transactions/Edit', [
            'transaction' => $transaction,
            'accounts' => $accounts,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(TransactionRequest $request, Transaction $transaction, PasscodeService $passcodes)
    {
        // Verify ownership through account relationship
        if ($transaction->account->user_id !== Auth::id()) {
            abort(403);
        }

        $data = $request->transactionData();

        if ($passcodes->touchesLockedAccount($transaction->account_id, $transaction->transfer_to_account_id, $data['account_id'], $data['transfer_to_account_id'])) {
            return $this->refuseLocked();
        }

        if (Account::anyInactive($transaction->account_id, $transaction->transfer_to_account_id)) {
            return $this->refuseInactive();
        }

        DB::transaction(fn () => $transaction->update($data));

        // Return Inertia response for Inertia.js requests (from modal)
        if ($request->header('X-Inertia')) {
            return back()->with('success', __('Transaction saved.'));
        }

        // Return JSON response for other AJAX requests
        if ($request->expectsJson()) {
            $transaction->load(['account.currency', 'transferToAccount.currency']);
            $passcodes->concealTransactionAccounts([$transaction]);

            return response()->json([
                'message' => 'Transaction saved.',
                'transaction' => $transaction,
            ]);
        }

        // Fallback redirect for non-AJAX requests
        return redirect()->route('transactions.index')
            ->with('success', __('Transaction saved.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Transaction $transaction, PasscodeService $passcodes, DeletedTransactions $deleted)
    {
        // Verify ownership through account relationship
        if ($transaction->account->user_id !== Auth::id()) {
            abort(403);
        }

        if ($passcodes->touchesLockedAccount($transaction->account_id, $transaction->transfer_to_account_id)) {
            return $this->refuseLocked();
        }

        if (Account::anyInactive($transaction->account_id, $transaction->transfer_to_account_id)) {
            return $this->refuseInactive();
        }

        DB::transaction(fn () => $transaction->delete());
        $deleted->remember($transaction);

        // Return Inertia response for Inertia.js requests
        if (request()->header('X-Inertia')) {
            return back()
                ->with('success', __('Transaction deleted.'))
                ->with('undo', $transaction->id);
        }

        // Return JSON response for other AJAX requests
        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Transaction deleted.',
            ]);
        }

        return redirect()->route('transactions.index')
            ->with('success', __('Transaction deleted.'));
    }

    /**
     * Puts back a transaction that was deleted a moment ago.
     */
    public function restore(Request $request, string $transaction, PasscodeService $passcodes, DeletedTransactions $deleted): RedirectResponse
    {
        $entry = $deleted->find($transaction);

        if (! $entry) {
            return back()->with('error', __('This can no longer be undone.'));
        }

        if ($passcodes->touchesLockedAccount($entry->account_id, $entry->transfer_to_account_id)) {
            return $this->refuseLocked();
        }

        if (Account::anyInactive($entry->account_id, $entry->transfer_to_account_id)) {
            return $this->refuseInactive();
        }

        $deleted->restore($entry, $request->user());

        return back()->with('success', __('Transaction restored.'));
    }

    private function refuseInactive(): RedirectResponse
    {
        $message = __('This account is inactive. Make it active first.');

        return back()->withErrors(['account_id' => $message])->with('error', $message);
    }

    private function refuseLocked(): RedirectResponse
    {
        $message = __('Enter your passcode to unlock this account first.');

        return back()->withErrors(['passcode' => $message])->with('error', $message);
    }
}
