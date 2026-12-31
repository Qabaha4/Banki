<script setup lang="ts">
import { useQuickAdd } from '@/composables/useQuickAdd';
import { onDemand } from '@/lib/onDemand';

const TransactionModal = onDemand(
    () => import('@/components/TransactionModal.vue'),
    'isOpen',
);

const { isOpen, accounts } = useQuickAdd();
</script>

<template>
    <TransactionModal
        v-if="accounts.length"
        v-model:is-open="isOpen"
        :accounts="accounts"
        :default-account-id="accounts[0].id"
    />
</template>
