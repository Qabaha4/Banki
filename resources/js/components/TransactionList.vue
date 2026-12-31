<script setup lang="ts">
/** Transactions under a heading for each day, or in one block when not in date order. */
import MotionList from '@/components/MotionList.vue';
import TransactionRow from '@/components/TransactionRow.vue';
import { useDayGroups } from '@/composables/useDayGroups';
import type { Transaction } from '@/types/ledger';

const props = defineProps<{
    transactions: Transaction[];
    accountId?: string;
    ungrouped?: boolean;
    highlightedId?: string | null;
}>();

defineEmits<{ select: [transaction: Transaction] }>();

const days = useDayGroups(
    () => props.transactions,
    (transaction) => transaction.transaction_date,
);
</script>

<template>
    <div class="-mx-2.5">
        <MotionList
            v-if="ungrouped"
            :keys="transactions.map(({ id }) => id)"
            appear
        >
            <TransactionRow
                v-for="transaction in transactions"
                :key="transaction.id"
                :transaction="transaction"
                :account-id="accountId"
                show-date
                @select="$emit('select', $event)"
            />
        </MotionList>
        <MotionList v-else :keys="days.map(({ key }) => key)" appear>
            <section
                v-for="day in days"
                :key="day.key"
                class="not-first:pt-1.5"
            >
                <h3
                    class="px-2.5 pt-1.5 pb-0.5 text-[0.8125rem] font-medium text-muted-foreground"
                >
                    {{ day.label }}
                </h3>
                <MotionList :keys="day.items.map(({ id }) => id)">
                    <TransactionRow
                        v-for="transaction in day.items"
                        :key="transaction.id"
                        :transaction="transaction"
                        :account-id="accountId"
                        :highlighted="highlightedId === transaction.id"
                        @select="$emit('select', $event)"
                    />
                </MotionList>
            </section>
        </MotionList>
    </div>
</template>
