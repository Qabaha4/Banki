<script setup lang="ts">
/** Asks before a transaction is deleted, saying which one it is. */
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import { useFormatting } from '@/composables/useFormatting';
import { transactionFigure } from '@/lib/transactions';
import type { Transaction } from '@/types/ledger';
import { computed, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    transaction: Transaction;
    accountId?: string;
    deleting?: boolean;
}>();

defineEmits<{ confirm: [] }>();

const open = defineModel<boolean>('open', { required: true });

const { t } = useI18n();
const { formatCurrency } = useFormatting();

/** Keeps its own direction inside a sentence of the other language. */
const isolated = (text: string): string => `\u2068${text}\u2069`;

const message = computed(() => {
    const { amount, currency, direction } = transactionFigure(
        props.transaction,
        props.accountId !== undefined,
    );

    return t('transactions.delete_message', {
        name: isolated(
            props.transaction.description ||
                t(`transactions.${props.transaction.type}`),
        ),
        amount: isolated(formatCurrency(amount, currency, direction)),
    });
});

// Done, or refused: a message says which.
watch(
    () => props.deleting,
    (busy) => {
        if (!busy) {
            open.value = false;
        }
    },
);
</script>

<template>
    <ConfirmDialog
        v-model:open="open"
        :title="t('transactions.delete_title')"
        :message="message"
        :loading="deleting"
        @confirm="$emit('confirm')"
    />
</template>
