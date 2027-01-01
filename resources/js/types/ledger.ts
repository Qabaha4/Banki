/** What the pages receive about accounts and transactions. */

export interface Currency {
    id: number;
    code: string;
    symbol: string;
    name: string;
}

export interface Account {
    id: string;
    name: string;
    type: string;
    /** null when the server withheld it (locked or hidden). */
    balance: number | null;
    initial_balance: number | null;
    is_active: boolean;
    is_locked?: boolean;
    hide_balance?: boolean;
    currency_id: number;
    currency: Currency;
    description?: string | null;
    created_at: string;
    updated_at: string;
}

export interface Transaction {
    id: string;
    type: 'income' | 'expense' | 'transfer';
    amount: string;
    description: string | null;
    transaction_date: string;
    account: Account;
    transfer_to_account?: Account | null;
    is_incoming_transfer?: boolean;
    exchange_rate?: string | null;
    converted_amount?: string | null;
    exchange_rate_source?: string | null;
}

export interface Balances {
    totals: { currency: Currency; total: number; accounts: number }[];
    left_out: number;
}

export interface Month {
    /** Its first day, yyyy-mm-dd. */
    started: string;
    totals: { currency: Currency; income: number; expenses: number }[];
}

export interface Paginated<Item> {
    data: Item[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
}

export interface ActivityEntry {
    id: number;
    subject_type: string;
    subject_id: string | null;
    action: string;
    description: string;
    /** Currency code of the account it was about. */
    currency: string | null;
    metadata: {
        account_name?: string;
        /** The AI app that did it. */
        via?: string;
        changes?: Record<string, { from?: unknown; to?: unknown }>;
    } | null;
    created_at: string;
    /**
     * An edit that can be put back, one that already is, or a deleted
     * transaction that is still kept for a while.
     */
    restorable: 'ready' | 'done' | 'undo' | null;
    subject?: Record<string, unknown> | null;
}
