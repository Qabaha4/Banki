<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import EmptyState from '@/components/EmptyState.vue';
import LockedNotice from '@/components/LockedNotice.vue';
import TransactionList from '@/components/TransactionList.vue';
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/ui/date-picker';
import { Label } from '@/components/ui/label';
import { useFormatting } from '@/composables/useFormatting';
import { onDemand } from '@/lib/onDemand';
import AppLayout from '@/layouts/AppLayout.vue';
import { transactionFigure, transactionTone } from '@/lib/transactions';
import { report as reportRoute, show as showAccount } from '@/routes/accounts';
import type { BreadcrumbItem } from '@/types';
import type { Account, Transaction } from '@/types/ledger';
import { router, usePage } from '@inertiajs/vue3';
import { Printer, Receipt } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const TransactionDetailModal = onDemand(
    () => import('@/components/TransactionDetailModal.vue'),
    'isOpen',
);

const props = defineProps<{
    account: Account;
    transactions: Transaction[];
    statistics: {
        opening_balance: number | null;
        closing_balance: number | null;
        total_income: number;
        total_expense: number;
        transfers_in: number;
        transfers_out: number;
        net_change: number;
        transaction_count: number;
    };
    startDate: string;
    endDate: string;
    generatedAt: string;
    locked?: boolean;
}>();

const { t } = useI18n();
const { formatCurrency, formatDate, formatTime } = useFormatting();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    {
        title: props.account.name,
        href: showAccount(props.account.id).url,
    },
    {
        title: t('report.title'),
        href: reportRoute(props.account.id).url,
    },
]);

// Read as a plain day, so it does not slip by one west of London.
const day = (value: string): string => formatDate(`${value}T12:00:00`);

const period = computed(() =>
    t('common.period', { from: day(props.startDate), to: day(props.endDate) }),
);

const startDate = ref(props.startDate);
const endDate = ref(props.endDate);
const loading = ref(false);

const update = (): void => {
    router.get(
        reportRoute(props.account.id).url,
        { start_date: startDate.value, end_date: endDate.value },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => (loading.value = true),
            onFinish: () => (loading.value = false),
        },
    );
};

const columns = ['date', 'type', 'description', 'amount', 'balance'] as const;
const visible = ref<string[]>([...columns]);

const typeLabel = (transaction: Transaction): string =>
    transaction.type === 'transfer'
        ? t(
              transaction.is_incoming_transfer
                  ? 'report.transfer_in'
                  : 'report.transfer_out',
          )
        : t(`report.${transaction.type}`);

/** Every entry with the balance it left behind. */
const rows = computed(() => {
    let balance = props.statistics.opening_balance;

    return props.transactions.map((transaction) => {
        const { amount, direction } = transactionFigure(transaction, true);

        if (balance !== null) {
            balance += direction === 'in' ? Number(amount) : -Number(amount);
        }

        return { transaction, amount, direction, balance };
    });
});

// On a phone the latest entries come first, as in the other lists.
const latestFirst = computed(() => [...props.transactions].reverse());

const figures = computed(() => {
    const totals = props.statistics;

    return [
        { label: 'opening_balance', value: totals.opening_balance },
        {
            label: 'total_income',
            value: totals.total_income,
            direction: 'in' as const,
            tone: 'text-success',
        },
        {
            label: 'total_expenses',
            value: totals.total_expense,
            direction: 'out' as const,
            tone: 'text-destructive',
        },
        ...(totals.transfers_in || totals.transfers_out
            ? [
                  {
                      label: 'transfers_net',
                      value: totals.transfers_in - totals.transfers_out,
                      direction:
                          totals.transfers_in < totals.transfers_out
                              ? ('out' as const)
                              : ('in' as const),
                  },
              ]
            : []),
        { label: 'closing_balance', value: totals.closing_balance },
        {
            label: 'net_change',
            value: totals.net_change,
            direction:
                totals.net_change < 0 ? ('out' as const) : ('in' as const),
            tone: totals.net_change < 0 ? 'text-destructive' : 'text-success',
        },
    ];
});

const selected = ref<Transaction | null>(null);
const detailOpen = ref(false);

const openTransaction = (transaction: Transaction): void => {
    selected.value = transaction;
    detailOpen.value = true;
};

const print = (): void => window.print();

