<script setup lang="ts">
import type { Component } from 'vue';

defineProps<{
    icon: Component;
    title: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="page-in flex flex-col items-center rounded-tile bg-muted px-5 py-7 text-center"
    >
        <span
            class="hue-green flex size-11 items-center justify-center rounded-full bg-background text-ink"
        >
            <component :is="icon" class="size-5" aria-hidden="true" />
        </span>
        <h3 class="mt-3 text-base font-semibold">{{ title }}</h3>
        <p
            v-if="description"
            class="mt-1 max-w-sm text-balance text-muted-foreground"
        >
            {{ description }}
        </p>
        <div
            v-if="$slots.default"
            class="mt-4 flex flex-wrap justify-center gap-2"
        >
            <slot />
        </div>
    </div>
</template>
