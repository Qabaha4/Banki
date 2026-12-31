<script setup lang="ts">
import HeadingSmall from '@/components/HeadingSmall.vue';
import TwoFactorRecoveryCodes from '@/components/TwoFactorRecoveryCodes.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useTwoFactorAuth } from '@/composables/useTwoFactorAuth';
import { onDemand } from '@/lib/onDemand';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { disable, enable, show } from '@/routes/two-factor';
import { BreadcrumbItem } from '@/types';
import { Form } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { ShieldBan, ShieldCheck } from '@lucide/vue';
import { onUnmounted, ref } from 'vue';

const TwoFactorSetupModal = onDemand(
    () => import('@/components/TwoFactorSetupModal.vue'),
    'isOpen',
);

interface Props {
    requiresConfirmation?: boolean;
    twoFactorEnabled?: boolean;
}

withDefaults(defineProps<Props>(), {
    requiresConfirmation: false,
    twoFactorEnabled: false,
});

const { t } = useI18n();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('two_factor.title'),
        href: show.url(),
    },
];

const { hasSetupData, clearTwoFactorAuthData } = useTwoFactorAuth();
const showSetupModal = ref<boolean>(false);

onUnmounted(() => {
    clearTwoFactorAuthData();
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <SettingsLayout>
            <div class="space-y-6">
                <HeadingSmall
                    :title="t('two_factor.title')"
                    :description="t('two_factor.description')"
                />

                <div
                    v-if="!twoFactorEnabled"
                    class="page-in flex flex-col items-start justify-start space-y-4"
                >
                    <Badge variant="secondary">{{
                        t('two_factor.disabled')
                    }}</Badge>

                    <p class="text-sm text-muted-foreground">
                        {{ t('two_factor.enable_description') }}
                    </p>

                    <div>
                        <Button
                            v-if="hasSetupData"
                            @click="showSetupModal = true"
                        >
                            <ShieldCheck aria-hidden="true" />{{
                                t('two_factor.continue_setup')
                            }}
                        </Button>
                        <Form
                            v-else
                            v-bind="enable.form()"
                            @success="showSetupModal = true"
                            #default="{ processing }"
                        >
                            <Button
                                type="submit"
                                :loading="processing"
                                :disabled="processing"
                            >
                                <ShieldCheck aria-hidden="true" />{{
                                    t('two_factor.enable_2fa')
                                }}</Button
                            ></Form
                        >
                    </div>
                </div>

                <div
                    v-else
                    class="page-in flex flex-col items-start justify-start space-y-4"
                >
                    <Badge variant="default">{{
                        t('two_factor.enabled')
                    }}</Badge>

                    <p class="text-sm text-muted-foreground">
                        {{ t('two_factor.enabled_description') }}
                    </p>

                    <TwoFactorRecoveryCodes />

                    <div class="relative inline">
                        <Form v-bind="disable.form()" #default="{ processing }">
                            <Button
                                variant="outline"
                                class="text-destructive hover:text-destructive"
                                type="submit"
                                :loading="processing"
                                :disabled="processing"
                            >
                                <ShieldBan aria-hidden="true" />
                                {{ t('two_factor.disable_2fa') }}
                            </Button>
                        </Form>
                    </div>
                </div>

                <TwoFactorSetupModal
                    v-model:isOpen="showSetupModal"
                    :requiresConfirmation="requiresConfirmation"
                    :twoFactorEnabled="twoFactorEnabled"
                />
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
