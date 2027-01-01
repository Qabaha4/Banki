<script setup lang="ts">
import AuthField from '@/components/auth/AuthField.vue';
import AuthSubmit from '@/components/auth/AuthSubmit.vue';
import {
    PinInput,
    PinInputGroup,
    PinInputSlot,
} from '@/components/ui/pin-input';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { login } from '@/routes';
import { store } from '@/routes/two-factor/login';
import { Form, Head, Link } from '@inertiajs/vue3';
import {
    Check,
    ChevronDown,
    KeyRound,
    Mail,
    ShieldCheck,
    Smartphone,
} from '@lucide/vue';
import { useIntervalFn } from '@vueuse/core';
import { computed, nextTick, ref, useTemplateRef } from 'vue';
import { useI18n } from 'vue-i18n';

defineProps<{
    email?: string | null;
}>();

const { t } = useI18n();

const useRecoveryCode = ref(false);
const code = ref<number[]>([]);
const codeValue = computed(() => code.value.join(''));
const codeForm = useTemplateRef<{ submit: () => void; processing: boolean }>(
    'codeForm',
);

// Authenticator apps change their code every 30 seconds, on the clock.
const secondsLeft = ref<number | null>(null);

useIntervalFn(
    () => {
        secondsLeft.value = 30 - (Math.floor(Date.now() / 1000) % 30);
    },
    1000,
    { immediateCallback: true },
);

const submitWhenComplete = async (): Promise<void> => {
    await nextTick();

    if (!codeForm.value?.processing) {
        codeForm.value?.submit();
    }
};

const toggleRecoveryMode = (clearErrors: () => void): void => {
    useRecoveryCode.value = !useRecoveryCode.value;
    code.value = [];
    clearErrors();
};

const help = ['help_time', 'help_recovery', 'help_once'];
</script>

