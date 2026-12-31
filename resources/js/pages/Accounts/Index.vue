<script setup lang="ts">
import AccountRow from '@/components/AccountRow.vue';
import EmptyState from '@/components/EmptyState.vue';
import Fold from '@/components/Fold.vue';
import MotionList from '@/components/MotionList.vue';
import ListToolbar from '@/components/ListToolbar.vue';
import { Button } from '@/components/ui/button';
import { useFormatting } from '@/composables/useFormatting';
import { useListFilters } from '@/composables/useListFilters';
import { onDemand } from '@/lib/onDemand';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import accountRoutes from '@/routes/accounts';
import type { BreadcrumbItem } from '@/types';
import type { Account, Currency } from '@/types/ledger';
import { ChevronDown, Plus, SearchX, Wallet } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const AccountFormModal = onDemand(
    () => import('@/components/AccountFormModal.vue'),
);

const props = defineProps<{
    accounts: Account[];
    currencies: Currency[];
    filters?: Record<string, string>;
    hasPasscode: boolean;
}>();

const { t } = useI18n();
const { currencyName } = useFormatting();

const breadcrumbs: BreadcrumbItem[] = [
    { title: t('dashboard.title'), href: dashboard().url },
    { title: t('accounts.title'), href: accountRoutes.index().url },
];

const { values, applied, loading, visit, remove, discard, reset } =
    useListFilters(
        accountRoutes.index().url,
        {
            search: '',
            type: 'all',
            currency_id: 'all',
            sort_by: 'transacted_desc',
        },
        () => props.filters,
        ['accounts'],
    );

const types = computed(() => [
    { value: 'all', label: t('accounts.all_types') },
    ...['checking', 'savings', 'credit', 'investment', 'cash', 'other'].map(
        (type) => ({ value: type, label: t(`accounts.${type}`) }),
    ),
]);

const currencyOptions = computed(() => [
    { value: 'all', label: t('accounts.all_currencies') },
    ...props.currencies.map((currency) => ({
        value: String(currency.id),
        label: `${currencyName(currency)} (${currency.code})`,
    })),
]);

const orders = computed(() =>
    [
        'transacted_desc',
        'name_asc',
        'name_desc',
        'balance_desc',
        'balance_asc',
        'created_desc',
        'created_asc',
    ].map((order) => ({ value: order, label: t(`accounts.sort_${order}`) })),
);

const chips = computed(() => {
    const choices = [
        { key: 'type', options: types.value },
        { key: 'currency_id', options: currencyOptions.value },
    ] as const;

    return choices
        .filter(({ key }) => applied.value[key] !== 'all')
        .map(({ key, options }) => ({
            label:
                options.find((option) => option.value === applied.value[key])
                    ?.label ?? applied.value[key],
            keys: [key as string],
        }));
});

const isFiltered = computed(
    () => chips.value.length > 0 || applied.value.search !== '',
);

const active = computed(() => props.accounts.filter((one) => one.is_active));
const inactive = computed(() => props.accounts.filter((one) => !one.is_active));

const unfolded = ref(false);
// Folded away, unless that would hide what was searched for or all there is.
const showsInactive = computed(
    () => unfolded.value || isFiltered.value || active.value.length === 0,
);

const creating = ref(false);
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <template #actions>
            <Button
                class="max-sm:size-9 max-sm:px-0 max-sm:pointer-coarse:size-10"
                :aria-label="t('accounts.create_account')"
                data-test="create-account"
                @click="creating = true"
            >
                <Plus aria-hidden="true" />
                <span class="max-sm:hidden">
                    {{ t('accounts.create_account') }}
                </span>
            </Button>
        </template>

        <div class="mx-auto w-full max-w-5xl px-5 pt-2 md:px-7">
            <div class="space-y-3">
                <ListToolbar
                    v-model:search="values.search"
                    :placeholder="t('accounts.search_short')"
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
                            v-model="values.type"
                            :label="t('accounts.type_label')"
                            :options="types"
                        />
                        <component
                            :is="FilterSelect"
                            v-model="values.currency_id"
                            :label="t('accounts.currency')"
                            :options="currencyOptions"
                        />
                        <component
                            :is="FilterSelect"
                            v-model="values.sort_by"
                            :label="t('accounts.sort_by')"
                            :options="orders"
                        />
                    </template>
                </ListToolbar>

                <div v-if="accounts.length">
                    <MotionList
                        class="-mx-2.5"
                        :keys="active.map(({ id }) => id)"
                        appear
                    >
                        <AccountRow
                            v-for="account in active"
                            :key="account.id"
                            :account="account"
                            :href="accountRoutes.show(account.id).url"
                        />
                    </MotionList>

                    <section
                        v-if="inactive.length"
                        :class="{
                            'mt-3 border-t border-border': active.length,
                        }"
                        data-test="inactive-accounts"
                    >
                        <h2>
                            <button
                                type="button"
                                class="flex min-h-11 w-full cursor-pointer items-center gap-2.5 rounded-lg text-start font-semibold text-muted-foreground transition-colors duration-200 hover:text-foreground"
                                :aria-expanded="showsInactive"
                                @click="unfolded = !showsInactive"
                            >
                                <ChevronDown
                                    class="size-4.5 transition-[rotate] duration-200"
                                    :class="{
                                        '-rotate-90 rtl:rotate-90':
                                            !showsInactive,
                                    }"
                                    aria-hidden="true"
                                />
                                {{ t('accounts.inactive') }}
                                <span class="ms-auto font-medium">
                                    {{ inactive.length }}
                                </span>
                            </button>
                        </h2>
                        <Fold>
                            <div v-if="showsInactive" class="-mx-2.5">
                                <AccountRow
                                    v-for="account in inactive"
                                    :key="account.id"
                                    :account="account"
                                    :href="accountRoutes.show(account.id).url"
                                />
                            </div>
                        </Fold>
                    </section>
                </div>
                <EmptyState
                    v-else-if="isFiltered"
                    :icon="SearchX"
                    :title="t('accounts.no_accounts_found')"
                    :description="t('accounts.no_accounts_filtered')"
                >
                    <Button variant="outline" @click="reset">
                        {{ t('common.clear_all') }}
                    </Button>
                </EmptyState>
                <EmptyState
                    v-else
                    :icon="Wallet"
                    :title="t('dashboard.no_accounts')"
                    :description="t('dashboard.get_started_account')"
                >
                    <Button @click="creating = true">
                        <Plus aria-hidden="true" />
                        {{ t('accounts.create_account') }}
                    </Button>
                </EmptyState>
            </div>
        </div>

        <AccountFormModal
            v-model:open="creating"
            :currencies="currencies"
            :has-passcode="hasPasscode"
        />
    </AppLayout>
</template>
