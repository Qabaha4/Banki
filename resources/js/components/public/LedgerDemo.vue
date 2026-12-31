<script setup lang="ts">
/**
 * Interactive sample ledger on the landing page. Nothing here touches the
 * server. Amounts are held in minor units (cents, fils) to avoid float drift.
 */
import { Eye, EyeOff } from '@lucide/vue';
import {
    TransitionPresets,
    usePreferredReducedMotion,
    useTransition,
} from '@vueuse/core';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';

type AccountKey = 'checking' | 'savings' | 'dinar';
type Kind = 'in' | 'out' | 'move';
type EntryKey = 'salary' | 'rent' | 'move' | 'exchange' | 'groceries';

interface Entry {
    id: number;
    key: EntryKey;
    kind: Kind;
    from: AccountKey;
    to?: AccountKey;
    amount: number;
}

interface Movement {
    key: EntryKey;
    kind: Kind;
    from: AccountKey;
    to?: AccountKey;
    amount: number;
    received?: number;
}

const { t } = useI18n();

const accounts: { key: AccountKey; currency: 'USD' | 'JOD' }[] = [
    { key: 'checking', currency: 'USD' },
    { key: 'savings', currency: 'USD' },
    { key: 'dinar', currency: 'JOD' },
];

const movements: { label: string; movement: Movement }[] = [
    {
        label: 'add_salary',
        movement: {
            key: 'salary',
            kind: 'in',
            from: 'checking',
            amount: 320000,
        },
    },
    {
        label: 'pay_rent',
        movement: { key: 'rent', kind: 'out', from: 'checking', amount: 95000 },
    },
    {
        label: 'move_to_savings',
        movement: {
            key: 'move',
            kind: 'move',
            from: 'checking',
            to: 'savings',
            amount: 50000,
        },
    },
    {
        label: 'exchange_to_dinars',
        movement: {
            key: 'exchange',
            kind: 'move',
            from: 'checking',
            to: 'dinar',
            amount: 20000,
            received: 141800,
        },
    },
];

const openingBalances = (): Record<AccountKey, number> => ({
    checking: 248000,
    savings: 610000,
    dinar: 1450000,
});

const openingEntries = (): Entry[] => [
    { id: 3, key: 'groceries', kind: 'out', from: 'checking', amount: 6420 },
    {
        id: 2,
        key: 'move',
        kind: 'move',
        from: 'checking',
        to: 'savings',
        amount: 40000,
    },
];

const balances = ref(openingBalances());
const entries = ref(openingEntries());
const hidden = ref(false);
const announcement = ref('');
let nextId = 4;

const formatMoney = (minor: number, currency: 'USD' | 'JOD'): string => {
    const digits = currency === 'JOD' ? 3 : 2;

    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency,
    }).format(minor / 10 ** digits);
};

// Figures count to their new value instead of jumping.
const reducedMotion = usePreferredReducedMotion();

const counting = (key: AccountKey) =>
    useTransition(() => balances.value[key], {
        duration: 500,
        easing: TransitionPresets.easeOutCubic,
        disabled: computed(() => reducedMotion.value === 'reduce'),
    });

const shown = {
    checking: counting('checking'),
    savings: counting('savings'),
    dinar: counting('dinar'),
};

const currencyOf = (key: AccountKey) =>
    accounts.find((account) => account.key === key)!.currency;

const entryAmount = (entry: Entry): string => {
    const sign = { in: '+', out: '−', move: '' }[entry.kind];

    return sign + formatMoney(entry.amount, currencyOf(entry.from));
};

const entryDetail = (entry: Entry): string =>
    entry.to
        ? t('public.demo.from_to', {
              from: t(`public.demo.${entry.from}`),
              to: t(`public.demo.${entry.to}`),
          })
        : t(`public.demo.${entry.from}`);

const canApply = (movement: Movement): boolean =>
    movement.kind === 'in' || balances.value[movement.from] >= movement.amount;

