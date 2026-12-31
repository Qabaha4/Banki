<script setup lang="ts">
import HeadingSmall from '@/components/HeadingSmall.vue';
import { Button } from '@/components/ui/button';
import { onDemand } from '@/lib/onDemand';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';

const DeleteUserWindow = onDemand(
    () => import('@/components/DeleteUserWindow.vue'),
);

const { t } = useI18n();
const open = ref(false);
</script>

<template>
    <section class="space-y-4">
        <HeadingSmall
            :title="t('delete_account.title')"
            :description="t('delete_account.warning_description')"
        />
        <Button
            variant="outline"
            class="text-destructive hover:text-destructive"
            aria-haspopup="dialog"
            :aria-expanded="open"
            data-test="delete-user-button"
            @click="open = true"
        >
            {{ t('delete_account.delete_button') }}
        </Button>
        <DeleteUserWindow v-model:open="open" />
    </section>
</template>
