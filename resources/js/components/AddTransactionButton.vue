<script setup lang="ts">
/** Beside the figure on a colour field. */
import { Button } from '@/components/ui/button';
import { Plus } from '@lucide/vue';
import { useI18n } from 'vue-i18n';

defineProps<{
    loading?: boolean;
    /** Another button shares the line, so the short name comes sooner. */
    paired?: boolean;
}>();

const { t } = useI18n();
</script>

<template>
    <Button
        class="bg-pop text-pop-foreground hover:bg-white"
        :aria-label="t('transactions.add_transaction')"
        aria-haspopup="dialog"
        :loading="loading"
        data-test="add-transaction"
    >
        <Plus aria-hidden="true" />
        <!-- On small phones the figure needs the room. -->
        <span :class="paired ? 'max-[479px]:hidden' : 'max-[379px]:hidden'">
            {{ t('transactions.add_transaction') }}
        </span>
        <span :class="paired ? 'min-[480px]:hidden' : 'min-[380px]:hidden'">{{
            t('common.add')
        }}</span>
    </Button>
</template>
