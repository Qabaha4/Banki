<script setup lang="ts">
import PasswordResetLinkController from '@/actions/App/Http/Controllers/Auth/PasswordResetLinkController';
import AuthField from '@/components/auth/AuthField.vue';
import AuthStatus from '@/components/auth/AuthStatus.vue';
import AuthSubmit from '@/components/auth/AuthSubmit.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { login } from '@/routes';
import { Form, Head, Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

defineProps<{
    status?: string;
}>();

const { t } = useI18n();
</script>

<template>
    <AuthLayout
        :title="t('public.auth.forgot_title')"
        :description="t('public.auth.forgot_body')"
    >
        <Head :title="t('public.meta.forgot')" />

        <AuthStatus v-if="status" class="mb-6">{{ status }}</AuthStatus>

        <Form
            v-bind="PasswordResetLinkController.store.form()"
            v-slot="{ errors, processing }"
            class="grid gap-4"
        >
            <AuthField
                name="email"
                type="email"
                :label="t('public.auth.email')"
                :error="errors.email"
                autocomplete="email"
                placeholder="you@example.com"
                required
                autofocus
            />

            <AuthSubmit
                :processing="processing"
                data-test="email-password-reset-link-button"
            >
                {{ t('public.auth.send_link') }}
            </AuthSubmit>
        </Form>

        <p class="mt-5 text-center text-sm text-muted-foreground">
            {{ t('public.auth.remembered') }}
            <Link :href="login()" view-transition class="pub-link">
                {{ t('public.auth.sign_in') }}
            </Link>
        </p>
    </AuthLayout>
</template>
