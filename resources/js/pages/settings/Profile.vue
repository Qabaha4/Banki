<script setup lang="ts">
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import AuthField from '@/components/auth/AuthField.vue';
import DeleteUser from '@/components/DeleteUser.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import SaveButton from '@/components/SaveButton.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';
import { type BreadcrumbItem } from '@/types';
import { Form, Link, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';

defineProps<{
    mustVerifyEmail: boolean;
    status?: string;
}>();

const { t } = useI18n();

const breadcrumbs: BreadcrumbItem[] = [
    { title: t('profile.title'), href: edit().url },
];

const user = usePage().props.auth.user;

// A new address is only accepted with the password.
const email = ref(user.email);
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <SettingsLayout>
            <section class="space-y-5">
                <HeadingSmall
                    :title="t('profile.heading')"
                    :description="t('profile.description')"
                />
                <Form
                    v-slot="{ errors, processing, recentlySuccessful }"
                    v-bind="ProfileController.update.form()"
                    :options="{ preserveScroll: true }"
                    class="grid gap-4"
                >
                    <AuthField
                        name="name"
                        :label="t('profile.name')"
                        :initial="user.name"
                        :error="errors.name"
                        autocomplete="name"
                        required
                    />
                    <AuthField
                        name="email"
                        type="email"
                        :label="t('profile.email')"
                        :initial="user.email"
                        :error="errors.email"
                        autocomplete="username"
                        required
                        @input="email = $event.target.value"
                    >
                        <p
                            v-if="mustVerifyEmail && !user.email_verified_at"
                            class="text-[0.8125rem] text-muted-foreground"
                        >
                            {{ t('profile.unverified_email') }}
                            <Link
                                :href="send()"
                                as="button"
                                type="button"
                                class="cursor-pointer font-medium text-primary underline-offset-4 hover:underline"
                            >
                                {{ t('profile.resend_verification') }}
                            </Link>
                        </p>
                        <p
                            v-if="status === 'verification-link-sent'"
                            class="text-[0.8125rem] text-primary"
                            role="status"
                        >
                            {{ t('profile.verification_sent') }}
                        </p>
                    </AuthField>
                    <AuthField
                        v-if="email !== user.email || errors.current_password"
                        id="profile-password"
                        name="current_password"
                        type="password"
                        :label="t('password.current_password')"
                        :error="errors.current_password"
                        autocomplete="current-password"
                        required
                    />
                    <SaveButton
                        :processing="processing"
                        :saved="recentlySuccessful"
                        data-test="update-profile-button"
                    >
                        {{ t('profile.save') }}
                    </SaveButton>
                </Form>
            </section>

            <DeleteUser />
        </SettingsLayout>
    </AppLayout>
</template>
