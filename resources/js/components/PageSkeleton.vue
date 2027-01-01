<script setup lang="ts">
/**
 * The outline of a page that is on its way. Each one takes the columns of its
 * page, so nothing jumps when the page arrives.
 */
import SettingsSkeleton from '@/components/SettingsSkeleton.vue';
import SkeletonRows from '@/components/SkeletonRows.vue';
import { Skeleton } from '@/components/ui/skeleton';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    /** Where the reader is going. */
    path: string;
}>();

const { t } = useI18n();

const kind = computed(() => {
    const { path } = props;

    if (path.startsWith('/settings')) {
        return 'settings';
    }

    if (/^\/accounts\/[^/]+\/report$/.test(path)) {
        return 'account-report';
    }

    if (/^\/accounts\/[^/]+$/.test(path)) {
        return 'account';
    }

    return path.slice(1);
});
</script>

<template>
    <div
        role="status"
        class="mx-auto w-full max-w-5xl animate-in duration-200 fade-in md:px-7"
        data-test="page-skeleton"
    >
        <span class="sr-only">{{ t('common.loading') }}</span>

        <div aria-hidden="true">
            <!-- The colour field of the dashboard and of one account -->
            <div
                v-if="kind === 'dashboard' || kind === 'account'"
                class="-mt-px rounded-b-field bg-field px-5 pt-1 pb-5 *:*:bg-field-foreground/20 md:px-6"
            >
                <div><Skeleton class="h-3.5 w-24" /></div>
                <div class="mt-3 flex items-center gap-2 *:shrink-0">
                    <Skeleton class="h-8 w-40 max-w-[40%]" />
                    <span class="flex-1 bg-transparent!"></span>
                    <Skeleton
                        v-if="kind === 'dashboard'"
                        class="h-9 w-24 max-[379px]:w-9"
                    />
                    <Skeleton class="h-9 w-24 md:w-36" />
                </div>
                <div class="mt-2"><Skeleton class="h-3 w-52" /></div>
            </div>

            <div
                v-if="kind === 'dashboard'"
                class="space-y-6 px-5 pt-5 md:px-0"
            >
                <div>
                    <Skeleton class="mb-3 h-4 w-24" />
                    <div
                        class="-mx-5 flex gap-3 overflow-hidden px-5 *:h-31 *:w-36 *:shrink-0 *:rounded-tile md:mx-0 md:grid md:grid-cols-2 md:px-0 md:*:w-auto lg:grid-cols-4"
                    >
                        <Skeleton v-for="tile in 4" :key="tile" />
                    </div>
                </div>
                <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-5">
                    <div class="space-y-3 lg:order-1 lg:col-span-2">
                        <Skeleton class="h-4 w-24" />
                        <template v-for="bar in 2" :key="bar">
                            <div class="flex justify-between">
                                <Skeleton class="h-3.5 w-20" />
                                <Skeleton class="h-3.5 w-16" />
                            </div>
                            <Skeleton class="h-2 w-full" />
                        </template>
                    </div>
                    <div class="min-w-0 lg:col-span-3">
                        <Skeleton class="mb-2 h-4 w-40" />
                        <SkeletonRows :count="4" />
                    </div>
                </div>
            </div>

            <div v-else-if="kind === 'account'" class="px-5 pt-5 md:px-0">
                <div class="mb-4 flex items-center justify-between">
                    <Skeleton class="h-4 w-28" />
                    <Skeleton class="h-3.5 w-28" />
                </div>
                <SkeletonRows :count="6" />
            </div>

            <div
                v-else-if="kind === 'settings'"
                class="px-5 pt-2 md:px-0 lg:grid lg:grid-cols-[13rem_minmax(0,1fr)] lg:gap-9"
            >
                <div
                    class="-mx-5 flex gap-1.5 overflow-hidden px-5 py-0.5 *:h-9 *:w-28 *:shrink-0 max-lg:mb-5 lg:mx-0 lg:flex-col lg:px-0 lg:*:w-full lg:*:rounded-lg pointer-coarse:*:h-10"
                >
                    <Skeleton v-for="item in 6" :key="item" />
                </div>
                <SettingsSkeleton :path="path" class="min-w-0" />
            </div>

            <div
                v-else-if="kind === 'account-report'"
                class="space-y-4 px-5 pt-2 md:px-0"
            >
                <div class="grid grid-cols-2 items-end gap-3 sm:flex">
                    <div
                        v-for="date in 2"
                        :key="date"
                        class="space-y-2 sm:w-44"
                    >
                        <Skeleton class="h-3.5 w-20" />
                        <Skeleton class="h-9 w-full rounded-lg" />
                    </div>
                    <Skeleton class="h-9 sm:w-24" />
                    <Skeleton class="h-9 sm:w-24" />
                </div>
                <div
                    class="grid grid-cols-2 gap-x-3 gap-y-4 rounded-tile bg-muted p-3.5 sm:grid-cols-3"
                >
                    <div v-for="figure in 6" :key="figure" class="space-y-2">
                        <Skeleton class="h-3 w-24 max-w-full" />
                        <Skeleton class="h-4 w-20 max-w-full" />
                    </div>
                </div>
                <div>
                    <div
                        v-for="row in 5"
                        :key="row"
                        class="flex min-h-12 items-center justify-between gap-3 border-b border-border"
                    >
                        <Skeleton class="h-3.5 w-20" />
                        <Skeleton class="h-3.5 w-32" />
                        <Skeleton class="h-3.5 w-16" />
                    </div>
                </div>
            </div>

            <div
                v-else-if="kind === 'report'"
                class="space-y-5 px-5 pt-2 md:px-0"
            >
                <div>
                    <Skeleton class="mb-3 h-4 w-24" />
                    <div class="space-y-2 rounded-tile bg-muted p-3.5">
                        <Skeleton class="h-3.5 w-20" />
                        <Skeleton class="h-5 w-32" />
                        <Skeleton class="h-3.5 w-24" />
                    </div>
                </div>
                <div>
                    <Skeleton class="mb-2 h-4 w-56 max-w-full" />
                    <SkeletonRows :count="6" />
                </div>
            </div>

            <!-- The lists: accounts, transactions and activity -->
            <div v-else class="space-y-4 px-5 pt-2 md:px-0">
                <div
                    v-if="kind === 'activity'"
                    class="grid grid-cols-2 gap-1 rounded-full bg-muted p-1 sm:max-w-sm"
                >
                    <Skeleton class="h-9 pointer-coarse:h-10" />
                    <span class="h-9 pointer-coarse:h-10"></span>
                </div>
                <div class="flex gap-2">
                    <Skeleton class="h-9 flex-1 pointer-coarse:h-10" />
                    <Skeleton
                        class="size-9 shrink-0 sm:w-24 pointer-coarse:size-10 pointer-coarse:sm:w-24"
                    />
                </div>
                <div
                    v-if="kind === 'transactions'"
                    class="grid grid-cols-3 gap-3 rounded-tile bg-muted p-3.5"
                >
                    <div v-for="figure in 3" :key="figure" class="space-y-2">
                        <Skeleton class="h-3 w-16 max-w-full" />
                        <Skeleton class="h-4 w-20 max-w-full" />
                    </div>
                </div>
                <div>
                    <Skeleton
                        v-if="kind !== 'accounts'"
                        class="mb-2 h-3.5 w-16"
                    />
                    <SkeletonRows :count="6" />
                </div>
            </div>
        </div>
    </div>
</template>
