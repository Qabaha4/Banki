<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Activity;
use App\Models\Transaction;
use App\Services\ActivitySearch;
use App\Services\DeletedTransactions;
use App\Services\EditRestorer;
use App\Services\PasscodeService;
use App\Services\ReaderCalendar;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Number;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ActivityHistoryController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->filters($request, ['source', 'subject_type', 'action', 'date_from', 'date_to', 'search']);
        $query = Activity::where('user_id', Auth::id())->latest();

        // What an AI app did carries the name of that app.
        if (($filters['source'] ?? null) === 'ai') {
            $query->whereNotNull('metadata->via');
        }

        if (filled($filters['subject_type'] ?? null)) {
            $query->where('subject_type', $filters['subject_type']);
        }

        if (filled($filters['action'] ?? null)) {
            $query->where('action', $filters['action']);
        }

        app(ReaderCalendar::class)->between($query, 'created_at', $filters['date_from'] ?? null, $filters['date_to'] ?? null, storedIn: config('app.timezone'));

        if (filled($filters['search'] ?? null)) {
            app(ActivitySearch::class)->apply($query, $filters['search']);
        }

        $passcodes = app(PasscodeService::class);
        $this->hideLockedHistory($query, $passcodes->lockedAccountIds());

        $activities = $query->paginate(20);
        $this->loadSubjects($activities->getCollection());

        $this->writeDescriptions($activities->getCollection());
        app(EditRestorer::class)->mark($activities->getCollection());

        $deleted = app(DeletedTransactions::class);
        $activities->getCollection()
            ->filter(fn (Activity $activity) => $activity->action === 'deleted' && $activity->subject_type === Transaction::class && $deleted->find($activity->subject_id, $activity))
            ->each->setAttribute('restorable', 'undo');

        // The numbers behind the names are only for restoring.
        $activities->getCollection()->each(fn (Activity $activity) => $activity->metadata = $activity->metadata
            ? Arr::except($activity->metadata, ['before', DeletedTransactions::KEPT_ROW])
            : null);

        return Inertia::render('Activity/Index', [
            'activities' => $activities,
            'filters' => $filters,
        ]);
    }

    /**
     * Puts something back to how it was before an edit. It is an edit of its
     * own, so it asks for what an edit asks for, and can be restored too.
     */
    public function restore(Request $request, Activity $activity, EditRestorer $edits, PasscodeService $passcodes): RedirectResponse
    {
        abort_if($activity->user_id !== Auth::id(), 403);

        $before = $edits->before($activity);
        $record = $before === null ? null : $activity->subject;

        if (! $record) {
            return back()->with('error', __('This can no longer be restored.'));
        }

        if ($record instanceof Transaction) {
            if ($passcodes->touchesLockedAccount($record->account_id, $record->transfer_to_account_id, $before['account_id'] ?? null, $before['transfer_to_account_id'] ?? null)) {
                return back()->with('error', __('Enter your passcode to unlock this account first.'));
            }

            if (Account::anyInactive($record->account_id, $record->transfer_to_account_id)) {
                return back()->with('error', __('This account is inactive. Make it active first.'));
            }
        } elseif ($passcodes->hasPasscode() && ! $passcodes->verify($request->input('passcode'))) {
            return back()->withErrors(['passcode' => 'Invalid passcode.']);
        }

        if (! $edits->differs($record, $before)) {
            return back()->with('error', __('It is already back to how it was.'));
        }

        try {
            $edits->restore($record, $before);
        } catch (ValidationException $refused) {
            return back()->with('error', $refused->validator->errors()->first());
        }

        return back()->with('success', __('Restored to how it was.'));
    }

    /**
     * What each entry is about, all at once. Some entries are about something
     * that is not a record, such as a report.
     *
     * @param  EloquentCollection<int, Activity>  $activities
     */
    private function loadSubjects(EloquentCollection $activities): void
    {
        [$records, $others] = $activities->partition(fn (Activity $activity) => in_array($activity->subject_type, [Account::class, Transaction::class], true));

        $others->each->setRelation('subject', null);
        $records->load(['subject' => fn (MorphTo $subject) => $subject
            ->morphWith([Transaction::class => Transaction::PARTIES])
            ->constrain([Account::class => fn (Builder $account) => $account->select('id', 'name')])]);
    }

    /**
     * Descriptions spell out amounts, so history about a locked account is
     * held back along with the account.
     *
     * @param  Builder<Activity>  $query
     * @param  array<int, string>  $lockedIds
     */
    private function hideLockedHistory(Builder $query, array $lockedIds): void
    {
        if ($lockedIds === []) {
            return;
        }

        $visible = Transaction::query()->outsideAccounts($lockedIds)->select('id');
        $hidden = Transaction::query()->whereNotIn('id', $visible)->select('id');

        $query
            ->whereNot(fn (Builder $about) => $about
                ->where('subject_type', Account::class)
                ->whereIn('subject_id', $lockedIds))
            ->where(fn (Builder $entry) => $entry
                ->where('subject_type', '!=', Transaction::class)
                ->orWhere(fn (Builder $transaction) => $transaction
                    ->whereNotIn('subject_id', $hidden)
                    // Deleted entries no longer exist; go by the account they were on.
                    ->where(fn (Builder $account) => $account
                        ->whereNull('metadata->account_id')
                        ->orWhereNotIn('metadata->account_id', $lockedIds)
                        ->orWhereIn('subject_id', $visible))));
    }

    /**
     * Descriptions are stored in English. They are written again from the
     * recorded figures, in the reader's language and with the right currency
     * and decimals, which older entries got wrong.
     *
     * @param  Collection<int, Activity>  $activities
     */
    private function writeDescriptions(Collection $activities): void
    {
        $currencies = Account::with('currency:id,code')->get(['id', 'currency_id'])->mapWithKeys(fn (Account $account) => [$account->id => $account->currency?->code]);

        foreach ($activities as $activity) {
            $details = $activity->metadata ?? [];
            $activity->setAttribute('currency', $details['currency'] ?? $currencies->get($details['account_id'] ?? $activity->subject_id));

            if ($activity->subject_type === Transaction::class && $activity->currency && isset($details['type'], $details['amount'])) {
                $activity->description = __(ucfirst($activity->action).' :type of :amount', [
                    'type' => __($details['type']),
                    // Isolated, or Arabic text would move the currency sign.
                    'amount' => "\u{2066}".Number::currency((float) $details['amount'], in: $activity->currency, locale: 'en')."\u{2069}",
                ]);
            } elseif (preg_match("/^([\w ]+ account) '(.*)'$/su", $activity->description, $parts)) {
                $activity->description = __("{$parts[1]} ':name'", ['name' => $parts[2]]);
            } else {
                $activity->description = __($activity->description);
            }
        }
    }
}
