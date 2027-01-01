<script setup lang="ts">
import { LoaderCircle } from '@lucide/vue';

defineProps<{
    processing?: boolean;
    processingLabel?: string;
    /** Something has to be chosen first. */
    disabled?: boolean;
}>();
</script>

<template>
    <button
        type="submit"
        class="pub-btn pub-btn-primary w-full"
        :disabled="processing || disabled"
        :aria-busy="processing"
    >
        <LoaderCircle
            v-if="processing"
            class="size-4 animate-spin"
            aria-hidden="true"
        />
        <template v-if="processing && processingLabel">
            {{ processingLabel }}
        </template>
        <slot v-else />
    </button>
</template>
