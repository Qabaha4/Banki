<script setup lang="ts">
/**
 * Where the money of a transaction went, from the top down: out of one end,
 * into the other. An account is one end; the other is another account, or what
 * the money was spent on or came from.
 */
import { useAccountType } from '@/composables/useAccountType';
import { useFormatting } from '@/composables/useFormatting';
import { transactionLooks } from '@/lib/transactions';
import { show as showAccount } from '@/routes/accounts';
import type { Account, Transaction } from '@/types/ledger';
import { Link } from '@inertiajs/vue3';
import { ChevronDown, ChevronRight } from '@lucide/vue';
import { computed, type Component } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    transaction: Transaction;
    /** The account whose page this is on, if any. It needs no link. */
    accountId?: string;
}>();

interface End {
    icon: Component;
    hue: string;
    name: string;
    href?: string;
    amount?: string;
    /** Nothing was written about it. */
    unnamed?: boolean;
    /** Not an account. */
    outside?: boolean;
}

const { t } = useI18n();
const { currentLocale, formatCurrency } = useFormatting();
const { getAccountTypeStyle } = useAccountType();

// Both figures matter when the two accounts use different currencies.
const converted = computed(() => {
    const { converted_amount, account, transfer_to_account } =
        props.transaction;

    return converted_amount &&
        transfer_to_account &&
        transfer_to_account.currency.id !== account.currency.id
        ? { sent: account.currency, received: transfer_to_account.currency }
        : null;
});

const accountEnd = (account: Account, amount?: string): End => ({
    ...getAccountTypeStyle(account.type),
    name: account.name,
    amount,
    href:
        account.id === props.accountId
            ? undefined
            : showAccount(account.id, {
                  query: { highlight: props.transaction.id },
              }).url,
});

const ends = computed<End[]>(() => {
    const { type, account, amount, converted_amount, description } =
        props.transaction;
    const destination = props.transaction.transfer_to_account;

    if (type === 'transfer') {
        const both = converted.value;

        return [
            accountEnd(
                account,
                (both && formatCurrency(amount, both.sent)) || undefined,
            ),
            ...(destination
                ? [
                      accountEnd(
                          destination,
                          (both &&
                              formatCurrency(
                                  converted_amount,
                                  both.received,
                              )) ||
                              undefined,
                      ),
                  ]
                : []),
        ];
    }

    const outside: End = {
        ...transactionLooks[type],
        name: description || t('transactions.no_description'),
        unnamed: !description,
        outside: true,
    };

    return type === 'income'
        ? [outside, accountEnd(account)]
        : [accountEnd(account), outside];
});

const rate = computed(() => {
    const { exchange_rate } = props.transaction;

    if (!converted.value || !exchange_rate) {
        return null;
    }

    const figure = Number(exchange_rate).toLocaleString(currentLocale.value, {
        maximumFractionDigits: 6,
    });

    return `1 ${converted.value.sent.code} = ${figure} ${converted.value.received.code}`;
});

const tone = computed(
    () =>
        ({
            income: 'text-[var(--income)]',
            expense: 'text-[var(--expense)]',
            transfer: 'text-[var(--transfer)]',
        })[props.transaction.type],
);
</script>

<template>
    <ol data-test="money-route">
        <li
            v-for="(end, index) in ends"
            :key="index"
            class="relative flex gap-3"
            :class="{ 'pb-7': index < ends.length - 1 }"
        >
            <!-- The way down to the next end. -->
            <span
                v-if="index < ends.length - 1"
                class="absolute start-0 top-10 bottom-1 flex w-9 flex-col items-center"
                :class="tone"
                aria-hidden="true"
            >
                <span class="route-line w-0.5 flex-1 rounded-full bg-current" />
                <ChevronDown class="route-tip -mt-2.5 size-4" />
            </span>

            <span
                class="flex size-9 shrink-0 items-center justify-center rounded-full bg-tint text-ink"
                :class="[end.hue, { 'route-end': index > 0 }]"
                aria-hidden="true"
            >
                <component
                    :is="end.icon"
                    class="size-4.5"
                    :class="{ 'rtl:-scale-x-100': end.outside }"
                />
            </span>

            <span class="min-w-0 flex-1">
                <span class="flex min-h-9 items-center gap-2">
                    <span class="sr-only">
                        {{ t(index ? 'transactions.to' : 'transactions.from') }}
                    </span>
                    <component
                        :is="end.href ? Link : 'span'"
                        :href="end.href"
                        dir="auto"
                        class="min-w-0 flex-1 text-left text-[0.9375rem] font-medium rtl:text-right"
                        :class="[
                            end.outside ? 'break-words' : 'truncate',
                            {
                                'text-muted-foreground': end.unnamed,
                                'underline-offset-4 after:absolute after:-inset-x-2 after:-top-1 after:h-11 after:rounded-xl hover:underline focus-visible:outline-none focus-visible:after:outline-2 focus-visible:after:outline-ring':
                                    end.href,
                            },
                        ]"
                    >
                        {{ end.name }}
                    </component>
                    <bdi
                        v-if="end.amount"
                        class="stat-value shrink-0 font-medium"
                    >
                        {{ end.amount }}
                    </bdi>
                    <ChevronRight
                        v-if="end.href"
                        class="size-4 shrink-0 text-muted-foreground"
                        aria-hidden="true"
                    />
                </span>
                <span
                    v-if="rate && index === 0"
                    class="mt-1 block text-[0.8125rem] text-muted-foreground"
                >
                    <bdi dir="ltr">{{ rate }}</bdi>
                </span>
            </span>
        </li>
    </ol>
</template>

<style scoped>
/* Once, as it opens: the money leaves one end and arrives at the other. */
.route-line {
    transform-origin: top;
    animation: route-line 0.4s 0.12s var(--ease-smooth) backwards;
}

.route-tip {
    animation: route-tip 0.4s 0.12s var(--ease-smooth) backwards;
}

.route-end {
    animation: route-end 0.35s 0.4s var(--ease-smooth);
}

@keyframes route-line {
    from {
        scale: 1 0;
    }
}

@keyframes route-tip {
    from {
        opacity: 0;
        translate: 0 -1rem;
    }
}

@keyframes route-end {
    40% {
        scale: 1.14;
    }
}
</style>
