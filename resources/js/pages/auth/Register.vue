<script setup lang="ts">
import RegisteredUserController from '@/actions/App/Http/Controllers/Auth/RegisteredUserController';
import AuthField from '@/components/auth/AuthField.vue';
import AuthSubmit from '@/components/auth/AuthSubmit.vue';
import AuthTabs from '@/components/auth/AuthTabs.vue';
import PasswordStrength from '@/components/auth/PasswordStrength.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Form, Head } from '@inertiajs/vue3';
import { LockKeyhole, Mail, User } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const password = ref('');
const confirmation = ref('');
const matches = computed(
    () => !!confirmation.value && password.value === confirmation.value,
);

const valueOf = (event: Event): string =>
    (event.target as HTMLInputElement).value;
</script>

<template>
    <AuthLayout
        :title="t('public.auth.register_title')"
        :description="t('public.auth.register_body')"
    >
        <Head :title="t('public.meta.register')" />

        <template #above>
            <AuthTabs current="register" />
        </template>

        <Form
            v-bind="RegisteredUserController.store.form()"
            :reset-on-success="['password', 'password_confirmation']"
            v-slot="{ errors, processing }"
            class="grid gap-4"
        >
            <AuthField
                name="name"
                :icon="User"
                :label="t('public.auth.name')"
                :error="errors.name"
                autocomplete="name"
                required
                autofocus
            />

            <!-- The server only accepts lowercase addresses. -->
            <AuthField
                name="email"
                type="email"
                :icon="Mail"
                :label="t('public.auth.email')"
                :error="errors.email"
                autocomplete="email"
                autocapitalize="none"
                placeholder="you@example.com"
                required
            />

            <AuthField
                name="password"
                type="password"
                :icon="LockKeyhole"
                :label="t('public.auth.password')"
                :error="errors.password"
                autocomplete="new-password"
                required
                @input="password = valueOf($event)"
            >
                <PasswordStrength :password="password" />
            </AuthField>

            <AuthField
                name="password_confirmation"
                type="password"
                :icon="LockKeyhole"
                :label="t('public.auth.confirm_password')"
                :error="errors.password_confirmation"
                :hint="matches ? t('public.auth.match') : undefined"
                :confirmed="matches"
                autocomplete="new-password"
                required
                @input="confirmation = valueOf($event)"
            />

            <AuthSubmit
                :processing="processing"
                :processing-label="t('public.auth.creating')"
                data-test="register-user-button"
            >
                {{ t('public.auth.register_button') }}
            </AuthSubmit>
        </Form>
    </AuthLayout>
</template>
