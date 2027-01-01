<script setup lang="ts">
/** The figure a page is about, as large as fits on one line. */
import { useFormatting } from '@/composables/useFormatting';
import type { Currency } from '@/types/ledger';
import { computed } from 'vue';

const props = defineProps<{
    amount: number | string | null;
    currency: Currency | string;
}>();

// The width of a digit against its height. Signs and commas are narrower.
const DIGIT = 0.54;

const { formatCurrency } = useFormatting();

const text = computed(() => formatCurrency(props.amount, props.currency));

const fit = computed(() => {
    // Arabic adds two invisible marks around the figure.
    const length = text.value.replace(/[\u2066\u2069]/g, '').length;

    return `${(100 / (length * DIGIT)).toFixed(2)}cqi`;
});
</script>

<template>
    <div class="@container min-w-0">
        <!-- Another figure settles in where the last one was. -->
        <p
            :key="text"
            class="settle text-[clamp(1.125rem,var(--fit),2rem)] leading-tight font-semibold tracking-[-0.025em] break-words tabular-nums md:text-[clamp(1.125rem,var(--fit),2.25rem)]"
            :style="{ '--fit': fit }"
        >
            <bdi>{{ text }}</bdi>
        </p>
    </div>
</template>
