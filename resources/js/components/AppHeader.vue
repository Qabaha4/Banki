<script setup lang="ts">
import AppSearch from '@/components/AppSearch.vue';
import { Skeleton } from '@/components/ui/skeleton';
import { dashboard } from '@/routes';
import type { BreadcrumbItemType } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { ChevronLeft } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    breadcrumbs: BreadcrumbItemType[];
    /** The top of a colour field, which goes on below. */
    field?: boolean;
    fieldClass?: string;
    /** Stays in view on a wide screen too. */
    pinned?: boolean;
    /** Another page is on its way: this one's name and way back are gone. */
    loading?: boolean;
}>();

const { t } = useI18n();

const title = computed(() => props.breadcrumbs.at(-1)?.title ?? '');

// Main sections are one tap away in the menu, so only pages inside them go back.
const parent = computed(() => {
    const above = props.breadcrumbs.at(-2);

    return above && above.href !== dashboard().url ? above : null;
});
</script>

<template>
    <Head v-if="title" :title="title" />

    <header
        class="app-header sticky top-0 z-30 mx-auto w-full max-w-5xl shrink-0 md:px-7 md:pt-4 print:hidden"
        :class="pinned ? 'md:bg-background' : 'md:static'"
    >
        <div
            class="box-content flex h-14 items-center gap-1 px-5 pt-[env(safe-area-inset-top)]"
            :class="[
                field
                    ? 'field bg-field text-field-foreground md:rounded-t-field md:px-6'
                    : 'bg-background md:px-0',
                fieldClass,
            ]"
        >
            <Link
                v-if="parent && !loading"
                :href="parent.href"
                class="press -ms-3 flex size-10 shrink-0 items-center justify-center rounded-full"
                :class="field ? 'hover:bg-current/12' : 'hover:bg-accent'"
                :aria-label="t('nav.back_to', { page: parent.title })"
                data-test="header-back"
            >
                <ChevronLeft class="size-5" aria-hidden="true" />
            </Link>

            <!-- A name in the other language is cut at its own end, not its start. -->
            <h1
                dir="auto"
                class="min-w-0 flex-1 truncate text-left font-semibold rtl:text-right"
                :class="field ? 'text-base' : 'text-xl'"
            >
                <Skeleton
                    v-if="loading"
                    class="h-5 w-36"
                    :class="{ 'bg-field-foreground/20': field }"
                    aria-hidden="true"
                />
                <template v-else>{{ title }}</template>
            </h1>

            <AppSearch :compact="field" />
            <slot name="actions" />
        </div>
    </header>
</template>
