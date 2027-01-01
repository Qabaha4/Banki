<script setup lang="ts">
/** The outline of one settings page, without the menu beside it. */
import { Skeleton } from '@/components/ui/skeleton';

defineProps<{
    /** Where the reader is going. */
    path: string;
}>();
</script>

<template>
    <div class="space-y-5">
        <!-- Title and what the page is for -->
        <div class="space-y-2">
            <Skeleton class="h-4 w-40" />
            <Skeleton class="h-3.5 w-full max-w-md" />
        </div>

        <template v-if="path === '/settings/ai'">
            <div class="space-y-2">
                <Skeleton class="h-3.5 w-28" />
                <div class="flex gap-2">
                    <Skeleton class="h-9 min-w-0 flex-1 rounded-lg" />
                    <Skeleton class="h-9 w-12 shrink-0 sm:w-32" />
                </div>
                <Skeleton class="h-3 w-3/4" />
            </div>
            <Skeleton class="mt-8 h-4 w-32" />
            <Skeleton v-for="app in 2" :key="app" class="h-18 rounded-tile" />
        </template>

        <Skeleton
            v-else-if="path === '/settings/appearance'"
            class="h-11 w-full max-w-sm"
        />

        <template v-else-if="path === '/settings/two-factor'">
            <Skeleton class="h-6 w-20" />
            <Skeleton class="h-3.5 w-full max-w-lg" />
            <Skeleton class="h-10 w-36" />
        </template>

        <template v-else>
            <div v-for="field in 3" :key="field" class="space-y-2">
                <Skeleton class="h-3.5 w-28" />
                <Skeleton class="h-10 w-full rounded-lg" />
            </div>
            <Skeleton class="h-10 w-32" />
        </template>
    </div>
</template>
