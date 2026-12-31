<script setup lang="ts">
import AppLayout from '@/layouts/app/AppSidebarLayout.vue';
import type { BreadcrumbItemType } from '@/types';

interface Props {
    breadcrumbs?: BreadcrumbItemType[];
    /** Drains the colour field, for something that is inactive. */
    fieldOff?: boolean;
}

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs" :field-off="fieldOff">
        <template v-if="$slots.field" #field><slot name="field" /></template>
        <template v-if="$slots.actions" #actions>
            <slot name="actions" />
        </template>
        <slot />
    </AppLayout>
</template>
