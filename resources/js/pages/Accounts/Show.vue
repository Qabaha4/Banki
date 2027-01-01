<script setup lang="ts">
import { onDemand } from '@/lib/onDemand';
import Fold from '@/components/Fold.vue';
import AccountMenu from '@/components/AccountMenu.vue';
import AddTransactionButton from '@/components/AddTransactionButton.vue';
import BigFigure from '@/components/BigFigure.vue';
import EmptyState from '@/components/EmptyState.vue';
import LockedNotice from '@/components/LockedNotice.vue';
import TransactionList from '@/components/TransactionList.vue';
import { Button } from '@/components/ui/button';
import { useAccountType } from '@/composables/useAccountType';
import { useCoveredBalance } from '@/composables/useCoveredBalance';
import { useDeleteTransaction } from '@/composables/useDeleteTransaction';
import AppLayout from '@/layouts/AppLayout.vue';
import accountRoutes from '@/routes/accounts';
import { index as transactionsIndex } from '@/routes/transactions';
import type { BreadcrumbItem } from '@/types';
import type { Account, Currency, Transaction } from '@/types/ledger';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Check, Eye, EyeOff, Lock, Receipt } from '@lucide/vue';
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const AccountFormModal = onDemand(
    () => import('@/components/AccountFormModal.vue'),
);
const AccountStatusWindow = onDemand(
    () => import('@/components/AccountStatusWindow.vue'),
);
const TransactionDetailModal = onDemand(
    () => import('@/components/TransactionDetailModal.vue'),
    'isOpen',
);
const TransactionModal = onDemand(
    () => import('@/components/TransactionModal.vue'),
    'isOpen',
);

const PasscodeModal = onDemand(() => import('@/components/PasscodeModal.vue'));

const props = defineProps<{
    account: Account & { transactions?: Transaction[] };
    accounts: Account[];
    currencies: Currency[];
    transactionsMeta?: {
        current_page: number;
        last_page: number;
        total: number;
    };
    locked?: boolean;
    hasPasscode: boolean;
}>();

const { t, te } = useI18n();
const { getAccountTypeStyle } = useAccountType();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: t('accounts.title'), href: accountRoutes.index().url },
    {
        title: props.account.name,
        href: accountRoutes.show(props.account.id).url,
    },
]);

const typeLabel = computed(() =>
    te(`accounts.${props.account.type}`)
        ? t(`accounts.${props.account.type}`)
        : props.account.type,
);

const {
    covered,
    shown: balance,
    asking,
    toggle,
} = useCoveredBalance(() => props.account);

// Only between accounts that can take something new.
const usable = computed(() => props.accounts.filter((one) => one.is_active));

// Rows gathered so far, from page `first` to page `last`. Any other reload,
// such as after saving, starts over.
const rows = ref<Transaction[]>([]);
const first = ref(1);
const last = ref(1);
const loadingPage = ref<number | null>(null);

watch(
    () => props.account.transactions,
    (transactions) => {
        if (loadingPage.value === null) {
            rows.value = transactions ?? [];
            first.value = last.value =
                props.transactionsMeta?.current_page ?? 1;
        }
    },
    { immediate: true },
);

const hasOlder = computed(
    () => last.value < (props.transactionsMeta?.last_page ?? 1),
);

const loadPage = (page: number): void => {
    if (loadingPage.value !== null) {
        return;
    }

    loadingPage.value = page;

    router.reload({
        data: { page },
        only: ['account', 'transactionsMeta'],
        // The address stays put, so a refresh does not open on page 3.
        preserveUrl: true,
        onSuccess: () => {
            const known = new Set(rows.value.map((row) => row.id));
            const loaded = (props.account.transactions ?? []).filter(
                (row) => !known.has(row.id),
            );

            if (page < first.value) {
                rows.value = [...loaded, ...rows.value];
                first.value = page;
            } else {
                rows.value = [...rows.value, ...loaded];
                last.value = page;
            }
        },
        onFinish: () => (loadingPage.value = null),
    });
};

const accountFormOpen = ref(false);
const formOpen = ref(false);
const editing = ref<Transaction | null>(null);
const detailOpen = ref(false);
const selected = ref<Transaction | null>(null);
const { deleting, destroy } = useDeleteTransaction();

const newType = ref('expense');
const newAmount = ref<number>();
const statusOpen = ref(false);

const add = (type: string, amount?: number): void => {
    editing.value = null;
    newType.value = type;
    newAmount.value = amount;
    formOpen.value = true;
};

/** Before it is made inactive: everything in it, ready to go elsewhere. */
const transferAll = (): void => {
    statusOpen.value = false;
    void nextTick(() => add('transfer', Number(props.account.balance)));
};

const openTransaction = (transaction: Transaction): void => {
    selected.value = transaction;
    detailOpen.value = true;
};

const edit = (transaction: Transaction): void => {
    detailOpen.value = false;
    editing.value = transaction;
    void nextTick(() => (formOpen.value = true));
};

// Coming from a transaction's details elsewhere: point the entry out, once it
// is there. On a locked account that is after the passcode.
const highlighted = new URL(usePage().url, 'http://localhost').searchParams.get(
    'highlight',
);

// An entry added here would stay out of sight above an older page. Once the
// form is closed, for more may be added, go back to the newest.
const outdated = ref(false);

watch(
    () => props.transactionsMeta,
    (now, before) => {
        if (
            highlighted &&
            now &&
            before &&
            loadingPage.value === null &&
            now.total > before.total &&
            before.current_page > 1
        ) {
            outdated.value = true;
        }
    },
);

watch([outdated, formOpen], () => {
    if (outdated.value && !formOpen.value) {
        outdated.value = false;
        router.visit(accountRoutes.show(props.account.id).url, {
            replace: true,
        });
    }
});

