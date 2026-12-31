<script setup lang="ts">
/** The button in an account's header for all but recording money. */
import { onDemand } from '@/lib/onDemand';
import type { Account } from '@/types/ledger';
import { EllipsisVertical } from '@lucide/vue';
import { ref, useTemplateRef } from 'vue';
import { useI18n } from 'vue-i18n';

const AccountMenuContent = onDemand(
    () => import('@/components/AccountMenuContent.vue'),
);

defineProps<{ account: Account }>();

defineEmits<{ edit: []; deactivate: [] }>();

const { t } = useI18n();
const button = useTemplateRef<HTMLButtonElement>('button');
const open = ref(false);
</script>

<template>
    <div class="shrink-0">
        <button
            ref="button"
            type="button"
            class="press flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-full hover:bg-current/12 aria-expanded:bg-current/12 pointer-coarse:size-10"
            aria-haspopup="menu"
            :aria-expanded="open"
            :aria-label="t('accounts.options')"
            data-test="account-menu"
            @click="open = true"
            @keydown.down.prevent="open = true"
        >
            <EllipsisVertical class="size-5" aria-hidden="true" />
        </button>
        <AccountMenuContent
            v-model:open="open"
            :account="account"
            :anchor="button ?? undefined"
            @edit="$emit('edit')"
            @deactivate="$emit('deactivate')"
        />
    </div>
</template>
