<script setup lang="ts">
/** The rows of a list that is on its way: a mark, two lines and a figure. */
import { Skeleton } from '@/components/ui/skeleton';

defineProps<{
    count: number;
}>();
</script>

<template>
    <div>
        <div
            v-for="row in count"
            :key="row"
            class="flex min-h-14 items-center gap-3"
        >
            <Skeleton class="size-9 shrink-0" />
            <div class="min-w-0 flex-1 space-y-2">
                <Skeleton class="h-3.5 w-32 max-w-full" />
                <Skeleton class="h-3 w-20 max-w-full" />
            </div>
            <Skeleton class="h-3.5 w-16 shrink-0" />
        </div>
    </div>
</template>
