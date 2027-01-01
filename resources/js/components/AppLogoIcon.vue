<script setup lang="ts">
/** The mark: a mint wallet on green, the same as the icon in public/. */
import { Wallet } from '@lucide/vue';
</script>

<template>
    <span
        class="flex size-8 shrink-0 items-center justify-center rounded-[0.625rem] bg-field text-pop"
    >
        <Wallet class="size-[62%]" aria-hidden="true" />
    </span>
</template>