const pointOut = async (): Promise<void> => {
    await nextTick();
    // After the page has put its own scroll position back.
    requestAnimationFrame(() =>
        document
            .querySelector(
                `[data-transaction-id="${CSS.escape(highlighted ?? '')}"]`,
            )
            ?.scrollIntoView({ block: 'center' }),
    );
};

onMounted(() => {
    if (!highlighted) {
        return;
    }

    if (props.locked) {
        watch(() => props.locked, pointOut, { once: true });
    } else {
        void pointOut();
    }
});
</script>

<template>
    <AppLayout
        :breadcrumbs="breadcrumbs"
        :field-off="!account.is_active && !locked"
    >
        <template v-if="!locked" #actions>
            <button
                type="button"
                class="press flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-full hover:bg-current/12 pointer-coarse:size-10"
                :aria-label="
                    t(
                        covered
                            ? 'accounts.show_balance'
                            : 'passcode.hide_balance',
                    )
                "
                data-test="cover-balance"
                @click="toggle"
            >
                <Eye v-if="covered" class="size-5" aria-hidden="true" />
                <EyeOff v-else class="size-5" aria-hidden="true" />
            </button>
            <AccountMenu
                class="-me-2"
                :account="account"
                @edit="accountFormOpen = true"
                @deactivate="statusOpen = true"
            />
        </template>

        <template v-if="!locked" #field>
            <p class="flex items-center gap-2 text-sm text-field-muted">
                <component
                    :is="getAccountTypeStyle(account.type).icon"
                    class="size-4 shrink-0"
                    aria-hidden="true"
                />
                <span class="truncate">
                    {{ typeLabel }}
                    <template v-if="!account.is_active">
                        ({{ t('accounts.inactive') }})
                    </template>
                </span>
                <Lock
                    v-if="account.is_locked"
                    class="size-3.5 shrink-0"
                    :aria-label="t('accounts.locked')"
                />
            </p>
            <div class="flex items-center gap-3">
                <BigFigure
                    class="flex-1"
                    :amount="balance"
                    :currency="account.currency"
                    data-test="account-balance"
                />
                <AddTransactionButton
                    v-if="account.is_active"
                    @click="add('expense')"
                />
            </div>
            <p
                v-if="account.description"
                dir="auto"
                class="mt-2 text-left text-sm break-words text-field-muted rtl:text-right"
            >
                {{ account.description }}
            </p>
        </template>

        <div class="mx-auto w-full max-w-5xl px-5 pt-5 md:px-7">
            <LockedNotice v-if="locked" />

            <template v-else>
                <Fold>
                    <div
                        v-if="!account.is_active"
                        class="mb-5 grid gap-4 rounded-tile bg-muted p-4 md:grid-cols-[minmax(0,1fr)_auto] md:items-center md:gap-6"
                        data-test="inactive-note"
                    >
                        <p class="text-muted-foreground">
                            {{ t('accounts.inactive_note') }}
                        </p>
                        <Button
                            aria-haspopup="dialog"
                            data-test="make-active"
                            @click="statusOpen = true"
                        >
                            <Check aria-hidden="true" />
                            {{ t('accounts.make_active') }}
                        </Button>
                    </div>
                </Fold>

                <section>
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-semibold">
                            {{ t('transactions.title') }}
                        </h2>
                        <Link
                            v-if="rows.length"
                            :href="
                                transactionsIndex({
                                    query: { account_id: account.id },
                                }).url
                            "
                            class="inline-flex min-h-10 items-center text-sm font-medium text-primary underline-offset-4 hover:underline"
                        >
                            {{ t('accounts.search_and_filter') }}
                        </Link>
                    </div>

                    <Button
                        v-if="first > 1"
                        variant="outline"
                        class="my-3 w-full"
                        :loading="loadingPage === first - 1"
                        :disabled="loadingPage !== null"
                        @click="loadPage(first - 1)"
                    >
                        {{ t('transactions.show_newer') }}
                    </Button>

                    <TransactionList
                        v-if="rows.length"
                        :transactions="rows"
                        :account-id="account.id"
                        :highlighted-id="highlighted"
                        @select="openTransaction"
                    />
                    <EmptyState
                        v-else
                        class="mt-2"
                        :icon="Receipt"
                        :title="t('transactions.no_transactions')"
                        :description="
                            account.is_active
                                ? t('transactions.start_adding')
                                : undefined
                        "
                    />

                    <Button
                        :loading="loadingPage === last + 1"
                        v-if="hasOlder"
                        variant="outline"
                        class="mt-4 w-full"
                        :disabled="loadingPage !== null"
                        @click="loadPage(last + 1)"
                    >
                        {{ t('transactions.show_older') }}
                    </Button>
                </section>
            </template>
        </div>

        <template v-if="!locked">
            <TransactionDetailModal
                v-model:is-open="detailOpen"
                :transaction="selected"
                :account-id="account.id"
                editable
                deletable
                :is-deleting="deleting"
                @edit="edit"
                @delete="destroy($event.id, () => (detailOpen = false))"
            />
            <TransactionModal
                v-model:is-open="formOpen"
                :accounts="usable"
                :transaction="editing"
                :default-account-id="account.id"
                :allow-account-change="false"
                :default-type="newType"
                :default-amount="newAmount"
            />
            <AccountStatusWindow
                v-model:open="statusOpen"
                :account="account"
                :has-passcode="hasPasscode"
                :covered="covered"
                :can-transfer="usable.length > 1"
                @transfer="transferAll"
            />
            <AccountFormModal
                v-model:open="accountFormOpen"
                :account="account"
                :currencies="currencies"
                :has-passcode="hasPasscode"
            />
        </template>
        <PasscodeModal v-if="asking" v-model:open="asking" />
    </AppLayout>
</template>
