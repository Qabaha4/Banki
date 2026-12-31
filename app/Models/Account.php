<?php

namespace App\Models;

use App\Models\Concerns\HasCustomId;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

class Account extends Model
{
    use HasCustomId, HasFactory;

    public static function customIdPrefix(): string
    {
        return 'acc-';
    }

    public static function customIdModelType(): string
    {
        return 'account';
    }

    public static function customIdPeriod(): string
    {
        return now()->format('ym');
    }

    protected $fillable = [
        'user_id',
        'currency_id',
        'name',
        'description',
        'type',
        'balance',
        'initial_balance',
        'is_active',
        'is_locked',
        'hide_balance',
    ];

    protected $casts = [
        'balance' => 'decimal:4',
        'initial_balance' => 'decimal:4',
        'is_active' => 'boolean',
        'is_locked' => 'boolean',
        'hide_balance' => 'boolean',
    ];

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

        static::creating(function ($account) {
            if (Auth::check() && ! $account->user_id) {
                $account->user_id = Auth::id();
            }
        });

        static::created(function ($account) {
            if (Auth::check()) {
                Activity::log('created', $account, Auth::user(), "Created account '{$account->name}'");
            }
        });

        static::updated(function ($account) {
            if (Auth::check()) {
                $dirty = collect($account->getDirty())->except(['balance', 'updated_at']);
                if ($dirty->isEmpty()) {
                    return;
                }
                $changes = $dirty->mapWithKeys(fn ($new, $field) => [
                    $field => match ($field) {
                        'currency_id' => [
                            'from' => optional(Currency::find($account->getOriginal($field)))->code ?? $account->getOriginal($field),
                            'to' => optional(Currency::find($new))->code ?? $new,
                        ],
                        default => [
                            'from' => $account->getOriginal($field),
                            'to' => $new,
                        ],
                    },
                ])->all();
                Activity::log('updated', $account, Auth::user(), "Updated account '{$account->name}'", [
                    'changes' => $changes,
                    'before' => array_intersect_key($account->getRawOriginal(), $changes),
                ]);
            }
        });

        static::deleted(function ($account) {
            if (Auth::check()) {
                Activity::log('deleted', $account, Auth::user(), "Deleted account '{$account->name}'");
            }
        });
    }

    /**
     * The signed-in user's accounts to pick from in a form or filter. No figures.
     *
     * @return Collection<int, Account>
     */
    public static function choices(): Collection
    {
        return static::query()
            ->with('currency:'.Currency::SHOWN)
            ->where('user_id', Auth::id())
            ->orderBy('name')
            ->get(['id', 'name', 'currency_id', 'is_active']);
    }

    /**
     * An inactive account keeps its history as it is: nothing can be added,
     * changed or removed until it is active again.
     */
    public static function anyInactive(?string ...$accountIds): bool
    {
        return static::query()
            ->whereKey(array_filter($accountIds))
            ->where('is_active', false)
            ->exists();
    }

    /**
     * Get the user that owns the account
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the currency for this account
     */
    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    /**
     * Get all transactions for this account
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Get transactions where this account is the transfer destination
     */
    public function transferTransactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'transfer_to_account_id');
    }

    /**
     * Scope to get only active accounts
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Calculate and update account balance based on transactions
     */
    public function updateBalance(): void
    {
        $this->update(['balance' => $this->initial_balance + $this->netMovement()]);
    }

    /**
     * What came in less what went out, added up by the database.
     *
     * @param  (Closure(Builder<Transaction>): mixed)|null  $only  narrows down which entries count
     */
    public function netMovement(?Closure $only = null): float
    {
        $own = $this->transactions()->getQuery()
            ->when($only, $only)
            ->selectRaw("SUM(CASE WHEN type = 'income' THEN amount ELSE -amount END) as total")
            ->value('total');

        // Across currencies, what arrived is the converted amount.
        $received = $this->transferTransactions()->getQuery()
            ->where('type', 'transfer')
            ->when($only, $only)
            ->selectRaw('SUM(COALESCE(converted_amount, amount)) as total')
            ->value('total');

        return round((float) $own + (float) $received, 4);
    }
}
