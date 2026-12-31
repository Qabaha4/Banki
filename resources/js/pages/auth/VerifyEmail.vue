<script setup lang="ts">
import EmailVerificationNotificationController from '@/actions/App/Http/Controllers/Auth/EmailVerificationNotificationController';
import AuthStatus from '@/components/auth/AuthStatus.vue';
import AuthSubmit from '@/components/auth/AuthSubmit.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { logout } from '@/routes';
import { Form, Head, Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

defineProps<{
    status?: string;
}>();

const { t } = useI18n();
</script>

<template>
    <AuthLayout
        :title="t('public.auth.verify_title')"
        :description="t('public.auth.verify_body')"
    >
        <Head :title="t('public.meta.verify')" />

        <AuthStatus v-if="status === 'verification-link-sent'" class="mb-6">
            {{ t('public.auth.verify_sent') }}
        </AuthStatus>

        <Form
            v-bind="EmailVerificationNotificationController.store.form()"
            v-slot="{ processing }"
        >
            <AuthSubmit
                :processing="processing"
                data-test="resend-verification-button"
            >
                {{ t('public.auth.resend') }}
            </AuthSubmit>
        </Form>

        <p class="mt-3 text-center text-sm">
            <Link :href="logout()" as="button" class="pub-link min-h-10 px-3">
                {{ t('public.auth.logout') }}
            </Link>
        </p>
    </AuthLayout>
</template>