const apply = (movement: Movement): void => {
    if (!canApply(movement)) {
        return;
    }

    const { from, to, amount, received, kind, key } = movement;

    balances.value[from] += kind === 'in' ? amount : -amount;

    if (to) {
        balances.value[to] += received ?? amount;
    }

    entries.value = [
        { id: nextId++, key, kind, from, to, amount },
        ...entries.value,
    ].slice(0, 2);

    announcement.value = [from, to]
        .filter((account): account is AccountKey => !!account)
        .map((account) =>
            t('public.demo.balance_now', {
                account: t(`public.demo.${account}`),
                amount: hidden.value
                    ? t('public.demo.hidden')
                    : formatMoney(balances.value[account], currencyOf(account)),
            }),
        )
        .join(' ');
};

const startOver = (): void => {
    balances.value = openingBalances();
    entries.value = openingEntries();
    announcement.value = '';
};

const toggleLabel = computed(() =>
    t(hidden.value ? 'public.demo.show' : 'public.demo.hide'),
);
</script>

<template>
    <section
        class="rounded-2xl border border-border bg-card p-4 shadow-soft sm:p-5"
        aria-labelledby="ledger-demo-title"
        data-test="ledger-demo"
    >
        <div class="flex items-center justify-between gap-2">
            <h2 id="ledger-demo-title" class="text-sm font-medium">
                {{ t('public.demo.title') }}
            </h2>
            <button
                type="button"
                class="pub-btn pub-btn-quiet -me-2 size-10 shrink-0 px-0"
                :aria-label="toggleLabel"
                :aria-pressed="hidden"
                data-test="demo-hide"
                @click="hidden = !hidden"
            >
                <Eye v-if="hidden" class="size-4" aria-hidden="true" />
                <EyeOff v-else class="size-4" aria-hidden="true" />
            </button>
        </div>

        <dl class="divide-y divide-border">
            <div
                v-for="account in accounts"
                :key="account.key"
                class="flex items-baseline justify-between gap-3 py-2 sm:py-2.5"
            >
                <dt class="text-sm text-muted-foreground">
                    {{ t(`public.demo.${account.key}`) }}
                </dt>
                <dd
                    class="text-[0.9375rem] font-medium tabular-nums"
                    :data-test="`demo-balance-${account.key}`"
                >
                    <bdi dir="ltr">
                        {{
                            hidden
                                ? '••••••'
                                : formatMoney(
                                      Math.round(shown[account.key].value),
                                      account.currency,
                                  )
                        }}
                    </bdi>
                </dd>
            </div>
        </dl>

        <div class="mt-2 grid grid-cols-2 gap-2">
            <button
                v-for="{ label, movement } in movements"
                :key="label"
                type="button"
                class="pub-btn pub-btn-secondary px-2 text-[0.8125rem]"
                :disabled="!canApply(movement)"
                :data-test="`demo-${movement.key}`"
                @click="apply(movement)"
            >
                {{ t(`public.demo.${label}`) }}
            </button>
        </div>

        <TransitionGroup
            tag="ul"
            name="pub-row"
            class="relative mt-4 overflow-hidden rounded-xl bg-muted px-3"
        >
            <li
                v-for="entry in entries"
                :key="entry.id"
                class="flex items-center justify-between gap-3 py-2 max-sm:[&:nth-child(n+2)]:hidden"
                data-test="demo-entry"
            >
                <span class="min-w-0">
                    <span class="block text-[0.8125rem] font-medium">
                        {{ t(`public.demo.${entry.key}`) }}
                    </span>
                    <span class="block text-xs text-muted-foreground">
                        {{ entryDetail(entry) }}
                    </span>
                </span>
                <bdi
                    dir="ltr"
                    class="shrink-0 text-[0.8125rem] font-medium tabular-nums"
                    :class="{
                        'text-primary': entry.kind === 'in',
                        'text-destructive': entry.kind === 'out',
                    }"
                >
                    {{ hidden ? '••••' : entryAmount(entry) }}
                </bdi>
            </li>
        </TransitionGroup>

        <div class="mt-2 flex items-center justify-between gap-2">
            <p class="text-xs text-muted-foreground">
                {{ t('public.demo.note') }}
            </p>
            <button
                type="button"
                class="pub-btn pub-btn-quiet -me-2 shrink-0 px-2 text-xs"
                @click="startOver"
            >
                {{ t('public.demo.reset') }}
            </button>
        </div>

        <p class="sr-only" aria-live="polite">{{ announcement }}</p>
    </section>
</template>
