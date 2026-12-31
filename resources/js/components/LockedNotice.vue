<script setup lang="ts">
/** Stands in for an account until the passcode is entered. */
import EmptyState from '@/components/EmptyState.vue';
import { Button } from '@/components/ui/button';
import { onDemand } from '@/lib/onDemand';
import { Lock } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';

const PasscodeModal = onDemand(() => import('@/components/PasscodeModal.vue'));

const { t } = useI18n();
const open = ref(false);
</script>

<template>
    <div>
        <EmptyState
            :icon="Lock"
            :title="t('passcode.account_locked')"
            :description="t('passcode.account_locked_description')"
        >
            <Button data-test="unlock" @click="open = true">
                {{ t('passcode.unlock') }}
            </Button>
        </EmptyState>
        <PasscodeModal v-model:open="open" />
    </div>
</template>
