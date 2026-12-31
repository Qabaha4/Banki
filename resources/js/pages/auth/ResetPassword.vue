<script setup lang="ts">
import NewPasswordController from '@/actions/App/Http/Controllers/Auth/NewPasswordController';
import AuthField from '@/components/auth/AuthField.vue';
import AuthSubmit from '@/components/auth/AuthSubmit.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Form, Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

defineProps<{
    token: string;
    email: string;
}>();

const { t } = useI18n();
</script>

<template>
    <AuthLayout
        :title="t('public.auth.reset_title')"
        :description="t('public.auth.reset_body')"
    >
        <Head :title="t('public.meta.reset')" />

        <Form
            v-bind="NewPasswordController.store.form()"
            :transform="(data) => ({ ...data, token, email })"
            :reset-on-success="['password', 'password_confirmation']"
            v-slot="{ errors, processing }"
            class="grid gap-4"
        >
            <AuthField
                name="email"
                type="email"
                :label="t('public.auth.email')"
                :error="errors.email"
                :value="email"
                autocomplete="email"
                readonly
            />

            <AuthField
                name="password"
                type="password"
                :label="t('public.auth.password')"
                :error="errors.password"
                :hint="t('password_field.password_hint')"
                autocomplete="new-password"
                required
                autofocus
            />

            <AuthField
                name="password_confirmation"
                type="password"
                :label="t('public.auth.confirm_password')"
                :error="errors.password_confirmation"
                autocomplete="new-password"
                required
            />

            <AuthSubmit
                :processing="processing"
                data-test="reset-password-button"
            >
                {{ t('public.auth.reset_button') }}
            </AuthSubmit>
        </Form>
    </AuthLayout>
</template>
