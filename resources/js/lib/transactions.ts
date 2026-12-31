import type { Direction } from '@/lib/money';
import type { Currency, Transaction } from '@/types/ledger';
import { ArrowDownLeft, ArrowRightLeft, ArrowUpRight } from '@lucide/vue';

/** The icon and colour of money coming in, going out and moving. */
export const transactionLooks = {
    income: { icon: ArrowDownLeft, hue: 'hue-green' },
    expense: { icon: ArrowUpRight, hue: 'hue-rose' },
    transfer: { icon: ArrowRightLeft, hue: 'hue-blue' },
};

export interface TransactionFigure {
    amount: string;
    currency: Currency;
    direction: Direction;
}

/**
 * The figure to show for an entry. Seen from one account, a transfer arrives
 * (in that account's currency) or leaves. Seen from all of them, money only
 * moved, so it gets no sign.
 */
export function transactionFigure(
    transaction: Transaction,
    fromAccount = false,
): TransactionFigure {
    const { type, account, transfer_to_account: destination } = transaction;
    const arrived = type === 'transfer' && transaction.is_incoming_transfer;

    if (arrived) {
        return {
            amount: transaction.converted_amount || transaction.amount,
            currency: destination?.currency ?? account.currency,
            direction: 'in',
        };
    }

    return {
        amount: transaction.amount,
        currency: account.currency,
        direction:
            type === 'income'
                ? 'in'
                : type === 'expense' || fromAccount
                  ? 'out'
                  : null,
    };
}

export function transactionTone(transaction: Transaction): string {
    if (transaction.type === 'transfer') {
        return transaction.is_incoming_transfer
            ? 'text-[var(--income)]'
            : 'text-foreground';
    }

    return transaction.type === 'income'
        ? 'text-[var(--income)]'
        : 'text-[var(--expense)]';
}
