<script setup lang="ts">
import SlidingHighlight from '@/components/SlidingHighlight.vue';
import { useI18n } from 'vue-i18n';
import { useAppearance } from '@/composables/useAppearance';
import { Monitor, Moon, Sun } from '@lucide/vue';

defineProps<{
    /** Symbols only, for beside a label. */
    compact?: boolean;
}>();

const { t } = useI18n();
const { appearance, updateAppearance } = useAppearance();

const tabs = [
    { value: 'light', Icon: Sun, label: t('appearance.light') },
    { value: 'dark', Icon: Moon, label: t('appearance.dark') },
    { value: 'system', Icon: Monitor, label: t('appearance.system') },
] as const;
</script>

<template>
    <div
        class="relative isolate grid grid-cols-3 gap-1 rounded-full bg-muted p-1"
        role="group"
    >
        <SlidingHighlight
            class="rounded-full bg-card shadow-soft"
            :current="appearance"
        />
        <button
            v-for="{ value, Icon, label } in tabs"
            :key="value"
            type="button"
            :aria-label="compact ? label : undefined"
            :aria-pressed="appearance === value"
            :data-current="appearance === value"
            @click="updateAppearance(value)"
            :class="[
                'press flex min-h-10 cursor-pointer items-center justify-center gap-2 rounded-full text-sm font-medium',
                compact ? 'w-11' : 'px-2',
                appearance === value
                    ? 'text-foreground'
                    : 'text-muted-foreground hover:text-foreground',
            ]"
        >
            <component :is="Icon" class="size-4" aria-hidden="true" />
            <template v-if="!compact">{{ label }}</template>
        </button>
    </div>
</template>
