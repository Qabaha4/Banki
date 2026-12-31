<script setup lang="ts">
/**
 * Where the filters of a list are chosen. They come in through the slot, which
 * is handed the choice list, so that it is downloaded along with the window.
 */
import FilterSelect from '@/components/FilterSelect.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { useI18n } from 'vue-i18n';

defineEmits<{ apply: []; reset: [] }>();

const open = defineModel<boolean>('open', { required: true });

const { t } = useI18n();
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md" data-test="filters">
            <DialogTitle class="text-lg font-semibold">
                {{ t('common.filter') }}
            </DialogTitle>
            <DialogDescription class="sr-only">
                {{ t('common.filter_description') }}
            </DialogDescription>
            <form class="space-y-5" @submit.prevent="$emit('apply')">
                <div class="grid gap-3.5">
                    <slot name="filters" :FilterSelect="FilterSelect" />
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        @click="$emit('reset')"
                    >
                        {{ t('common.clear_all') }}
                    </Button>
                    <Button type="submit">
                        {{ t('common.show_results') }}
                    </Button>
                </div>
            </form>
        </DialogContent>
    </Dialog>
</template>
