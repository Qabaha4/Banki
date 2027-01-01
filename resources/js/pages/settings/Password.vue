<script setup lang="ts">
import PasswordController from '@/actions/App/Http/Controllers/Settings/PasswordController';
import AuthField from '@/components/auth/AuthField.vue';
import PasswordStrength from '@/components/auth/PasswordStrength.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import SaveButton from '@/components/SaveButton.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { edit } from '@/routes/password';
import { type BreadcrumbItem } from '@/types';
import { Form } from '@inertiajs/vue3';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const breadcrumbs: BreadcrumbItem[] = [
    { title: t('password.title'), href: edit().url },
];

const password = ref('');
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <SettingsLayout>
            <section class="space-y-5">
                <HeadingSmall
                    :title="t('password.heading')"
                    :description="t('password.description')"
                />
                <Form
                    v-slot="{ errors, processing, recentlySuccessful }"
                    v-bind="PasswordController.update.form()"
                    :options="{ preserveScroll: true }"
                    reset-on-success
                    :reset-on-error="[
                        'password',
                        'password_confirmation',
                        'current_password',
                    ]"
                    class="grid gap-4"
                    @finish="password = ''"
                >
                    <AuthField
                        name="current_password"
                        type="password"
                        :label="t('password.current_password')"
                        :error="errors.current_password"
                        autocomplete="current-password"
                        required
                    />
                    <AuthField
                        name="password"
                        type="password"
                        :label="t('password.new_password')"
                        :error="errors.password"
                        autocomplete="new-password"
                        required
                        @input="
                            password = ($event.target as HTMLInputElement).value
                        "
                    >
                        <PasswordStrength :password="password" />
                    </AuthField>
                    <AuthField
                        name="password_confirmation"
                        type="password"
                        :label="t('password.confirm_password')"
                        :error="errors.password_confirmation"
                        autocomplete="new-password"
                        required
                    />
                    <SaveButton
                        :processing="processing"
                        :saved="recentlySuccessful"
                        data-test="update-password-button"
                    >
                        {{ t('password.save') }}
                    </SaveButton>
                </Form>
            </section>
        </SettingsLayout>
    </AppLayout>
</template>