<template>
    <AuthLayout
        :title="
            useRecoveryCode
                ? t('public.auth.recovery_title')
                : t('public.auth.two_factor_title')
        "
        :description="
            useRecoveryCode
                ? t('public.auth.recovery_body')
                : t('public.auth.two_factor_body')
        "
    >
        <Head :title="t('public.meta.two_factor')" />

        <template #above>
            <ol
                class="mb-6 flex items-center gap-2 text-xs font-medium"
                :aria-label="t('public.auth.steps_label')"
            >
                <li class="flex items-center gap-1.5 text-muted-foreground">
                    <span
                        class="flex size-5 items-center justify-center rounded-full bg-primary/15 text-primary"
                    >
                        <Check class="size-3" aria-hidden="true" />
                    </span>
                    {{ t('public.auth.step_password') }}
                </li>
                <li class="h-px flex-1 bg-border" aria-hidden="true"></li>
                <li class="flex items-center gap-1.5" aria-current="step">
                    <span
                        class="flex size-5 items-center justify-center rounded-full bg-primary text-primary-foreground"
                    >
                        2
                    </span>
                    {{ t('public.auth.step_verify') }}
                </li>
            </ol>

            <span
                class="mb-4 flex size-11 items-center justify-center rounded-xl bg-primary/12 text-primary"
            >
                <component
                    :is="useRecoveryCode ? KeyRound : ShieldCheck"
                    class="size-5"
                    aria-hidden="true"
                />
            </span>
        </template>

        <div
            v-if="email"
            class="mb-5 flex items-center gap-2.5 rounded-lg border border-border bg-card px-3 py-2.5 text-sm"
            data-test="two-factor-account"
        >
            <Mail
                class="size-4 shrink-0 text-muted-foreground"
                aria-hidden="true"
            />
            <p class="min-w-0 flex-1 leading-snug">
                <span class="block text-xs text-muted-foreground">
                    {{ t('public.auth.signing_in_as') }}
                </span>
                <bdi dir="ltr" class="block truncate font-medium">
                    {{ email }}
                </bdi>
            </p>
            <Link :href="login()" view-transition class="pub-link text-xs">
                {{ t('public.auth.not_you') }}
            </Link>
        </div>

        <Form
            v-if="!useRecoveryCode"
            key="code"
            ref="codeForm"
            v-bind="store.form()"
            class="grid gap-4"
            reset-on-error
            @error="code = []"
            v-slot="{ errors, processing, clearErrors }"
        >
            <input type="hidden" name="code" :value="codeValue" />

            <fieldset class="grid gap-2">
                <legend class="mb-2 text-sm font-medium">
                    {{ t('public.auth.code_label') }}
                </legend>
                <div dir="ltr">
                    <PinInput
                        id="otp"
                        v-model="code"
                        type="number"
                        dir="ltr"
                        placeholder="○"
                        otp
                        class="justify-center"
                        @complete="submitWhenComplete"
                    >
                        <PinInputGroup class="w-full justify-between gap-1.5">
                            <template v-for="(_, index) in 6" :key="index">
                                <span
                                    v-if="index === 3"
                                    class="h-px w-2.5 shrink-0 bg-input"
                                    aria-hidden="true"
                                ></span>
                                <PinInputSlot
                                    :index="index"
                                    :disabled="processing"
                                    :autofocus="index === 0"
                                    class="pub-input h-12 w-full max-w-12 rounded-lg border border-input bg-card text-lg font-medium tabular-nums"
                                />
                            </template>
                        </PinInputGroup>
                    </PinInput>
                </div>
                <p
                    v-if="errors.code"
                    class="text-[0.8125rem] text-destructive"
                    role="alert"
                >
                    {{ errors.code }}
                </p>
                <p class="text-[0.8125rem] text-muted-foreground">
                    {{ t('public.auth.auto_submit') }}
                </p>
            </fieldset>

            <!-- Countdown to the next code in the authenticator app. -->
            <div
                v-if="secondsLeft !== null"
                class="rounded-lg bg-muted px-3 py-2.5"
            >
                <p
                    class="flex items-center gap-2 text-[0.8125rem] text-muted-foreground"
                >
                    <Smartphone class="size-4 shrink-0" aria-hidden="true" />
                    {{ t('public.auth.new_code_in', { seconds: secondsLeft }) }}
                </p>
                <div
                    class="mt-2 h-1 overflow-hidden rounded-full bg-border"
                    aria-hidden="true"
                >
                    <div
                        class="h-full rounded-full bg-primary transition-[width] duration-1000 ease-linear motion-reduce:transition-none"
                        :style="{ width: `${(secondsLeft / 30) * 100}%` }"
                    ></div>
                </div>
            </div>

            <AuthSubmit
                :processing="processing"
                :processing-label="t('public.auth.verifying')"
            >
                {{ t('public.auth.continue') }}
            </AuthSubmit>

            <button
                type="button"
                class="pub-btn pub-btn-secondary w-full"
                data-test="use-recovery-code"
                @click="toggleRecoveryMode(clearErrors)"
            >
                <KeyRound class="size-4" aria-hidden="true" />
                {{ t('public.auth.use_recovery') }}
            </button>
        </Form>

        <Form
            v-else
            key="recovery"
            v-bind="store.form()"
            class="grid gap-4"
            reset-on-error
            v-slot="{ errors, processing, clearErrors }"
        >
            <AuthField
                name="recovery_code"
                :icon="KeyRound"
                :label="t('public.auth.recovery_code')"
                :error="errors.recovery_code"
                :hint="t('public.auth.recovery_hint')"
                autocomplete="off"
                autocapitalize="none"
                spellcheck="false"
                code
                required
                autofocus
            />

            <AuthSubmit
                :processing="processing"
                :processing-label="t('public.auth.verifying')"
            >
                {{ t('public.auth.continue') }}
            </AuthSubmit>

            <button
                type="button"
                class="pub-btn pub-btn-secondary w-full"
                @click="toggleRecoveryMode(clearErrors)"
            >
                <Smartphone class="size-4" aria-hidden="true" />
                {{ t('public.auth.use_code') }}
            </button>
        </Form>

        <details class="group mt-5 border-t border-border pt-1">
            <summary
                class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-2 text-sm font-medium [&::-webkit-details-marker]:hidden"
            >
                {{ t('public.auth.help_title') }}
                <ChevronDown
                    class="size-4 text-muted-foreground transition-transform duration-200 group-open:rotate-180"
                    aria-hidden="true"
                />
            </summary>
            <ul
                class="grid list-disc gap-2 ps-4 pb-1 text-[0.8125rem] leading-relaxed text-muted-foreground"
            >
                <li v-for="item in help" :key="item">
                    {{ t(`public.auth.${item}`) }}
                </li>
            </ul>
        </details>
    </AuthLayout>
</template>
