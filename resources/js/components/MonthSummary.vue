<script setup lang="ts">
/** What came in and went out this month, each currency on its own. */
import { useFormatting } from '@/composables/useFormatting';
import type { Month } from '@/types/ledger';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{ month: Month }>();

const { t } = useI18n();
const { currencyName, currentLocale, formatCurrency } = useFormatting();

const name = computed(() =>
    new Date(`${props.month.started}T12:00:00`).toLocaleDateString(
        currentLocale.value,
        { month: 'long' },
    ),
);

const share = (part: number, other: number): string =>
    `${(part / Math.max(part, other, 1e-9)) * 100}%`;
</script>

<template>
    <section>
        <h2 class="flex min-h-10 items-center text-base font-semibold">
            {{ name }}
        </h2>
        <p v-if="!month.totals.length" class="text-muted-foreground">
            {{ t('dashboard.nothing_this_month') }}
        </p>
        <ul v-else class="grid gap-5">
            <li
                v-for="{ currency, income, expenses } in month.totals"
                :key="currency.id"
            >
                <h3
                    v-if="month.totals.length > 1"
                    class="mb-1.5 truncate text-[0.8125rem] text-muted-foreground"
                >
                    {{ currencyName(currency) }}
                </h3>
                <dl class="grid gap-2.5">
                    <div
                        v-for="side in [
                            {
                                label: t('dashboard.money_in'),
                                value: income,
                                width: share(income, expenses),
                                text: 'text-[var(--income)]',
                                bar: 'bg-[var(--income)]',
                                hue: 'hue-green',
                            },
                            {
                                label: t('dashboard.money_out'),
                                value: expenses,
                                width: share(expenses, income),
                                text: 'text-[var(--expense)]',
                                bar: 'bg-[var(--expense)]',
                                hue: 'hue-rose',
                            },
                        ]"
                        :key="side.label"
                        class="grid grid-cols-[1fr_auto] gap-y-1.5"
                    >
                        <dt class="font-medium">{{ side.label }}</dt>
                        <dd class="stat-value font-semibold" :class="side.text">
                            <bdi>{{
                                formatCurrency(side.value, currency)
                            }}</bdi>
                        </dd>
                        <dd
                            class="col-span-2 h-2 overflow-hidden rounded-full bg-tint"
                            :class="side.hue"
                            aria-hidden="true"
                        >
                            <div
                                class="bar-grow h-full rounded-full"
                                :class="side.bar"
                                :style="{ width: side.width }"
                            ></div>
                        </dd>
                    </div>
                </dl>
            </li>
        </ul>
    </section>
</template>
