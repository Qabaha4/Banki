import {
    CircleDollarSign,
    CreditCard,
    Landmark,
    PiggyBank,
    TrendingUp,
    Wallet,
} from '@lucide/vue';
import type { Component } from 'vue';

interface AccountTypeStyle {
    icon: Component;
    /** Its own colour, see app.css. */
    hue: string;
}

const ACCOUNT_TYPE_STYLES: Record<string, AccountTypeStyle> = {
    checking: { icon: Landmark, hue: 'hue-blue' },
    savings: { icon: PiggyBank, hue: 'hue-green' },
    cash: { icon: Wallet, hue: 'hue-amber' },
    investment: { icon: TrendingUp, hue: 'hue-violet' },
    credit: { icon: CreditCard, hue: 'hue-plum' },
    other: { icon: CircleDollarSign, hue: 'hue-teal' },
};

export function useAccountType() {
    const getAccountTypeStyle = (type: string): AccountTypeStyle =>
        ACCOUNT_TYPE_STYLES[type?.toLowerCase()] ?? ACCOUNT_TYPE_STYLES.other;

    return { getAccountTypeStyle };
}
