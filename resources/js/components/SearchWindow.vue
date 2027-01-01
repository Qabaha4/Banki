<script setup lang="ts">
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { useAccountType } from '@/composables/useAccountType';
import { useFormatting } from '@/composables/useFormatting';
import { onDemand } from '@/lib/onDemand';
import {
    transactionFigure,
    transactionLooks,
    transactionTone,
} from '@/lib/transactions';
import { search } from '@/routes';
import { show as showAccount } from '@/routes/accounts';
import type { Transaction } from '@/types/ledger';
import { router } from '@inertiajs/vue3';
import { ArrowRight, LoaderCircle, Search } from '@lucide/vue';
import { useTimeoutFn } from '@vueuse/core';
import {
    ListboxContent,
    ListboxFilter,
    ListboxGroup,
    ListboxGroupLabel,
    ListboxItem,
    ListboxRoot,
} from 'reka-ui';
import {
    computed,
    nextTick,
    onUnmounted,
    ref,
    useTemplateRef,
    watch,
} from 'vue';
import { useI18n } from 'vue-i18n';

const TransactionDetailModal = onDemand(
    () => import('@/components/TransactionDetailModal.vue'),
    'isOpen',
);

interface FoundAccount {
    id: string;
    name: string;
    description: string | null;
    type: string;
    balance: number | null;
    currency: string;
    is_active: boolean;
}

interface Results {
    accounts: FoundAccount[];
    transactions: Transaction[];
}

// Long enough that a word being typed is one search, not one per letter.
const PAUSE_MS = 300;

const open = defineModel<boolean>('open', { required: true });

const { t } = useI18n();
const { formatCurrency, formatDate } = useFormatting();
const { getAccountTypeStyle } = useAccountType();

const query = ref('');
const results = ref<Results | null>(null);
const searching = ref(false);
const problem = ref('');
const list = useTemplateRef<{ highlightFirstItem: () => void }>('list');

let request: AbortController | null = null;

const find = async (): Promise<void> => {
    const current = (request = new AbortController());

    try {
        const response = await fetch(
            search({ query: { query: query.value.trim() } }).url,
            {
                headers: { Accept: 'application/json' },
                signal: current.signal,
            },
        );

        if (!response.ok) {
            throw new Error(String(response.status));
        }

        const found: Results = await response.json();

        // Reading the answer may have outlasted the question.
        if (request !== current) {
            return;
        }

        results.value = found;
        searching.value = false;
        await nextTick();
        list.value?.highlightFirstItem();
    } catch (error) {
        if (request !== current) {
            return;
        }

        searching.value = false;
        results.value = null;
        problem.value = t(
            (error as Error).message === '429'
                ? 'search.too_many'
                : 'search.failed',
        );
    }
};

const { start, stop } = useTimeoutFn(find, PAUSE_MS, { immediate: false });

const cancel = (): void => {
    stop();
    request?.abort();
    request = null;
};

watch(query, (value) => {
    cancel();
    problem.value = '';
    searching.value = value.trim() !== '';

    if (searching.value) {
        start();
    } else {
        results.value = null;
    }
});

watch(open, (isOpen) => {
    if (!isOpen) {
        query.value = '';
    }
});

onUnmounted(cancel);

const isEmpty = computed(
    () =>
        results.value !== null &&
        results.value.accounts.length === 0 &&
        results.value.transactions.length === 0,
);

const note = computed(() => {
    if (problem.value) {
        return problem.value;
    }

    if (!results.value) {
        return searching.value
            ? t('search.searching')
            : t('search.empty_title');
    }

    return isEmpty.value && !searching.value
        ? t('search.no_results', { query: query.value.trim() })
        : '';
});

const selected = ref<Transaction | null>(null);
const detailOpen = ref(false);

const openAccount = (account: FoundAccount): void => {
    open.value = false;
    router.visit(showAccount(account.id).url);
};

const openTransaction = (transaction: Transaction): void => {
    selected.value = transaction;
    open.value = false;
    void nextTick(() => (detailOpen.value = true));
};

const figure = (transaction: Transaction): string => {
    const { amount, currency, direction } = transactionFigure(transaction);

    return formatCurrency(amount, currency, direction);
};

const heading = 'px-3 pt-3 pb-1 text-xs font-medium text-muted-foreground';
const row =
    'flex min-h-13 cursor-pointer items-center gap-3 rounded-xl px-3 py-1.5 outline-none data-[highlighted]:bg-accent';
