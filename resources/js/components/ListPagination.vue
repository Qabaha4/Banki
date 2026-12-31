<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { useI18n } from 'vue-i18n';

defineProps<{
    current: number;
    last: number;
}>();

defineEmits<{ go: [page: number] }>();

const { t } = useI18n();
</script>

<template>
    <nav
        v-if="last > 1"
        class="flex items-center justify-between gap-2"
        :aria-label="t('common.pages')"
    >
        <Button
            variant="outline"
            :disabled="current <= 1"
            @click="$emit('go', current - 1)"
        >
            <ChevronLeft aria-hidden="true" />
            {{ t('common.previous') }}
        </Button>
        <p class="text-sm text-muted-foreground" aria-live="polite">
            {{ t('common.page_of', { page: current, last }) }}
        </p>
        <Button
            variant="outline"
            :disabled="current >= last"
            @click="$emit('go', current + 1)"
        >
            {{ t('common.next') }}
            <ChevronRight aria-hidden="true" />
        </Button>
    </nav>
</template>
