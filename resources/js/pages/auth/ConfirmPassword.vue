<script setup lang="ts">
import AuthField from '@/components/auth/AuthField.vue';
import AuthSubmit from '@/components/auth/AuthSubmit.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { store } from '@/routes/password/confirm';
import { Form, Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();
</script>

<template>
    <AuthLayout
        :title="t('public.auth.confirm_title')"
        :description="t('public.auth.confirm_body')"
    >
        <Head :title="t('public.meta.confirm')" />

        <Form
            v-bind="store.form()"
            reset-on-success
            v-slot="{ errors, processing }"
            class="grid gap-4"
        >
            <AuthField
                name="password"
                type="password"
                :label="t('public.auth.password')"
                :error="errors.password"
                autocomplete="current-password"
                required
                autofocus
            />

            <AuthSubmit
                :processing="processing"
                data-test="confirm-password-button"
            >
                {{ t('public.auth.confirm_button') }}
            </AuthSubmit>
        </Form>
    </AuthLayout>
</template>
