<?php

namespace App\Http\Controllers;

use App\Http\Requests\AccountRequest;
use App\Models\Account;
use App\Models\Currency;
use App\Models\Transaction;
use App\Services\PasscodeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class AccountController extends Controller
{
    protected PasscodeService $passcodeService;

    public function __construct(PasscodeService $passcodeService)
    {
        $this->passcodeService = $passcodeService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $filters = $this->filters($request, ['search', 'type', 'currency_id', 'status', 'balance_min', 'balance_max', 'sort_by']);
        $request->query->replace($filters);

        $query = Account::with('currency:'.Currency::SHOWN)
            ->where('user_id', Auth::id())
            ->withMax('transactions', 'transaction_date');

        // Filter by search term
        if ($request->filled('search')) {
            $search = $request->search;
            $isMysql = DB::connection()->getDriverName() === 'mysql';
            $ftQuery = null;

            if ($isMysql) {
                $words = preg_split('/[\s,]+/', trim($search), -1, PREG_SPLIT_NO_EMPTY);
                $terms = [];
                foreach ($words as $word) {
                    $word = preg_replace('/[+\-><()~*@"\'\\\\:;!?]/', '', $word);
                    if (strlen($word) > 0) {
                        $terms[] = '+'.$word.'*';
                    }
                }
                $ftQuery = $terms ? implode(' ', $terms) : '+'.$search.'*';
            }

            $query->where(function ($q) use ($search, $isMysql, $ftQuery) {
                if ($isMysql && $ftQuery) {
                    $q->whereRaw('MATCH(name, description) AGAINST(? IN BOOLEAN MODE)', [$ftQuery])
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                } else {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                }
                $q->orWhere('type', 'like', "%{$search}%")
                    ->orWhereHas('currency', function ($cq) use ($search) {
                        $cq->where('code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    });
            });
        }

        // Filter by type
        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        // Filter by currency
        if ($request->filled('currency_id') && $request->currency_id !== 'all') {
            $query->where('currency_id', $request->currency_id);
        }

        // Filter by status
        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        // Filter by balance range. Locked accounts are left out of it, or the
        // range could be narrowed until it gave their balance away.
        if ($request->filled('balance_min') || $request->filled('balance_max')) {
            $query->whereNotIn('id', $this->passcodeService->lockedAccountIds());

            if ($this->passcodeService->hasPasscode() && ! $this->passcodeService->verified()) {
                $query->where('hide_balance', false);
            }
        }

        if ($request->filled('balance_min')) {
            $query->where('balance', '>=', $request->balance_min);
        }

        if ($request->filled('balance_max')) {
            $query->where('balance', '<=', $request->balance_max);
        }

        // Apply sorting
        $sortBy = $request->get('sort_by', 'transacted_desc');
        switch ($sortBy) {
            case 'name_desc':
                $query->orderBy('name', 'desc');
                break;
            case 'balance_asc':
                $query->orderBy('balance', 'asc');
                break;
            case 'balance_desc':
                $query->orderBy('balance', 'desc');
                break;
            case 'created_asc':
                $query->orderBy('created_at', 'asc');
                break;
            case 'created_desc':
                $query->orderBy('created_at', 'desc');
                break;
            case 'type_asc':
                $query->orderBy('type', 'asc');
                break;
            case 'name_asc':
                $query->orderBy('name', 'asc');
                break;
            case 'transacted_asc':
                $query->orderByRaw('COALESCE(transactions_max_transaction_date, \'1970-01-01\') ASC');
                break;
            case 'transacted_desc':
            default:
                $query->orderByRaw('COALESCE(transactions_max_transaction_date, \'1970-01-01\') DESC');
                break;
        }

        $accounts = $this->passcodeService->concealWithheld(
            $this->passcodeService->concealLocked($query->get())
        );

        // Sorted by balance, a withheld one would show where it stands among
        // the others. Those go last, by name.
        if (in_array($sortBy, ['balance_asc', 'balance_desc'], true)) {
            [$withheld, $shown] = $accounts->partition(fn (Account $account) => $account->balance === null);
            $accounts = $shown->concat($withheld->sortBy('name'))->values();
        }

        return Inertia::render('Accounts/Index', [
            'accounts' => $accounts,
            'currencies' => fn () => Currency::choices(),
            'filters' => $filters,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $currencies = Currency::active()->get();

        return Inertia::render('Accounts/Create', [
            'currencies' => $currencies,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(AccountRequest $request)
    {
        $validated = $request->getValidatedDataForCreation();

        Account::create($validated);

        return back()->with('success', __('Account created successfully.'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Account $account)
    {
        // Verify ownership
        if ($account->user_id !== Auth::id()) {
            abort(403);
        }

        // Check if account is locked and passcode not verified
        if ($account->is_locked && $this->passcodeService->hasPasscode() && ! $this->passcodeService->verified()) {
            $account->load('currency:'.Currency::SHOWN);

            return Inertia::render('Accounts/Show', [
                'account' => $this->passcodeService->redact($account),
                'accounts' => [],
                'currencies' => [],
                'locked' => true,
            ]);
        }

        // Load account with currency
        $account->load('currency:'.Currency::SHOWN);

        $entries = Transaction::query()->involving($account);

        // A link to one entry opens on the page that holds it.
        $perPage = 10;
        $linked = is_string($request->highlight) ? (clone $entries)->find($request->highlight) : null;
        $newer = $linked ? (clone $entries)->where(fn (Builder $query) => $query
            ->where('transaction_date', '>', $linked->getRawOriginal('transaction_date'))
            ->orWhere(fn (Builder $sameMoment) => $sameMoment
                ->where('transaction_date', $linked->getRawOriginal('transaction_date'))
                ->where('id', '>', $linked->id)))->count() : 0;
        $page = max(1, (int) $request->get('page', intdiv($newer, $perPage) + 1));

        $transactions = $entries
            ->withParties()
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate($perPage, page: $page);

        // Add a flag to distinguish incoming transfers for UI purposes
        $transactions->each(fn (Transaction $transaction) => $transaction->is_incoming_transfer = $transaction->transfer_to_account_id === $account->id);

        $account->setRelation('transactions', $transactions->getCollection());
        $this->passcodeService->concealWithheld([$account]);

        return Inertia::render('Accounts/Show', [
            'account' => $account,
            // For the forms. Loading more entries leaves these out.
            'accounts' => fn () => Account::choices(),
            'currencies' => fn () => Currency::choices(),
            'transactionsMeta' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $transactions->total(),
                'last_page' => $transactions->lastPage(),
            ],
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Account $account)
    {
        $currencies = Currency::active()->get();

        return Inertia::render('Accounts/Edit', [
            'account' => $account->load('currency'),
            'currencies' => $currencies,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(AccountRequest $request, Account $account)
    {
        // Check if the account belongs to the authenticated user
        if ($account->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        // Verify passcode if user has one configured
        if ($this->passcodeService->hasPasscode() && ! $this->passcodeService->verify($request->input('passcode'))) {
            return back()->withErrors(['passcode' => 'Invalid passcode.']);
        }

        $validatedData = $request->getValidatedDataForUpdate();

        $account->update($validatedData);

        return redirect()->back()
            ->with('success', __('Account updated successfully.'));
    }

    /**
     * Make an account inactive, or active again.
     */
    public function setActive(Request $request, Account $account)
    {
        abort_if($account->user_id !== Auth::id(), 403);

        $request->validate([
            'is_active' => ['required', 'boolean'],
            'passcode' => ['nullable', 'string', 'max:6'],
        ]);

        if ($this->passcodeService->hasPasscode() && ! $this->passcodeService->verify($request->input('passcode'))) {
            return back()->withErrors(['passcode' => 'Invalid passcode.']);
        }

        $account->update(['is_active' => $request->boolean('is_active')]);

        return back()->with('success', $account->is_active
            ? __('The account is active again.')
            : __('The account is now inactive.'));
    }

    /**
     * Hiding a balance is free; showing it again takes the passcode.
     */
    public function toggleHideBalance(Request $request, Account $account)
    {
        if ($account->user_id !== Auth::id()) {
            abort(403);
        }

        if ($account->hide_balance && $this->passcodeService->hasPasscode() && ! $this->passcodeService->verify($request->input('passcode'))) {
            return back()->withErrors(['passcode' => 'Invalid passcode.']);
        }

        $account->update([
            'hide_balance' => ! $account->hide_balance,
        ]);

        return back();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Account $account)
    {
        // Verify ownership
        if ($account->user_id !== Auth::id()) {
            abort(403);
        }

        if ($this->passcodeService->hasPasscode() && ! $this->passcodeService->verify($request->input('passcode'))) {
            return back()->withErrors(['passcode' => 'Invalid passcode.']);
        }

        // Incoming transfers count too: without their destination the money
        // would leave one account and arrive nowhere.
        if ($account->transactions()->exists() || $account->transferTransactions()->exists()) {
            return redirect()->route('accounts.show', $account)
                ->with('error', __('Cannot delete account with existing transactions. Please delete all transactions first.'));
        }

        $account->delete();

        return redirect()->route('accounts.index')
            ->with('success', __('Account deleted successfully.'));
    }
}