const tile =
    'flex size-9.5 shrink-0 items-center justify-center rounded-full bg-tint text-ink';
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            class="gap-0 p-0 max-sm:inset-x-4 max-sm:top-4 max-sm:bottom-auto max-sm:w-auto max-sm:rounded-field max-sm:pb-0 max-sm:[box-shadow:none] max-sm:data-[state=closed]:slide-out-to-top-2 max-sm:data-[state=open]:slide-in-from-top-2 sm:max-w-xl sm:p-0 max-md:sm:top-4 max-md:sm:translate-y-0 max-sm:dark:border-b"
            data-test="search"
        >
            <DialogTitle class="sr-only">{{ t('search.title') }}</DialogTitle>
            <DialogDescription class="sr-only">
                {{ t('search.dialog_description') }}
            </DialogDescription>

            <ListboxRoot ref="list" class="min-w-0">
                <div
                    class="flex items-center gap-2 border-b border-border ps-5 pe-16"
                >
                    <component
                        :is="searching ? LoaderCircle : Search"
                        class="size-5 shrink-0 text-muted-foreground"
                        :class="{ 'animate-spin': searching }"
                        aria-hidden="true"
                    />
                    <ListboxFilter
                        v-model="query"
                        auto-focus
                        enterkeyhint="search"
                        class="h-13 w-full min-w-0 bg-transparent text-base outline-none placeholder:text-muted-foreground"
                        :placeholder="t('search.placeholder')"
                        :aria-label="t('search.placeholder')"
                    />
                </div>

                <ListboxContent
                    class="max-h-[min(26rem,60dvh,var(--seen,100dvh)-5.5rem)] overflow-y-auto overscroll-contain transition-opacity duration-200"
                    :class="{ 'opacity-60': searching && results }"
                >
                    <p
                        v-if="note"
                        role="status"
                        class="px-4 py-8 text-center text-sm break-words text-muted-foreground"
                    >
                        {{ note }}
                    </p>

                    <ListboxGroup
                        v-if="results?.accounts.length"
                        class="px-2 pb-2"
                    >
                        <ListboxGroupLabel :class="heading">
                            {{ t('search.accounts_group') }}
                        </ListboxGroupLabel>
                        <ListboxItem
                            v-for="account in results.accounts"
                            :key="account.id"
                            :value="account.id"
                            :disabled="searching"
                            :class="row"
                            @select="openAccount(account)"
                        >
                            <span
                                :class="[
                                    tile,
                                    getAccountTypeStyle(account.type).hue,
                                ]"
                            >
                                <component
                                    :is="getAccountTypeStyle(account.type).icon"
                                    class="size-5"
                                    aria-hidden="true"
                                />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span
                                    dir="auto"
                                    class="block truncate text-left text-sm font-medium rtl:text-right"
                                >
                                    {{ account.name }}
                                </span>
                                <span
                                    v-if="account.description"
                                    dir="auto"
                                    class="block truncate text-left text-xs text-muted-foreground rtl:text-right"
                                >
                                    {{ account.description }}
                                </span>
                            </span>
                            <span class="shrink-0 text-end">
                                <bdi
                                    class="stat-value block text-sm font-semibold"
                                >
                                    {{
                                        formatCurrency(
                                            account.balance,
                                            account.currency,
                                        )
                                    }}
                                </bdi>
                                <span
                                    v-if="!account.is_active"
                                    class="block text-xs text-muted-foreground"
                                >
                                    {{ t('common.inactive') }}
                                </span>
                            </span>
                        </ListboxItem>
                    </ListboxGroup>

                    <ListboxGroup
                        v-if="results?.transactions.length"
                        class="px-2 pb-2"
                    >
                        <ListboxGroupLabel :class="heading">
                            {{ t('search.transactions_group') }}
                        </ListboxGroupLabel>
                        <ListboxItem
                            v-for="transaction in results.transactions"
                            :key="transaction.id"
                            :value="transaction.id"
                            :disabled="searching"
                            :class="row"
                            @select="openTransaction(transaction)"
                        >
                            <span
                                :class="[
                                    tile,
                                    transactionLooks[transaction.type].hue,
                                ]"
                            >
                                <component
                                    :is="
                                        transactionLooks[transaction.type].icon
                                    "
                                    class="size-5 rtl:-scale-x-100"
                                    aria-hidden="true"
                                />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span
                                    dir="auto"
                                    class="block truncate text-left text-sm font-medium rtl:text-right"
                                >
                                    {{
                                        transaction.description ||
                                        t(`transactions.${transaction.type}`)
                                    }}
                                </span>
                                <span
                                    class="flex items-center gap-1 text-xs text-muted-foreground"
                                >
                                    <span dir="auto" class="truncate">
                                        {{ transaction.account.name }}
                                    </span>
                                    <template
                                        v-if="transaction.transfer_to_account"
                                    >
                                        <ArrowRight
                                            class="size-3 shrink-0"
                                            :aria-label="t('transactions.to')"
                                        />
                                        <span dir="auto" class="truncate">
                                            {{
                                                transaction.transfer_to_account
                                                    .name
                                            }}
                                        </span>
                                    </template>
                                </span>
                            </span>
                            <span class="shrink-0 text-end">
                                <bdi
                                    class="stat-value block text-sm font-semibold"
                                    :class="transactionTone(transaction)"
                                >
                                    {{ figure(transaction) }}
                                </bdi>
                                <span
                                    class="block text-xs text-muted-foreground"
                                >
                                    {{
                                        formatDate(transaction.transaction_date)
                                    }}
                                </span>
                            </span>
                        </ListboxItem>
                    </ListboxGroup>
                </ListboxContent>
            </ListboxRoot>
        </DialogContent>
    </Dialog>

    <TransactionDetailModal
        v-model:is-open="detailOpen"
        :transaction="selected"
    />
</template>
