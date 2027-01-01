<?php

namespace App\Models;

use App\Models\Concerns\HasCustomId;
use App\Services\DeletedTransactions;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class Transaction extends Model
{
    use HasCustomId, HasFactory;

    /**
     * What a row shows about its accounts. Balances are not part of it, so
     * a list cannot give away one that is locked or hidden.
     */
    public const PARTIES = [
        'account:id,name,type,currency_id,is_active',
        'account.currency:'.Currency::SHOWN,
        'transferToAccount:id,name,type,currency_id,is_active',
        'transferToAccount.currency:'.Currency::SHOWN,
    ];

    public static function customIdPrefix(): string
    {
        return 'trn-';
    }

    public static function customIdModelType(): string
    {
        return 'transaction';
    }

    public static function customIdPeriod(): string
    {
        return now()->format('ymd');
    }

    protected $fillable = [
        'user_id',
        'account_id',
        'type',
        'amount',
        'description',
        'notes',
        'category',
        'reference_number',
        'transaction_date',
        'transfer_to_account_id',
        'exchange_rate',
        'converted_amount',
        'exchange_rate_source',
    ];

    protected $casts = [
        'amount' => 'decimal:4',
        'transaction_date' => 'datetime',
        'exchange_rate' => 'decimal:6',
        'converted_amount' => 'decimal:4',
    ];

    /**
     * Get the transaction date converted to application timezone
     * Returns ISO string format for frontend compatibility
     */
    public function getTransactionDateAttribute($value)
    {
        if (! $value) {
            return null;
        }

        return Carbon::parse($value, 'UTC') // Parse as UTC (stored format)
            ->setTimezone(config('app.timezone')) // Convert to app timezone
            ->toISOString(); // Return as ISO string for frontend
    }

    /**
     * Global scope to automatically filter by authenticated user (tenant scoping)
     */
    protected static function booted(): void
    {
        static::addGlobalScope('user', function (Builder $query) {
            if (Auth::check()) {
                $query->where('user_id', Auth::id());
            }
        });

        static::creating(function ($transaction) {
            if (Auth::check() && ! $transaction->user_id) {
                $transaction->user_id = Auth::id();
            }
        });

        // Update account balance after transaction changes
        static::created(function ($transaction) {
            $transaction->load('account');
            if ($transaction->account) {
                $transaction->account->updateBalance();
            }
            if ($transaction->transfer_to_account_id) {
                $transaction->load('transferToAccount');
                if ($transaction->transferToAccount) {
                    $transaction->transferToAccount->updateBalance();
                }
            }

            if (Auth::check()) {
                $currency = $transaction->account?->currency?->code;

                Activity::log('created', $transaction, Auth::user(), trim("Created {$transaction->type} of {$currency} {$transaction->amount}"), [
                    'currency' => $currency,
                    'account_id' => $transaction->account_id,
                    'account_name' => $transaction->account?->name,
                    'amount' => $transaction->amount,
                    'type' => $transaction->type,
                ]);
            }
        });

        static::updated(function ($transaction) {
            $transaction->load('account');
            if ($transaction->account) {
                $transaction->account->updateBalance();
            }
            if ($transaction->transfer_to_account_id) {
                $transaction->load('transferToAccount');
                if ($transaction->transferToAccount) {
                    $transaction->transferToAccount->updateBalance();
                }
            }
            // Update old account if account_id changed
            if ($transaction->isDirty('account_id')) {
                $oldAccountId = $transaction->getOriginal('account_id');
                if ($oldAccountId) {
                    $oldAccount = Account::find($oldAccountId);
                    if ($oldAccount) {
                        $oldAccount->updateBalance();
                    }
                }
            }
            // Update old destination account if transfer_to_account_id changed
            if ($transaction->isDirty('transfer_to_account_id')) {
                $oldTransferToAccountId = $transaction->getOriginal('transfer_to_account_id');
                if ($oldTransferToAccountId) {
                    $oldAccount = Account::find($oldTransferToAccountId);
                    if ($oldAccount) {
                        $oldAccount->updateBalance();
                    }
                }
            }

            if (Auth::check()) {
                $changes = [];
                foreach ($transaction->getDirty() as $field => $newValue) {
                    $changes[$field] = match ($field) {
                        'account_id' => [
                            'from' => optional(Account::find($transaction->getOriginal($field)))->name ?? $transaction->getOriginal($field),
                            'to' => optional(Account::find($newValue))->name ?? $newValue,
                        ],
                        'transfer_to_account_id' => [
                            'from' => optional(Account::find($transaction->getOriginal($field)))->name ?? $transaction->getOriginal($field),
                            'to' => optional(Account::find($newValue))->name ?? $newValue,
                        ],
                        default => [
                            'from' => $transaction->getOriginal($field),
                            'to' => $newValue,
                        ],
                    };
                }
                Activity::log('updated', $transaction, Auth::user(), "Updated transaction #{$transaction->id}", [
                    'changes' => $changes,
                    'before' => array_intersect_key($transaction->getRawOriginal(), $changes),
                    'account_id' => $transaction->account_id,
                    'account_name' => $transaction->account?->name,
                    'amount' => $transaction->amount,
                    'type' => $transaction->type,
                ]);
            }
        });

        static::deleted(function ($transaction) {
            $transaction->load('account');
            if ($transaction->account) {
                $transaction->account->updateBalance();
            }
            if ($transaction->transfer_to_account_id) {
                $transaction->load('transferToAccount');
                if ($transaction->transferToAccount) {
                    $transaction->transferToAccount->updateBalance();
                }
            }

            if (Auth::check()) {
                Activity::log('deleted', $transaction, Auth::user(), "Deleted transaction #{$transaction->id}", [
                    'account_id' => $transaction->account_id,
                    'account_name' => $transaction->account?->name,
                    'amount' => $transaction->amount,
                    'type' => $transaction->type,
                    // An AI app has no session to undo from, so the history keeps it all.
                    ...AiConnection::current() ? [DeletedTransactions::KEPT_ROW => $transaction->getRawOriginal()] : [],
                ]);
            }
        });
    }

    /**
     * Get the user that owns the transaction
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the account this transaction belongs to
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * Get the transfer destination account (for transfer transactions)
     */
    public function transferToAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'transfer_to_account_id');
    }

    /**
     * @param  Builder<Transaction>  $query
     * @return Builder<Transaction>
     */
    public function scopeWithParties(Builder $query): Builder
    {
        return $query->with(self::PARTIES);
    }

    /**
     * Everything that moved money in or out of an account.
     *
     * @param  Builder<Transaction>  $query
     * @return Builder<Transaction>
     */
    public function scopeInvolving(Builder $query, Account $account): Builder
    {
        return $query->where(fn (Builder $entry) => $entry
            ->where('account_id', $account->id)
            ->orWhere('transfer_to_account_id', $account->id));
    }

    /**
     * Leaves out entries that only involve the given accounts. A transfer with
     * one side elsewhere stays: it is part of that other account's history.
     *
     * @param  array<int, string>  $accountIds
     */
    public function scopeOutsideAccounts(Builder $query, array $accountIds): Builder
    {
        if ($accountIds === []) {
            return $query;
        }

        return $query->where(fn (Builder $visible) => $visible
            ->whereNotIn('account_id', $accountIds)
            ->orWhere(fn (Builder $transfer) => $transfer
                ->whereNotNull('transfer_to_account_id')
                ->whereNotIn('transfer_to_account_id', $accountIds)));
    }

    /**
     * Scope for income transactions
     */
    public function scopeIncome($query)
    {
        return $query->where('type', 'income');
    }

    /**
     * Scope for expense transactions
     */
    public function scopeExpense($query)
    {
        return $query->where('type', 'expense');
    }

    /**
     * Scope for transfer transactions
     */
    public function scopeTransfer($query)
    {
        return $query->where('type', 'transfer');
    }

    /**
     * Check if this is a cross-currency transfer
     */
    public function isCrossCurrencyTransfer(): bool
    {
        if ($this->type !== 'transfer' || ! $this->transfer_to_account_id) {
            return false;
        }

        $this->load(['account.currency', 'transferToAccount.currency']);

        return $this->account->currency_id !== $this->transferToAccount->currency_id;
    }

    /**
     * Get the effective amount for the destination account
     * Returns converted amount if cross-currency, otherwise the original amount
     */
    public function getEffectiveAmount(): float
    {
        if ($this->isCrossCurrencyTransfer() && $this->converted_amount) {
            return (float) $this->converted_amount;
        }

        return (float) $this->amount;
    }

    /**
     * Calculate exchange rate from amount and converted amount
     */
    public function calculateExchangeRate(): ?float
    {
        if (! $this->converted_amount || ! $this->amount) {
            return null;
        }

        return (float) $this->converted_amount / (float) $this->amount;
    }
}
