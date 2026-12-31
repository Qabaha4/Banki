<script setup lang="ts">
import MotionList from '@/components/MotionList.vue';
import AccountTile from '@/components/AccountTile.vue';
import AddTransactionButton from '@/components/AddTransactionButton.vue';
import BigFigure from '@/components/BigFigure.vue';
import EmptyState from '@/components/EmptyState.vue';
import MonthSummary from '@/components/MonthSummary.vue';
import TransactionList from '@/components/TransactionList.vue';
import { Button } from '@/components/ui/button';
import { useFormatting } from '@/composables/useFormatting';
import { useQuickAdd } from '@/composables/useQuickAdd';
import { onDemand } from '@/lib/onDemand';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import accountRoutes from '@/routes/accounts';
import { dashboardBalance } from '@/routes/passcode';
import { index as report } from '@/routes/report';
import { index as transactionsIndex } from '@/routes/transactions';
import type { BreadcrumbItem } from '@/types';
import type { Account, Balances, Month, Transaction } from '@/types/ledger';
import { Link, router } from '@inertiajs/vue3';
import {
    Archive,
    Eye,
    EyeOff,
    FileText,
    Plus,
    Receipt,
    Wallet,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const PasscodeModal = onDemand(() => import('@/components/PasscodeModal.vue'));
const TransactionDetailModal = onDemand(
    () => import('@/components/TransactionDetailModal.vue'),
    'isOpen',
);

const props = defineProps<{
    accounts: Account[];
    accountsCount: number;
    /** null when the user hides balances on the dashboard. */
    balances: Balances | null;
    month: Month | null;
    recentTransactions: Transaction[];
    hasPasscode: boolean;
}>();

const { t } = useI18n();
const { formatCurrency } = useFormatting();
const { add, loading } = useQuickAdd();

const others = computed(() => props.balances?.totals.slice(1) ?? []);

const breadcrumbs: BreadcrumbItem[] = [
    { title: t('dashboard.title'), href: dashboard().url },
];

const selected = ref<Transaction | null>(null);
const detailOpen = ref(false);
const passcodeOpen = ref(false);

const openTransaction = (transaction: Transaction): void => {
    selected.value = transaction;
    detailOpen.value = true;
};

const toggleBalances = (): void => {
    if (props.balances === null && props.hasPasscode) {
        passcodeOpen.value = true;

        return;
    }

    // Said outright rather than toggled: figures shown for a moment with the
    // passcode are still set to hidden.
    router.post(
        dashboardBalance().url,
        { hidden: props.balances !== null },
        { preserveScroll: true },
    );
};

const viewAll =
    'inline-flex min-h-10 items-center text-sm font-medium text-primary underline-offset-4 hover:underline';
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <template v-if="accountsCount" #actions>
            <button
                type="button"
                class="press -me-2 flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-full hover:bg-current/12 pointer-coarse:size-10"
                :aria-label="
                    t(
                        balances === null
                            ? 'passcode.show_dashboard'
                            : 'passcode.hide_dashboard',
                    )
                "
                data-test="toggle-balances"
                @click="toggleBalances"
            >
                <Eye
                    v-if="balances === null"
                    class="size-5"
                    aria-hidden="true"
                />
                <EyeOff v-else class="size-5" aria-hidden="true" />
            </button>
        </template>

        <template v-if="accountsCount" #field>
            <h2 class="text-sm text-field-muted">
                {{ t('dashboard.total_balance') }}
            </h2>
            <div data-test="balances">
                <div class="flex items-center gap-3">
                    <BigFigure
                        class="flex-1"
                        :amount="balances?.totals[0]?.total ?? null"
                        :currency="
                            balances?.totals[0]?.currency ??
                            accounts[0]?.currency ??
                            'USD'
                        "
                    />
                    <div class="flex shrink-0 gap-2">
                        <Button
                            class="bg-field-foreground/12 text-field-foreground hover:bg-field-foreground/20 max-[379px]:size-9 max-[379px]:px-0 max-[379px]:pointer-coarse:size-10"
                            :aria-label="t('app.report')"
                            data-test="dashboard-report"
                            as-child
                        >
                            <Link :href="report().url">
                                <FileText aria-hidden="true" />
                                <span class="max-[379px]:hidden">{{
                                    t('app.report')
                                }}</span>
                            </Link>
                        </Button>
                        <AddTransactionButton
                            v-if="accounts.length"
                            paired
                            :loading="loading"
                            @click="add()"
                        />
                    </div>
                </div>
                <ul
                    v-if="others.length"
                    class="mt-1 flex flex-wrap gap-x-5.5 gap-y-1 text-base font-medium md:gap-x-6 md:text-lg"
                >
                    <li
                        v-for="{ currency, total } in others"
                        :key="currency.id"
                        class="stat-value"
                    >
                        <bdi>{{ formatCurrency(total, currency) }}</bdi>
                    </li>
                </ul>
            </div>
            <p v-if="balances?.left_out" class="mt-1 text-xs text-field-muted">
                {{
                    t(
                        'dashboard.left_out',
                        { count: balances.left_out },
                        balances.left_out,
                    )
                }}
            </p>
        </template>

        <div class="mx-auto w-full max-w-5xl px-5 pt-5 md:px-7">
            <EmptyState
                v-if="accountsCount === 0"
                :icon="Wallet"
                :title="t('dashboard.no_accounts')"
                :description="t('dashboard.get_started_account')"
            >
                <Button as-child>
                    <Link :href="accountRoutes.index().url">
                        <Plus aria-hidden="true" />
                        {{ t('dashboard.create_account') }}
                    </Link>
                </Button>
            </EmptyState>

            <div v-else class="grid grid-cols-1 gap-6">
                <section>
                    <div class="mb-1.5 flex items-center justify-between">
                        <h2 class="text-base font-semibold">
                            {{ t('app.accounts') }}
                        </h2>
                        <Link
                            :href="accountRoutes.index().url"
                            :class="viewAll"
                        >
                            {{ t('dashboard.view_all') }}
                        </Link>
                    </div>
                    <!-- One row to swipe through on a phone. -->
                    <MotionList
                        v-if="accounts.length"
                        :keys="accounts.map(({ id }) => id)"
                        appear
                        class="no-scrollbar -mx-5 flex snap-x scroll-px-5 gap-3 overflow-x-auto px-5 py-0.5 *:w-36 *:shrink-0 *:snap-start md:mx-0 md:grid md:grid-cols-2 md:overflow-visible md:p-0 md:*:w-auto lg:grid-cols-4"
                    >
                        <AccountTile
                            v-for="account in accounts"
                            :key="account.id"
                            :account="account"
                        />
                    </MotionList>
                    <EmptyState
                        v-else
                        :icon="Archive"
                        :title="t('dashboard.no_active')"
                        :description="t('dashboard.no_active_hint')"
                    />
                </section>

                <div
                    class="grid grid-cols-1 items-start gap-6 lg:gap-9"
                    :class="{ 'lg:grid-cols-5': month }"
                >
                    <MonthSummary
                        v-if="month"
                        class="min-w-0 lg:order-1 lg:col-span-2"
                        :month="month"
                    />
                    <section
                        class="min-w-0"
                        :class="{ 'lg:col-span-3': month }"
                    >
                        <div class="flex items-center justify-between">
                            <h2 class="text-base font-semibold">
                                {{ t('dashboard.recent_transactions') }}
                            </h2>
                            <Link
                                v-if="recentTransactions.length"
                                :href="transactionsIndex().url"
                                :class="viewAll"
                            >
                                {{ t('dashboard.view_all') }}
                            </Link>
                        </div>
                        <TransactionList
                            v-if="recentTransactions.length"
                            :transactions="recentTransactions"
                            @select="openTransaction"
                        />
                        <EmptyState
                            v-else
                            class="mt-2"
                            :icon="Receipt"
                            :title="t('dashboard.no_transactions')"
                            :description="
                                t('dashboard.get_started_transaction')
                            "
                        />
                    </section>
                </div>
            </div>
        </div>

        <TransactionDetailModal
            v-model:is-open="detailOpen"
            :transaction="selected"
        />
        <PasscodeModal v-model:open="passcodeOpen" />
    </AppLayout>
</template>
