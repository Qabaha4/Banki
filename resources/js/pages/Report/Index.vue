<script setup lang="ts">
import AccountRow from '@/components/AccountRow.vue';
import BalanceCards from '@/components/BalanceCards.vue';
import EmptyState from '@/components/EmptyState.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { index as accountsIndex, report } from '@/routes/accounts';
import type { BreadcrumbItem } from '@/types';
import type { Account, Balances } from '@/types/ledger';
import { Link } from '@inertiajs/vue3';
import { Plus, Wallet } from '@lucide/vue';
import { useI18n } from 'vue-i18n';

defineProps<{
    accounts: Account[];
    balances: Balances;
}>();

const { t } = useI18n();

const breadcrumbs: BreadcrumbItem[] = [
    { title: t('app.report'), href: '/report' },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto w-full max-w-5xl px-5 pt-2 md:px-7">
            <div class="space-y-5">
                <EmptyState
                    v-if="accounts.length === 0"
                    :icon="Wallet"
                    :title="t('dashboard.no_accounts')"
                    :description="t('dashboard.get_started_account')"
                >
                    <Button as-child>
                        <Link :href="accountsIndex().url">
                            <Plus aria-hidden="true" />
                            {{ t('dashboard.create_account') }}
                        </Link>
                    </Button>
                </EmptyState>

                <template v-else>
                    <section>
                        <h2 class="mb-2 text-base font-semibold">
                            {{ t('dashboard.balances') }}
                        </h2>
                        <BalanceCards :balances="balances" />
                    </section>

                    <section>
                        <h2 class="text-base font-semibold">
                            {{ t('report.choose_account') }}
                        </h2>
                        <div class="-mx-2.5 mt-1">
                            <AccountRow
                                v-for="account in accounts"
                                :key="account.id"
                                :account="account"
                                :href="report(account.id).url"
                            />
                        </div>
                    </section>
                </template>
            </div>
        </div>
    </AppLayout>
</template>
