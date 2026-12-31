<script setup lang="ts">
import AlertError from '@/components/AlertError.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    PinInput,
    PinInputGroup,
    PinInputSlot,
} from '@/components/ui/pin-input';
import { useTwoFactorAuth } from '@/composables/useTwoFactorAuth';
import { confirm } from '@/routes/two-factor';
import { Form } from '@inertiajs/vue3';
import { useClipboard } from '@vueuse/core';
import { useI18n } from 'vue-i18n';
import { Check, Copy, Loader2 } from '@lucide/vue';
import { computed, nextTick, ref, watch } from 'vue';
import LoadingSpinner from '@/components/LoadingSpinner.vue';

interface Props {
    requiresConfirmation: boolean;
    twoFactorEnabled: boolean;
}

const props = defineProps<Props>();
const isOpen = defineModel<boolean>('isOpen');
const { t } = useI18n();

const { copy, copied } = useClipboard();
const { qrCodeSvg, manualSetupKey, clearSetupData, fetchSetupData, errors } =
    useTwoFactorAuth();

const showVerificationStep = ref(false);
const code = ref<number[]>([]);
const codeValue = computed<string>(() => code.value.join(''));

const pinInputContainerRef = ref<HTMLElement | null>(null);

const modalConfig = computed<{
    title: string;
    description: string;
    buttonText: string;
}>(() => {
    if (props.twoFactorEnabled) {
        return {
            title: t('two_factor.enabled_title'),
            description: t('two_factor.enabled_description'),
            buttonText: t('two_factor.close'),
        };
    }

    if (showVerificationStep.value) {
        return {
            title: t('two_factor.verify_title'),
            description: t('two_factor.verify_description'),
            buttonText: t('two_factor.continue'),
        };
    }

    return {
        title: t('two_factor.setup_title'),
        description: t('two_factor.setup_description'),
        buttonText: t('two_factor.continue'),
    };
});

const handleModalNextStep = () => {
    if (props.requiresConfirmation) {
        showVerificationStep.value = true;

        nextTick(() => {
            pinInputContainerRef.value?.querySelector('input')?.focus();
        });

        return;
    }

    clearSetupData();
    isOpen.value = false;
};

const resetModalState = () => {
    if (props.twoFactorEnabled) {
        clearSetupData();
    }

    showVerificationStep.value = false;
    code.value = [];
};

watch(
    () => isOpen.value,
    async (isOpen) => {
        if (!isOpen) {
            resetModalState();
            return;
        }

        if (!qrCodeSvg.value) {
            await fetchSetupData();
        }
    },
);
</script>

<template>
    <Dialog :open="isOpen" @update:open="isOpen = $event">
        <DialogContent class="sm:max-w-md">
            <DialogHeader class="flex items-center justify-center">
                <DialogTitle>{{ modalConfig.title }}</DialogTitle>
                <DialogDescription class="text-center">
                    {{ modalConfig.description }}
                </DialogDescription>
            </DialogHeader>

            <div
                class="relative flex w-auto flex-col items-center justify-center space-y-5"
            >
                <template v-if="!showVerificationStep">
                    <AlertError v-if="errors?.length" :errors="errors" />
                    <template v-else>
                        <div
                            class="relative mx-auto flex max-w-md items-center overflow-hidden"
                        >
                            <div
                                class="relative mx-auto aspect-square w-48 overflow-hidden rounded-lg border border-border"
                            >
                                <div
                                    v-if="!qrCodeSvg"
                                    class="absolute inset-0 z-10 flex aspect-square h-auto w-full animate-pulse items-center justify-center bg-background"
                                >
                                    <Loader2 class="size-6 animate-spin" />
                                </div>
                                <div
                                    v-else
                                    class="relative z-10 overflow-hidden bg-white p-3"
                                >
                                    <div
                                        v-html="qrCodeSvg"
                                        class="flex aspect-square size-full items-center justify-center"
                                    />
                                </div>
                            </div>
                        </div>

                        <div class="flex w-full items-center gap-3">
                            <Button class="w-full" @click="handleModalNextStep">
                                {{ modalConfig.buttonText }}
                            </Button>
                        </div>

                        <div
                            class="relative flex w-full items-center justify-center"
                        >
                            <div
                                class="absolute inset-0 top-1/2 h-px w-full bg-border"
                            />
                            <span
                                class="relative bg-card px-2 text-xs text-muted-foreground"
                                >{{ t('two_factor.or_enter_manually') }}</span
                            >
                        </div>

                        <div
                            dir="ltr"
                            class="flex w-full items-center justify-center"
                        >
                            <div
                                class="flex w-full items-stretch overflow-hidden rounded-xl border border-border"
                            >
                                <div
                                    v-if="!manualSetupKey"
                                    class="flex h-full w-full items-center justify-center bg-muted p-3"
                                >
                                    <Loader2 class="size-4 animate-spin" />
                                </div>
                                <template v-else>
                                    <input
                                        type="text"
                                        readonly
                                        :value="manualSetupKey"
                                        class="h-10 w-full min-w-0 bg-card px-3 font-mono text-base"
                                    />
                                    <button
                                        type="button"
                                        :aria-label="t('two_factor.copy_key')"
                                        @click="copy(manualSetupKey || '')"
                                        class="relative block h-auto border-s border-border px-3 hover:bg-muted"
                                    >
                                        <Check
                                            v-if="copied"
                                            class="w-4 text-success"
                                        />
                                        <Copy v-else class="w-4" />
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>
                </template>

                <template v-else>
                    <Form
                        v-bind="confirm.form()"
                        error-bag="confirmTwoFactorAuthentication"
                        reset-on-error
                        @finish="code = []"
                        @success="isOpen = false"
                        v-slot="{ errors, processing }"
                    >
                        <input type="hidden" name="code" :value="codeValue" />
                        <div
                            ref="pinInputContainerRef"
                            class="relative w-full space-y-3"
                        >
                            <div
                                class="flex w-full flex-col items-center justify-center space-y-3 py-2"
                            >
                                <PinInput
                                    id="otp"
                                    placeholder="○"
                                    v-model="code"
                                    type="number"
                                    dir="ltr"
                                    otp
                                    class="w-full justify-center"
                                >
                                    <PinInputGroup
                                        class="w-full max-w-80 gap-1.5"
                                    >
                                        <PinInputSlot
                                            autofocus
                                            v-for="(id, index) in 6"
                                            :key="id"
                                            :index="index"
                                            :disabled="processing"
                                            class="pub-input h-11 w-full min-w-0 rounded-lg border border-input bg-card text-lg font-medium"
                                        />
                                    </PinInputGroup>
                                </PinInput>
                                <InputError :message="errors.code" />
                            </div>

                            <div class="flex w-full items-center gap-3">
                                <Button
                                    type="button"
                                    variant="outline"
                                    class="w-auto flex-1"
                                    @click="showVerificationStep = false"
                                    :loading="processing"
                                    :disabled="processing"
                                >
                                    {{ t('two_factor.back') }}
                                </Button>
                                <Button
                                    type="submit"
                                    class="w-auto flex-1"
                                    :disabled="
                                        processing || codeValue.length < 6
                                    "
                                >
                                    <LoadingSpinner
                                        v-if="processing"
                                        class="me-2 h-4 w-4"
                                    />
                                    {{
                                        processing
                                            ? t('two_factor.confirming')
                                            : t('two_factor.confirm')
                                    }}
                                </Button>
                            </div>
                        </div>
                    </Form>
                </template>
            </div>
        </DialogContent>
    </Dialog>
</template>
