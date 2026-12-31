<script setup lang="ts">
/** One transaction: how much, when, and from where to where. */
import DeleteTransactionDialog from '@/components/DeleteTransactionDialog.vue';
import MoneyRoute from '@/components/MoneyRoute.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { useFormatting } from '@/composables/useFormatting';
import { focusOnOpen } from '@/lib/focus';
import { transactionFigure, transactionTone } from '@/lib/transactions';
import type { Transaction } from '@/types/ledger';
import { Check, Copy, Pencil, Trash2 } from '@lucide/vue';
import { useClipboard } from '@vueuse/core';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    transaction: Transaction | null;
    /** The account whose page this is on, if any. */
    accountId?: string;
    editable?: boolean;
    deletable?: boolean;
    isDeleting?: boolean;
}>();

defineEmits<{
    edit: [transaction: Transaction];
    delete: [transaction: Transaction];
}>();

const isOpen = defineModel<boolean>('isOpen', { required: true });

const { t } = useI18n();
const { formatCurrency, formatDateFull, formatTime } = useFormatting();

const figure = computed(() =>
    props.transaction
        ? transactionFigure(props.transaction, props.accountId !== undefined)
        : null,
);

// History of an inactive account stays as it is.
const isSettled = computed(() =>
    [props.transaction?.account, props.transaction?.transfer_to_account].some(
        (account) => account && !account.is_active,
    ),
);

const confirming = ref(false);

const { copy, copied } = useClipboard({ legacy: true });
</script>

<template>
    <Dialog v-model:open="isOpen">
        <DialogContent
            class="gap-0 sm:max-w-md"
            data-test="transaction-details"
            @open-auto-focus="focusOnOpen($event)"
        >
            <template v-if="transaction && figure">
                <DialogTitle class="pe-10 leading-tight">
                    <span class="sr-only">
                        {{ t(`transactions.${transaction.type}`) }}
                    </span>
                    <bdi
                        class="stat-value text-[2rem] font-semibold break-words"
                        :class="transactionTone(transaction)"
                        >{{
                            formatCurrency(
                                figure.amount,
                                figure.currency,
                                figure.direction,
                            )
                        }}</bdi
                    >
                </DialogTitle>
                <DialogDescription
                    class="mt-1.5 text-[0.9375rem] text-pretty md:text-sm"
                >
                    {{
                        t('transactions.happened', {
                            type: t(`transactions.${transaction.type}`),
                            date: formatDateFull(transaction.transaction_date),
                            time: formatTime(transaction.transaction_date),
                        })
                    }}
                </DialogDescription>

                <div class="mt-5 rounded-tile bg-muted p-4">
                    <MoneyRoute
                        :transaction="transaction"
                        :account-id="accountId"
                    />
                    <p
                        v-if="
                            transaction.type === 'transfer' &&
                            transaction.description
                        "
                        dir="auto"
                        class="mt-4 border-t border-border pt-3.5 text-left break-words rtl:text-right"
                    >
                        <span class="sr-only">
                            {{ t('transactions.description') }}
                        </span>
                        {{ transaction.description }}
                    </p>
                </div>

                <p
                    v-if="(editable || deletable) && isSettled"
                    class="mt-4 text-sm text-pretty text-muted-foreground"
                    data-test="settled"
                >
                    {{ t('transactions.inactive_locked') }}
                </p>
                <div v-else-if="editable || deletable" class="mt-4 flex gap-2">
                    <Button
                        :loading="isDeleting"
                        v-if="deletable"
                        variant="outline"
                        class="text-destructive hover:text-destructive"
                        :disabled="isDeleting"
                        @click="confirming = true"
                    >
                        <Trash2 aria-hidden="true" />
                        {{ t('common.delete') }}
                    </Button>
                    <Button
                        v-if="editable"
                        class="flex-1"
                        @click="$emit('edit', transaction)"
                    >
                        <Pencil aria-hidden="true" />
                        {{ t('common.edit') }}
                    </Button>
                </div>

                <!-- For telling someone which one it is. -->
                <button
                    type="button"
                    class="press mx-auto mt-3 -mb-2 flex min-h-9 cursor-pointer items-center gap-2 rounded-full px-3 text-[0.8125rem] text-muted-foreground hover:text-foreground pointer-coarse:min-h-10"
                    data-test="copy-reference"
                    @click="copy(transaction.id)"
                >
                    <span class="sr-only">
                        {{ t('transactions.copy_reference') }}
                    </span>
                    <bdi>{{ transaction.id }}</bdi>
                    <component
                        :is="copied ? Check : Copy"
                        class="size-3.5"
                        :class="{ 'text-primary': copied }"
                        aria-hidden="true"
                    />
                    <span class="sr-only" role="status">
                        {{ copied ? t('common.copied') : '' }}
                    </span>
                </button>

                <DeleteTransactionDialog
                    v-if="deletable"
                    v-model:open="confirming"
                    :transaction="transaction"
                    :account-id="accountId"
                    :deleting="isDeleting"
                    @confirm="$emit('delete', transaction)"
                />
            </template>
        </DialogContent>
    </Dialog>
</template>
