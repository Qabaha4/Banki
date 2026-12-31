<script setup lang="ts">
import { computed, type Component } from 'vue';
import { useI18n } from 'vue-i18n';
import { AlertTriangle, AlertCircle, Info } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';

const { t } = useI18n();

type ConfirmType = 'danger' | 'warning' | 'info';

const props = withDefaults(
    defineProps<{
        open?: boolean;
        title?: string;
        message?: string;
        confirmText?: string;
        cancelText?: string;
        type?: ConfirmType;
        /** In place of the one that goes with the type. */
        icon?: Component;
        loading?: boolean;
        /** Something in the slot has to be filled in first. */
        disabled?: boolean;
    }>(),
    {
        type: 'danger',
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
    confirm: [];
    cancel: [];
}>();

const iconMap: Record<ConfirmType, Component> = {
    danger: AlertTriangle,
    warning: AlertCircle,
    info: Info,
};

const shownIcon = computed(() => props.icon ?? iconMap[props.type]);
</script>

<template>
    <Dialog
        :open="open"
        @update:open="
            (val) => {
                if (!val) emit('cancel');
                emit('update:open', val);
            }
        "
    >
        <DialogContent class="gap-0 sm:max-w-sm" role="alertdialog">
            <div class="flex items-start gap-3 pe-8">
                <span
                    class="flex size-9 shrink-0 items-center justify-center rounded-full bg-tint text-ink"
                    :class="{
                        'hue-rose': type === 'danger',
                        'hue-amber': type === 'warning',
                        'hue-green': type === 'info',
                    }"
                >
                    <component
                        :is="shownIcon"
                        class="size-5"
                        aria-hidden="true"
                    />
                </span>
                <div class="min-w-0 pt-1">
                    <DialogTitle class="text-lg leading-snug font-semibold">
                        {{ title || t('common.confirm') }}
                    </DialogTitle>
                    <DialogDescription
                        class="mt-1 text-sm leading-relaxed break-words"
                    >
                        {{ message }}
                    </DialogDescription>
                </div>
            </div>

            <slot />

            <!-- Side by side at every width, so neither is a stretch for the thumb. -->
            <div class="mt-5 grid grid-cols-2 gap-2 sm:flex sm:justify-end">
                <DialogClose as-child>
                    <Button variant="outline">{{
                        cancelText || t('common.cancel')
                    }}</Button>
                </DialogClose>
                <Button
                    :variant="type === 'danger' ? 'destructive' : 'default'"
                    :loading="loading"
                    :disabled="loading || disabled"
                    data-test="confirm"
                    @click="emit('confirm')"
                >
                    {{
                        confirmText ||
                        t(
                            type === 'danger'
                                ? 'common.delete'
                                : 'common.confirm',
                        )
                    }}
                </Button>
            </div>
        </DialogContent>
    </Dialog>
</template>
