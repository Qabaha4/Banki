<script setup lang="ts">
/** Label above a control, with its error or hint below. */
import { Label } from '@/components/ui/label';

defineProps<{
    label: string;
    for?: string;
    error?: string;
    hint?: string;
}>();
</script>

<template>
    <div class="grid min-w-0 content-start gap-1.5">
        <Label :for="$props.for">{{ label }}</Label>
        <slot />
        <p v-if="error" class="text-[0.8125rem] text-destructive" role="alert">
            {{ error }}
        </p>
        <p v-else-if="hint" class="text-[0.8125rem] text-muted-foreground">
            {{ hint }}
        </p>
    </div>
</template>
