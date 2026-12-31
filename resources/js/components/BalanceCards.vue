<script setup lang="ts">
/** What the accounts hold, one card for each currency. */
import { useFormatting } from '@/composables/useFormatting';
import type { Balances } from '@/types/ledger';
import { useI18n } from 'vue-i18n';

defineProps<{
    balances: Balances;
}>();

const { t } = useI18n();
const { currencyName, formatCurrency } = useFormatting();
</script>

<template>
    <div>
        <!-- Several currencies: one row to swipe through on a phone. -->
        <ul
            v-if="balances.totals.length"
            class="no-scrollbar -mx-5 flex snap-x snap-mandatory scroll-px-5 gap-3 overflow-x-auto px-5 md:mx-0 md:grid md:grid-cols-[repeat(auto-fit,minmax(14rem,1fr))] md:overflow-visible md:px-0"
        >
            <li
                v-for="{ currency, total, accounts } in balances.totals"
                :key="currency.id"
                class="min-w-0 shrink-0 snap-start rounded-tile bg-muted p-3.5"
                :class="
                    balances.totals.length > 1
                        ? 'max-md:w-[78%]'
                        : 'max-md:w-full'
                "
            >
                <p class="truncate text-sm text-muted-foreground">
                    {{ currencyName(currency) }}
                </p>
                <p
                    class="stat-value mt-1 truncate text-lg font-semibold"
                    :class="{ 'text-destructive': total < 0 }"
                >
                    <bdi>{{ formatCurrency(total, currency) }}</bdi>
                </p>
                <p class="mt-2 text-sm text-muted-foreground">
                    {{
                        t(
                            'dashboard.accounts_count',
                            { count: accounts },
                            accounts,
                        )
                    }}
                </p>
            </li>
        </ul>

        <p
            v-if="balances.left_out"
            class="mt-2 px-1 text-sm text-muted-foreground"
        >
            {{
                t(
                    'dashboard.left_out',
                    { count: balances.left_out },
                    balances.left_out,
                )
            }}
        </p>
    </div>
</template>
