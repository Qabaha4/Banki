<script setup lang="ts">
import { useIdleRelock } from '@/composables/useIdleRelock';
import AppContent from '@/components/AppContent.vue';
import AppHeader from '@/components/AppHeader.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import BottomBar from '@/components/BottomBar.vue';
import PageSkeleton from '@/components/PageSkeleton.vue';
import Toast from '@/components/Toast.vue';
import QuickAdd from '@/components/QuickAdd.vue';
import { usePinnedField } from '@/composables/usePinnedField';
import { usePageLoading } from '@/composables/usePageLoading';
import { hasField } from '@/lib/hasField';
import type { BreadcrumbItemType } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed, useTemplateRef } from 'vue';
import { useI18n } from 'vue-i18n';

interface Props {
    breadcrumbs?: BreadcrumbItemType[];
    fieldOff?: boolean;
}

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const { t } = useI18n();
const loadingPath = usePageLoading();

// Between two settings pages the menu stays, and only the page beside it is
// outlined: the settings layout does that itself.
const page = usePage();
const coveringPath = computed(() =>
    loadingPath.value?.startsWith('/settings') &&
    page.url.startsWith('/settings')
        ? null
        : loadingPath.value,
);
const pinnedAt = usePinnedField(useTemplateRef<HTMLElement>('field'));

useIdleRelock();
</script>

<template>
    <AppShell variant="sidebar">
        <!-- For the keyboard: past the menu, straight to the page. -->
        <a
            href="#content"
            class="sr-only rounded-full bg-primary text-sm font-medium text-primary-foreground focus:not-sr-only focus:fixed focus:start-3 focus:top-3 focus:z-50 focus:px-4 focus:py-2.5"
            data-test="skip-to-content"
        >
            {{ t('nav.skip') }}
        </a>
        <AppSidebar />
        <!-- clip, not hidden: hidden would stop the header from sticking. -->
        <AppContent
            id="content"
            tabindex="-1"
            variant="sidebar"
            class="min-w-0 overflow-x-clip text-[0.9375rem] outline-none max-md:pb-[calc(env(safe-area-inset-bottom)+5.25rem)] md:pb-8 md:text-sm print:pb-0"
        >
            <!-- First in the page, so the next Tab after a delete is its Undo. -->
            <Toast />
            <!-- While a page is on its way, the top is already coloured like it. -->
            <AppHeader
                :breadcrumbs="breadcrumbs"
                :field="loadingPath ? hasField(loadingPath) : !!$slots.field"
                :field-class="fieldOff && !loadingPath ? 'field-off' : ''"
                :loading="loadingPath !== null"
                :pinned="pinnedAt !== null"
            >
                <template v-if="$slots.actions && !loadingPath" #actions>
                    <slot name="actions" />
                </template>
            </AppHeader>
            <!-- Laid over the old page, which keeps its height and scroll position. -->
            <div
                v-if="coveringPath"
                class="sticky top-[calc(env(safe-area-inset-top)+3.5rem)] z-10 h-0"
                :class="pinnedAt === null ? 'md:top-0' : 'md:top-18'"
            >
                <PageSkeleton :path="coveringPath" />
            </div>
            <div
                class="contents"
                data-page-body
                :class="{ invisible: coveringPath }"
                :aria-busy="loadingPath !== null"
            >
                <div
                    v-if="$slots.field"
                    ref="field"
                    class="mx-auto w-full max-w-5xl shrink-0 bg-background md:px-7 print:hidden"
                    :class="{ 'sticky z-20': pinnedAt !== null }"
                    :style="
                        pinnedAt === null
                            ? undefined
                            : { top: `${pinnedAt - 1}px` }
                    "
                    data-test="field"
                >
                    <div
                        class="field -mt-px rounded-b-field bg-field px-5 pt-0.5 pb-5 text-field-foreground md:px-6 md:pb-5"
                        :class="{ 'field-off': fieldOff }"
                    >
                        <slot name="field" />
                    </div>
                </div>
                <slot />
            </div>
        </AppContent>
        <BottomBar />
        <QuickAdd />
    </AppShell>
</template>
