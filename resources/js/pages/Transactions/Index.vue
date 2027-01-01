<script setup lang="ts">
import EmptyState from '@/components/EmptyState.vue';
import ListPagination from '@/components/ListPagination.vue';
import ListToolbar from '@/components/ListToolbar.vue';
import TransactionList from '@/components/TransactionList.vue';
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/ui/date-picker';
import { Label } from '@/components/ui/label';
import { useDeleteTransaction } from '@/composables/useDeleteTransaction';
import { useFormatting } from '@/composables/useFormatting';
import { useListFilters } from '@/composables/useListFilters';
import { useQuickAdd } from '@/composables/useQuickAdd';
import { onDemand } from '@/lib/onDemand';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import transactionRoutes from '@/routes/transactions';
import type { BreadcrumbItem } from '@/types';
import type { Account, Currency, Paginated, Transaction } from '@/types/ledger';
import { Plus, Receipt, SearchX } from '@lucide/vue';
import { computed, nextTick, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const TransactionDetailModal = onDemand(
    () => import('@/components/TransactionDetailModal.vue'),
    'isOpen',
);
const TransactionModal = onDemand(
    () => import('@/components/TransactionModal.vue'),
    'isOpen',
);

const props = defineProps<{
    transactions: Paginated<Transaction>;
    accounts: Account[];
    filters?: Record<string, string>;
    stats: {
        totals: {
            currency: Currency;
            income: number;
            expenses: number;
            entries: number;
        }[];
        transfers: number;
    };
}>();

const { t } = useI18n();
const { currencyName, formatCurrency, formatDate } = useFormatting();
const { add, loading: loadingForm } = useQuickAdd();

const breadcrumbs: BreadcrumbItem[] = [
    { title: t('dashboard.title'), href: dashboard().url },
    { title: t('transactions.title'), href: transactionRoutes.index().url },
];

const { values, applied, loading, visit, remove, discard, reset } =
    useListFilters(
        transactionRoutes.index().url,
        {
            search: '',
            account_id: 'all',
            type: 'all',
            date_from: '',
            date_to: '',
            sort_by: 'transaction_date_desc',
        },
        () => props.filters,
        ['transactions', 'stats'],
    );

const accountOptions = computed(() => [
    { value: 'all', label: t('transactions.all_accounts') },
    ...props.accounts.map(({ id, name }) => ({ value: id, label: name })),
]);

const types = computed(() => [
    { value: 'all', label: t('transactions.all_types') },
    { value: 'income', label: t('transactions.income') },
    { value: 'expense', label: t('transactions.expense') },
    { value: 'transfer', label: t('transactions.transfer') },
]);

const orders = computed(() => [
    { value: 'transaction_date_desc', label: t('transactions.sort_date_desc') },
    { value: 'transaction_date_asc', label: t('transactions.sort_date_asc') },
    { value: 'amount_desc', label: t('transactions.sort_amount_desc') },
    { value: 'amount_asc', label: t('transactions.sort_amount_asc') },
    { value: 'description_asc', label: t('transactions.sort_description_asc') },
]);

// Read as a plain day, so it does not slip by one west of London.
const day = (value: string): string => formatDate(`${value}T12:00:00`);

const period = computed(() => {
    const { date_from: from, date_to: to } = applied.value;

    if (from && to) {
        return t('common.period', { from: day(from), to: day(to) });
    }

    return from
        ? t('common.period_from', { from: day(from) })
        : to
          ? t('common.period_to', { to: day(to) })
          : null;
});

const chips = computed(() => {
    const named = (options: { value: string; label: string }[], key: string) =>
        applied.value[key as 'type'] === 'all'
            ? []
            : [
                  {
                      label:
                          options.find(
                              ({ value }) =>
                                  value === applied.value[key as 'type'],
                          )?.label ?? applied.value[key as 'type'],
                      keys: [key],
                  },
              ];

    return [
        ...named(accountOptions.value, 'account_id'),
        ...named(types.value, 'type'),
        ...(period.value
            ? [{ label: period.value, keys: ['date_from', 'date_to'] }]
            : []),
    ];
});

const isFiltered = computed(
    () => chips.value.length > 0 || applied.value.search !== '',
);

const byDate = computed(() =>
    applied.value.sort_by.startsWith('transaction_date'),
);

const detailOpen = ref(false);
const selected = ref<Transaction | null>(null);
const formOpen = ref(false);
const editing = ref<Transaction | null>(null);
const { deleting, destroy } = useDeleteTransaction();

const openTransaction = (transaction: Transaction): void => {
    selected.value = transaction;
    detailOpen.value = true;
};

const edit = (transaction: Transaction): void => {
    detailOpen.value = false;
    editing.value = transaction;
    void nextTick(() => (formOpen.value = true));
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <template #actions>
            <Button
                class="max-sm:size-9 max-sm:px-0 max-sm:pointer-coarse:size-10"
                :aria-label="t('transactions.add_transaction')"
                :loading="loadingForm"
                data-test="add-transaction"
                @click="add()"
            >
                <Plus aria-hidden="true" />
                <span class="max-sm:hidden">
                    {{ t('transactions.add_transaction') }}
                </span>
            </Button>
        </template>
        <div class="mx-auto w-full max-w-5xl px-5 pt-2 md:px-7">
            <div class="space-y-4">
                <ListToolbar
                    v-model:search="values.search"
                    :placeholder="t('transactions.search_placeholder')"
                    :chips="chips"
                    :loading="loading"
                    @apply="visit()"
                    @discard="discard"
                    @reset="reset"
                    @remove="remove(...$event)"
                >
                    <template #filters="{ FilterSelect }">
                        <component
                            :is="FilterSelect"
                            v-model="values.account_id"
                            :label="t('transactions.account_filter')"
                            :options="accountOptions"
                        />
                        <component
                            :is="FilterSelect"
                            v-model="values.type"
                            :label="t('transactions.type_filter')"
                            :options="types"
                        />
                        <div
                            class="grid grid-cols-2 gap-3 max-[349px]:grid-cols-1"
                        >
                            <div class="grid min-w-0 grid-cols-1 gap-1.5">
                                <Label>{{ t('transactions.date_from') }}</Label>
                                <DatePicker
                                    :label="t('transactions.date_from')"
                                    v-model="values.date_from"
                                    :placeholder="t('common.any_date')"
                                />
                            </div>
                            <div class="grid min-w-0 grid-cols-1 gap-1.5">
                                <Label>{{ t('transactions.date_to') }}</Label>
                                <DatePicker
                                    :label="t('transactions.date_to')"
                                    v-model="values.date_to"
                                    :placeholder="t('common.any_date')"
                                />
                            </div>
                        </div>
                        <component
                            :is="FilterSelect"
                            v-model="values.sort_by"
                            :label="t('transactions.sort_by')"
                            :options="orders"
                        />
                    </template>
                </ListToolbar>

                <!-- What came in and went out, in each currency on its own. -->
                <ul
                    v-if="stats.totals.length"
                    class="divide-y divide-border rounded-tile bg-muted px-4"
                    data-test="totals"
                >
                    <li
                        v-for="{ currency, income, expenses } in stats.totals"
                        :key="currency.id"
                        class="py-3.5"
                    >
                        <p
                            v-if="stats.totals.length > 1"
                            class="mb-1.5 truncate text-sm font-medium"
                        >
                            {{ currencyName(currency) }}
                        </p>
                        <dl class="grid grid-cols-3 gap-2">
                            <div
                                v-for="figure in [
                                    {
                                        label: t('transactions.income'),
                                        value: income,
                                        direction: 'in' as const,
                                        tone: 'text-[var(--income)]',
                                    },
                                    {
                                        label: t('transactions.expenses'),
                                        value: expenses,
                                        direction: 'out' as const,
                                        tone: 'text-[var(--expense)]',
                                    },
                                    {
                                        label: t('transactions.net'),
                                        value: income - expenses,
                                        direction:
                                            income < expenses
                                                ? ('out' as const)
                                                : ('in' as const),
                                        tone: '',
                                    },
                                ]"
                                :key="figure.label"
                                class="min-w-0"
                            >
                                <dt
                                    class="truncate text-[0.8125rem] text-muted-foreground"
                                >
                                    {{ figure.label }}
                                </dt>
                                <dd
                                    class="stat-value text-sm font-semibold break-words sm:text-base"
                                    :class="figure.tone"
                                >
                                    <bdi>{{
                                        formatCurrency(
                                            figure.value,
                                            currency,
                                            figure.direction,
                                        )
                                    }}</bdi>
                                </dd>
                            </div>
                        </dl>
                    </li>
                </ul>

                <TransactionList
                    v-if="transactions.data.length"
                    :transactions="transactions.data"
                    :ungrouped="!byDate"
                    class="transition-opacity duration-200"
                    :class="{ 'opacity-60': loading }"
                    @select="openTransaction"
                />
                <EmptyState
                    v-else-if="isFiltered"
                    :icon="SearchX"
                    :title="t('transactions.no_matching')"
                    :description="t('transactions.no_matching_description')"
                >
                    <Button variant="outline" @click="reset">
                        {{ t('common.clear_all') }}
                    </Button>
                </EmptyState>
                <EmptyState
                    v-else
                    :icon="Receipt"
                    :title="t('transactions.no_transactions')"
                    :description="t('transactions.empty_description')"
                >
                    <Button @click="add()">
                        <Plus aria-hidden="true" />
                        {{ t('transactions.add_transaction') }}
                    </Button>
                </EmptyState>

                <ListPagination
                    :current="transactions.current_page"
                    :last="transactions.last_page"
                    @go="visit"
                />
            </div>
        </div>

        <TransactionDetailModal
            v-model:is-open="detailOpen"
            :transaction="selected"
            editable
            deletable
            :is-deleting="deleting"
            @edit="edit"
            @delete="destroy($event.id, () => (detailOpen = false))"
        />
        <TransactionModal
            v-model:is-open="formOpen"
            :accounts="accounts"
            :transaction="editing"
            :allow-account-change="false"
        />
    </AppLayout>
</template>
