<script setup lang="ts">
import Fold from '@/components/Fold.vue';
import AuthField from '@/components/auth/AuthField.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import PasscodeInput from '@/components/PasscodeInput.vue';
import SlidingHighlight from '@/components/SlidingHighlight.vue';
import SaveButton from '@/components/SaveButton.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { onDemand } from '@/lib/onDemand';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import {
    dashboardBalance,
    destroy,
    show as showPasscode,
    update,
} from '@/routes/passcode';
import { type BreadcrumbItem } from '@/types';
import { Form, router, usePage } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const PasscodeModal = onDemand(() => import('@/components/PasscodeModal.vue'));

const props = defineProps<{
    hasPasscode: boolean;
    hideDashboardBalance: boolean;
}>();

const { t } = useI18n();

const breadcrumbs: BreadcrumbItem[] = [
    { title: t('passcode.title'), href: showPasscode().url },
];

const lengths = [4, 6] as const;
const length = ref<number>(usePage().props.passcodeLength === 6 ? 6 : 4);

const passcode = ref('');
const confirmation = ref('');

const clear = (): void => {
    passcode.value = '';
    confirmation.value = '';
};

const chooseLength = (value: number): void => {
    length.value = value;
    clear();
};

const hidden = ref(props.hideDashboardBalance);
const revealing = ref(false);

const followServer = (): void => {
    hidden.value = props.hideDashboardBalance;
};

watch(() => props.hideDashboardBalance, followServer);

// Closing the passcode window without entering it leaves things as they were.
watch(revealing, (open) => {
    if (!open) {
        followServer();
    }
});

const setHidden = (value: boolean): void => {
    hidden.value = value;

    if (!value && props.hasPasscode) {
        revealing.value = true;

        return;
    }

    router.post(
        dashboardBalance().url,
        { hidden: value },
        { preserveScroll: true, onFinish: followServer },
    );
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <SettingsLayout>
            <section class="space-y-5">
                <HeadingSmall
                    :title="t('passcode.heading')"
                    :description="t('passcode.description')"
                />
                <Form
                    v-slot="{ errors, processing, recentlySuccessful }"
                    v-bind="update.form()"
                    :options="{ preserveScroll: true }"
                    reset-on-success
                    class="grid gap-4"
                    @success="clear"
                >
                    <AuthField
                        name="current_password"
                        type="password"
                        :label="t('password.current_password')"
                        :error="errors.current_password"
                        autocomplete="current-password"
                        required
                    />
                    <div class="grid gap-1.5">
                        <span id="passcode-length" class="text-sm font-medium">
                            {{ t('passcode.length') }}
                        </span>
                        <div
                            class="relative isolate grid grid-cols-2 gap-1 rounded-full bg-muted p-1"
                            role="group"
                            aria-labelledby="passcode-length"
                        >
                            <SlidingHighlight
                                class="rounded-full bg-card shadow-soft"
                                :current="length"
                            />
                            <button
                                v-for="value in lengths"
                                :key="value"
                                type="button"
                                class="press flex min-h-9 cursor-pointer items-center justify-center rounded-full px-2 text-sm font-medium pointer-coarse:min-h-10"
                                :class="
                                    length === value
                                        ? 'text-foreground'
                                        : 'text-muted-foreground hover:text-foreground'
                                "
                                :aria-pressed="length === value"
                                :data-current="length === value"
                                :data-test="`passcode-length-${value}`"
                                @click="chooseLength(value)"
                            >
                                {{ t('passcode.digits', { number: value }) }}
                            </button>
                        </div>
                    </div>
                    <PasscodeInput
                        v-model="passcode"
                        :length="length"
                        name="passcode"
                        :label="t('passcode.new_passcode')"
                        :error="errors.passcode"
                    />
                    <PasscodeInput
                        v-model="confirmation"
                        :length="length"
                        name="passcode_confirmation"
                        :label="t('passcode.confirm_passcode')"
                        :error="errors.passcode_confirmation"
                    />
                    <SaveButton
                        :processing="processing"
                        :saved="recentlySuccessful"
                    >
                        {{
                            hasPasscode
                                ? t('passcode.change')
                                : t('passcode.set')
                        }}
                    </SaveButton>
                </Form>
            </section>

            <section>
                <div class="flex items-center justify-between gap-4">
                    <Label
                        for="hide-dashboard-balance"
                        class="grid gap-0.5 leading-normal"
                    >
                        <span class="text-base font-semibold">
                            {{ t('passcode.hide_dashboard') }}
                        </span>
                        <span class="text-sm font-normal text-muted-foreground">
                            {{ t('passcode.dashboard_hide_description') }}
                        </span>
                    </Label>
                    <Switch
                        id="hide-dashboard-balance"
                        :model-value="hidden"
                        @update:model-value="setHidden"
                    />
                </div>
            </section>

            <Fold>
                <section v-if="hasPasscode" class="space-y-5">
                    <HeadingSmall
                        :title="t('passcode.disable_heading')"
                        :description="t('passcode.disable_description')"
                    />
                    <Form
                        v-slot="{ errors, processing }"
                        v-bind="destroy.form()"
                        :options="{ preserveScroll: true }"
                        reset-on-success
                        class="grid gap-4"
                    >
                        <AuthField
                            id="disable-password"
                            name="current_password"
                            type="password"
                            :label="t('password.current_password')"
                            :error="errors.current_password"
                            autocomplete="current-password"
                            required
                        />
                        <Button
                            type="submit"
                            variant="outline"
                            class="w-fit text-destructive hover:text-destructive"
                            :loading="processing"
                            :disabled="processing"
                        >
                            {{ t('passcode.disable') }}
                        </Button>
                    </Form>
                </section>
            </Fold>
        </SettingsLayout>

        <PasscodeModal
            v-model:open="revealing"
            :description="t('passcode.dashboard_hide_verify_description')"
            :action-url="dashboardBalance().url"
            :extra-data="{ hidden: false }"
        />
    </AppLayout>
</template>
