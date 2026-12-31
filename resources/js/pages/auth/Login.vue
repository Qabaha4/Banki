<script setup lang="ts">
import AuthenticatedSessionController from '@/actions/App/Http/Controllers/Auth/AuthenticatedSessionController';
import AuthField from '@/components/auth/AuthField.vue';
import AuthStatus from '@/components/auth/AuthStatus.vue';
import AuthSubmit from '@/components/auth/AuthSubmit.vue';
import AuthTabs from '@/components/auth/AuthTabs.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { request } from '@/routes/password';
import { Form, Head, Link } from '@inertiajs/vue3';
import { LockKeyhole, Mail } from '@lucide/vue';
import { useI18n } from 'vue-i18n';

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();

const { t } = useI18n();
</script>

<template>
    <AuthLayout
        :title="t('public.auth.login_title')"
        :description="t('public.auth.login_body')"
    >
        <Head :title="t('public.meta.login')" />

        <template #above>
            <AuthTabs current="login" />
        </template>

        <AuthStatus v-if="status" class="mb-5">{{ status }}</AuthStatus>

        <Form
            v-bind="AuthenticatedSessionController.store.form()"
            :reset-on-success="['password']"
            v-slot="{ errors, processing }"
            class="grid gap-4"
        >
            <AuthField
                name="email"
                type="email"
                :icon="Mail"
                :label="t('public.auth.email')"
                :error="errors.email"
                autocomplete="email"
                placeholder="you@example.com"
                required
                autofocus
            />

            <AuthField
                name="password"
                type="password"
                :icon="LockKeyhole"
                :label="t('public.auth.password')"
                :error="errors.password"
                autocomplete="current-password"
                required
            />

            <div class="flex flex-wrap items-center justify-between gap-x-4">
                <label
                    class="flex min-h-10 cursor-pointer items-center gap-2.5 text-sm"
                >
                    <input
                        type="checkbox"
                        name="remember"
                        class="tick size-4"
                    />
                    {{ t('public.auth.remember') }}
                </label>
                <Link
                    v-if="canResetPassword"
                    :href="request()"
                    view-transition
                    class="pub-link inline-flex min-h-10 items-center text-sm"
                >
                    {{ t('public.auth.forgot') }}
                </Link>
            </div>

            <AuthSubmit
                :processing="processing"
                :processing-label="t('public.auth.signing_in')"
                data-test="login-button"
            >
                {{ t('public.auth.sign_in') }}
            </AuthSubmit>
        </Form>
    </AuthLayout>
</template>
