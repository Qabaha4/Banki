<script setup lang="ts">
/** The outline of a page that is on its way. */
import { Skeleton } from '@/components/ui/skeleton';
import { hasField } from '@/lib/hasField';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    /** Where the reader is going. */
    path: string;
}>();

const { t } = useI18n();

const withField = computed(() => hasField(props.path));
const isForm = computed(() => props.path.startsWith('/settings'));
</script>

<template>
    <div
        role="status"
        class="mx-auto w-full max-w-5xl animate-in duration-200 fade-in md:px-7"
        data-test="page-skeleton"
    >
        <span class="sr-only">{{ t('common.loading') }}</span>

        <div
            v-if="withField"
            class="-mt-px rounded-b-field bg-field px-5 pt-1 pb-5 md:px-6"
            aria-hidden="true"
        >
            <Skeleton class="h-4 w-24 bg-field-foreground/20" />
            <div class="mt-2 flex items-center justify-between gap-3">
                <Skeleton class="h-8 w-36 bg-field-foreground/20" />
                <Skeleton class="h-9 w-32 bg-field-foreground/20" />
            </div>
        </div>

        <div
            v-if="isForm"
            class="space-y-6 px-5 pt-3 md:px-0"
            aria-hidden="true"
        >
            <Skeleton class="h-10 w-full" />
            <div v-for="field in 3" :key="field" class="space-y-2">
                <Skeleton class="h-4 w-28" />
                <Skeleton class="h-10 w-full rounded-lg" />
            </div>
            <Skeleton class="h-10 w-32" />
        </div>

        <div v-else class="px-5 pt-3 md:px-0" aria-hidden="true">
            <div v-if="!withField" class="mb-4 flex gap-2">
                <Skeleton class="h-10 flex-1" />
                <Skeleton class="size-10" />
            </div>
            <div
                v-for="row in 6"
                :key="row"
                class="flex min-h-14 items-center gap-3"
            >
                <Skeleton class="size-9 shrink-0" />
                <div class="min-w-0 flex-1 space-y-2">
                    <Skeleton class="h-4 w-2/3" />
                    <Skeleton class="h-3 w-1/3" />
                </div>
                <Skeleton class="h-4 w-16 shrink-0" />
            </div>
        </div>
    </div>
</template>
