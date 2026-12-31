<script setup lang="ts">
import PasscodeInput from '@/components/PasscodeInput.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { usePasscodeError } from '@/composables/usePasscodeError';
import { usePasscodeLength } from '@/composables/usePasscodeLength';
import { useTick } from '@/composables/useTick';
import { router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const props = withDefaults(
    defineProps<{
        title?: string;
        description?: string;
        actionUrl?: string;
        extraData?: Record<string, string | number | boolean>;
    }>(),
    {
        title: '',
        description: '',
        actionUrl: '/passcode/verify',
        extraData: () => ({}),
    },
);

const open = defineModel<boolean>('open', { required: true });

const { t } = useI18n();

const passcode = ref('');
const { needed } = usePasscodeLength();
const submitting = ref(false);
const { error, wait, refuse, clear } = usePasscodeError();
const { ticked, tick } = useTick(open);

watch(open, () => {
    passcode.value = '';
    clear();
});

const verify = (): void => {
    if (
        passcode.value.length < needed.value ||
        submitting.value ||
        ticked.value ||
        wait.value > 0
    ) {
        return;
    }

    submitting.value = true;
    clear();

    router.post(
        props.actionUrl,
        { passcode: passcode.value, ...props.extraData },
        {
            preserveScroll: true,
            onSuccess: () => tick(() => (open.value = false)),
            onError: (errors) => {
                passcode.value = '';
                refuse(errors);
            },
            onFinish: () => (submitting.value = false),
        },
    );
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-sm" data-test="passcode-dialog">
            <div class="pe-8">
                <DialogTitle class="text-lg font-semibold">
                    {{ title || t('passcode.verify_title') }}
                </DialogTitle>
                <DialogDescription class="mt-1 text-sm">
                    {{ description || t('passcode.verify_description') }}
                </DialogDescription>
            </div>
            <form class="grid gap-5" @submit.prevent="verify">
                <PasscodeInput
                    v-model="passcode"
                    :label="t('passcode.edit_passcode_label')"
                    :error="error"
                    :disabled="wait > 0"
                    autofocus
                    centered
                />
                <Button
                    :loading="submitting"
                    :done="ticked"
                    type="submit"
                    :disabled="
                        submitting ||
                        ticked ||
                        wait > 0 ||
                        passcode.length < needed
                    "
                >
                    {{ t('passcode.unlock') }}
                </Button>
            </form>
        </DialogContent>
    </Dialog>
</template>