const page = usePage();
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div v-if="locked" class="mx-auto w-full max-w-5xl px-5 pt-2 md:px-7">
            <LockedNotice />
        </div>

        <div
            v-else
            class="mx-auto w-full max-w-5xl space-y-4 px-5 pt-2 md:px-7 print:max-w-none print:px-0"
        >
            <!-- Only on paper: whose report this is. -->
            <div class="print-only-report-header">
                <div class="flex items-center justify-between gap-6">
                    <div class="flex items-center gap-3">
                        <AppLogoIcon />
                        <div>
                            <div class="text-lg font-bold">
                                <bdi>{{ page.props.name }}</bdi>
                            </div>
                            <div class="text-xs text-muted-foreground">
                                {{ t('report.title') }}
                            </div>
                        </div>
                    </div>
                    <div class="text-end">
                        <div class="text-sm font-semibold">
                            {{ account.name }}
                        </div>
                        <div class="text-xs text-muted-foreground">
                            {{ period }}
                        </div>
                    </div>
                </div>
                <div class="my-4 h-px bg-border"></div>
            </div>

            <form
                class="grid grid-cols-2 items-end gap-3 max-[349px]:grid-cols-1 sm:flex sm:flex-wrap print:hidden"
                @submit.prevent="update"
            >
                <div class="grid min-w-0 grid-cols-1 gap-1.5 sm:w-44">
                    <Label>{{ t('report.start_date') }}</Label>
                    <DatePicker
                        :label="t('report.start_date')"
                        v-model="startDate"
                        :placeholder="t('report.start_date')"
                    />
                </div>
                <div class="grid min-w-0 grid-cols-1 gap-1.5 sm:w-44">
                    <Label>{{ t('report.end_date') }}</Label>
                    <DatePicker
                        :label="t('report.end_date')"
                        v-model="endDate"
                        :placeholder="t('report.end_date')"
                    />
                </div>
                <Button
                    :loading="loading"
                    type="submit"
                    variant="outline"
                    :disabled="loading"
                >
                    {{ t('report.update') }}
                </Button>
                <Button type="button" @click="print">
                    <Printer aria-hidden="true" />
                    {{ t('report.print') }}
                </Button>
            </form>

            <dl
                class="report-figures grid grid-cols-2 gap-x-3 gap-y-4 rounded-tile bg-muted p-3.5 print:gap-px print:overflow-hidden print:rounded-xl print:bg-border print:p-0"
                :class="
                    figures.length === 5
                        ? 'sm:grid-cols-5 print:grid-cols-5'
                        : 'sm:grid-cols-3 print:grid-cols-3'
                "
            >
                <div
                    v-for="figure in figures"
                    :key="figure.label"
                    class="min-w-0 last:odd:col-span-full sm:last:odd:col-span-1 print:bg-card print:px-3 print:py-2 print:last:odd:col-span-1"
                >
                    <dt class="text-xs text-muted-foreground">
                        {{ t(`report.${figure.label}`) }}
                    </dt>
                    <dd
                        class="stat-value mt-0.5 text-base font-semibold break-words lg:text-base print:text-sm"
                        :class="figure.tone"
                    >
                        <bdi>
                            {{
                                formatCurrency(
                                    figure.value,
                                    account.currency,
                                    figure.direction ?? null,
                                )
                            }}
                        </bdi>
                    </dd>
                </div>
            </dl>

            <EmptyState
                v-if="transactions.length === 0"
                :icon="Receipt"
                class="report-empty"
                :title="t('report.no_transactions')"
                :description="t('report.no_transactions_hint')"
            />

            <template v-else>
                <!-- A table does not fit a phone, so it gets the usual list. -->
                <TransactionList
                    class="sm:hidden print:hidden"
                    :transactions="latestFirst"
                    :account-id="account.id"
                    @select="openTransaction"
                />

                <details class="text-sm print:hidden">
                    <summary
                        class="w-fit cursor-pointer py-2.5 font-medium text-muted-foreground transition-colors duration-200 hover:text-foreground"
                    >
                        {{ t('report.columns') }}
                    </summary>
                    <div class="flex flex-wrap gap-x-5">
                        <label
                            v-for="column in columns"
                            :key="column"
                            class="flex min-h-10 cursor-pointer items-center gap-2"
                        >
                            <input
                                v-model="visible"
                                type="checkbox"
                                :value="column"
                                class="tick size-4"
                            />
                            {{ t(`report.${column}`) }}
                        </label>
                    </div>
                </details>

                <div class="hidden overflow-x-auto sm:block print:block">
                    <table class="w-full border-collapse text-sm">
                        <thead>
                            <tr
                                class="border-b border-border print:bg-muted/50"
                            >
                                <th
                                    v-for="column in columns.filter((name) =>
                                        visible.includes(name),
                                    )"
                                    :key="column"
                                    class="px-3 py-2.5 text-xs font-medium whitespace-nowrap text-muted-foreground first:ps-0 last:pe-0 print:first:ps-3 print:last:pe-3"
                                    :class="
                                        ['amount', 'balance'].includes(column)
                                            ? 'text-end'
                                            : 'text-start'
                                    "
                                >
                                    {{ t(`report.${column}`) }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="row in rows"
                                :key="row.transaction.id"
                                class="border-b border-border last:border-b-0"
                            >
                                <td
                                    v-if="visible.includes('date')"
                                    class="px-3 py-2.5 whitespace-nowrap first:ps-0 print:py-2 print:first:ps-3"
                                >
                                    {{
                                        formatDate(
                                            row.transaction.transaction_date,
                                        )
                                    }}
                                </td>
                                <td
                                    v-if="visible.includes('type')"
                                    class="px-3 py-2.5 whitespace-nowrap text-muted-foreground first:ps-0 print:py-2 print:first:ps-3"
                                >
                                    {{ typeLabel(row.transaction) }}
                                </td>
                                <td
                                    v-if="visible.includes('description')"
                                    class="px-3 py-2.5 break-words first:ps-0 print:py-2 print:first:ps-3"
                                >
                                    <bdi>{{
                                        row.transaction.description ||
                                        t('report.no_description')
                                    }}</bdi>
                                    <span
                                        v-if="
                                            row.transaction.type === 'transfer'
                                        "
                                        class="block text-xs text-muted-foreground"
                                    >
                                        <template
                                            v-if="
                                                row.transaction
                                                    .is_incoming_transfer
                                            "
                                        >
                                            {{ t('report.from') }}
                                            <bdi>{{
                                                row.transaction.account.name
                                            }}</bdi>
                                        </template>
                                        <template v-else>
                                            {{ t('report.to') }}
                                            <bdi>{{
                                                row.transaction
                                                    .transfer_to_account?.name
                                            }}</bdi>
                                        </template>
                                    </span>
                                </td>
                                <td
                                    v-if="visible.includes('amount')"
                                    class="stat-value px-3 py-2.5 text-end font-medium whitespace-nowrap last:pe-0 print:py-2 print:last:pe-3"
                                    :class="transactionTone(row.transaction)"
                                >
                                    <bdi>{{
                                        formatCurrency(
                                            row.amount,
                                            account.currency,
                                            row.direction,
                                        )
                                    }}</bdi>
                                </td>
                                <td
                                    v-if="visible.includes('balance')"
                                    class="stat-value px-3 py-2.5 text-end whitespace-nowrap last:pe-0 print:py-2 print:last:pe-3"
                                >
                                    <bdi>{{
                                        formatCurrency(
                                            row.balance,
                                            account.currency,
                                        )
                                    }}</bdi>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </template>

            <p class="text-center text-xs text-muted-foreground">
                {{ t('report.total_transactions') }}:
                {{ statistics.transaction_count }}.
                {{ t('report.generated_on') }}
                {{ formatDate(generatedAt) }}, {{ formatTime(generatedAt) }}
            </p>
        </div>

        <TransactionDetailModal
            v-if="!locked"
            v-model:is-open="detailOpen"
            :transaction="selected"
            :account-id="account.id"
        />
    </AppLayout>
</template>

<style>
.print-only-report-header {
    display: none;
}

@media print {
    @page {
        margin: 1.2cm 0.8cm;
        size: A4;

        @bottom-center {
            content: counter(page);
            font-size: 9pt;
            color: #6b7280;
        }
    }

    /* The app around the report. */
    nav,
    aside,
    header,
    [data-slot='sidebar'],
    [role='dialog'],
    [data-toast] {
        display: none !important;
    }

    .print-only-report-header {
        display: block;
    }

    /* Ink on white, whichever theme is on screen. */
    :root,
    .dark {
        --background: #fff;
        --card: #fff;
        --foreground: #111827;
        --card-foreground: #111827;
        --primary: #00684f;
        --primary-foreground: #fff;
        --secondary-foreground: #00513d;
        --muted: #f3f4f6;
        --muted-foreground: #4b5563;
        --border: #d1d5db;
        --income: #0a7a50;
        --expense: #b3263a;
        --success: #0a7a50;
        --destructive: #b3263a;
        color-scheme: light;
    }

    html,
    body {
        background: #fff !important;
        font-size: 10pt;
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }

    /* Advice for the screen is of no use on paper. */
    .report-empty p {
        display: none;
    }

    .report-figures {
        border: 1px solid var(--border);
    }

    table {
        font-size: 9pt;
    }

    /* Repeats the headings on every page and keeps rows whole. */
    thead {
        display: table-header-group;
    }

    tbody tr {
        break-inside: avoid;
    }

    .overflow-x-auto {
        overflow: visible !important;
    }
}
</style>
