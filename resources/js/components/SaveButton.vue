<script setup lang="ts">
/** Submit button that says when the form has been saved. */
import { Button } from '@/components/ui/button';
import { useI18n } from 'vue-i18n';

defineProps<{
    processing?: boolean;
    saved?: boolean;
}>();

const { t } = useI18n();
</script>

<template>
    <Button
        type="submit"
        class="w-fit max-sm:w-full"
        :loading="processing"
        :done="saved"
        :disabled="processing"
    >
        <slot v-if="processing || !saved" />
        <template v-else>{{ t('common.saved') }}</template>
        <span class="sr-only" role="status">
            {{ saved && !processing ? t('common.saved') : '' }}
        </span>
    </Button>
</template>
