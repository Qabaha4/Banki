<?php

namespace App\Mcp;

/**
 * What an AI app can be allowed to do. The admin decides which of these a user
 * may hand out, and the user decides which of those each app gets.
 */
enum Permission: string
{
    case ViewAccounts = 'view_accounts';
    case ViewTransactions = 'view_transactions';
    case AddEntries = 'add_entries';
    case AddTransfers = 'add_transfers';
    case EditTransactions = 'edit_transactions';
    case DeleteTransactions = 'delete_transactions';

    /**
     * For the admin panel, which is in English.
     */
    public function label(): string
    {
        return match ($this) {
            self::ViewAccounts => 'See accounts and balances',
            self::ViewTransactions => 'See transaction history and summaries',
            self::AddEntries => 'Add income and expenses',
            self::AddTransfers => 'Add transfers',
            self::EditTransactions => 'Edit transactions',
            self::DeleteTransactions => 'Delete transactions',
        };
    }

    /**
     * Ticked for the user when an app asks to connect.
     */
    public function onlyReads(): bool
    {
        return in_array($this, [self::ViewAccounts, self::ViewTransactions], true);
    }

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $permission) => [$permission->value => $permission->label()])->all();
    }

    /**
     * The ones that exist among the given values, in their usual order.
     *
     * @param  array<int, mixed>|null  $values
     * @return array<int, self>
     */
    public static function among(?array $values): array
    {
        return array_values(array_filter(self::cases(), fn (self $permission) => in_array($permission->value, $values ?? [], true)));
    }
}
