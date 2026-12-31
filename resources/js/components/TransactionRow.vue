<script setup lang="ts">
import { useFormatting } from '@/composables/useFormatting';
import {
    transactionFigure,
    transactionLooks,
    transactionTone,
} from '@/lib/transactions';
import type { Transaction } from '@/types/ledger';
import { ArrowRight } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    transaction: Transaction;
    /** Set on an account's own page, so its name is not repeated on every row. */
    accountId?: string;
    /** For lists that are not split into days. */
    showDate?: boolean;
    highlighted?: boolean;
}>();

defineEmits<{ select: [transaction: Transaction] }>();

const { t } = useI18n();
const { formatCurrency, formatDate, formatTime } = useFormatting();

const figure = computed(() =>
    transactionFigure(props.transaction, props.accountId !== undefined),
);

const otherSide = computed(() =>
    props.transaction.account.id === props.accountId
        ? {
              label: t('transactions.to'),
              account: props.transaction.transfer_to_account,
          }
        : { label: t('transactions.from'), account: props.transaction.account },
);
</script>

<template>
    <button
        type="button"
        class="press-wide flex min-h-14 w-full cursor-pointer items-center gap-3 rounded-xl px-2.5 py-1.5 text-start hover:bg-muted focus-visible:-outline-offset-2"
        :class="{ 'row-highlight': highlighted }"
        :data-transaction-id="transaction.id"
        @click="$emit('select', transaction)"
    >
        <span
            class="flex size-9 shrink-0 items-center justify-center rounded-full bg-tint text-ink"
            :class="transactionLooks[transaction.type].hue"
        >
            <component
                :is="transactionLooks[transaction.type].icon"
                class="size-4.5 rtl:-scale-x-100"
                aria-hidden="true"
            />
            <span class="sr-only">
                {{ t(`transactions.${transaction.type}`) }}
            </span>
        </span>

        <span class="min-w-0 flex-1">
            <!-- A name in the other language is cut at its own end. -->
            <span
                dir="auto"
                class="block truncate text-left text-[0.9375rem] font-medium md:text-sm rtl:text-right"
            >
                {{
                    transaction.description ||
                    t(`transactions.${transaction.type}`)
                }}
            </span>
            <span
                v-if="transaction.type === 'transfer'"
                class="flex items-center gap-1 text-xs text-muted-foreground"
            >
                <template v-if="accountId">
                    {{ otherSide.label }}
                    <span dir="auto" class="truncate">{{
                        otherSide.account?.name
                    }}</span>
                </template>
                <template v-else>
                    <span dir="auto" class="truncate">{{
                        transaction.account.name
                    }}</span>
                    <ArrowRight
                        class="size-3 shrink-0"
                        :aria-label="t('transactions.to')"
                    />
                    <span dir="auto" class="truncate">
                        {{ transaction.transfer_to_account?.name }}
                    </span>
                </template>
            </span>
            <span
                v-else-if="!accountId"
                dir="auto"
                class="block truncate text-left text-xs text-muted-foreground rtl:text-right"
            >
                {{ transaction.account.name }}
            </span>
        </span>

        <span class="shrink-0 text-end">
            <span
                class="stat-value block text-[0.9375rem] font-semibold md:text-sm"
                :class="transactionTone(transaction)"
            >
                <bdi>{{
                    formatCurrency(
                        figure.amount,
                        figure.currency,
                        figure.direction,
                    )
                }}</bdi>
            </span>
            <span class="block text-xs text-muted-foreground">
                {{
                    showDate
                        ? formatDate(transaction.transaction_date)
                        : formatTime(transaction.transaction_date)
                }}
            </span>
        </span>
    </button>
</template>

<style scoped>
.row-highlight {
    animation: row-highlight 3s var(--ease-smooth) both;
}

@keyframes row-highlight {
    0%,
    60% {
        background-color: color-mix(in srgb, var(--primary) 14%, transparent);
        box-shadow: inset 0 0 0 2px var(--primary);
    }
}
</style>
