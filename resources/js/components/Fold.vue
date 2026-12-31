<script setup lang="ts">
/** Opens and closes the one thing inside it, instead of it appearing at once. */
import { fold, unfold } from '@/lib/motion';
</script>

<template>
    <Transition :css="false" @enter="unfold" @leave="fold">
        <slot />
    </Transition>
</template>
