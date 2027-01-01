<script setup lang="ts">
/**
 * An AI app asks to be let in. The answer leads to the site of that app, so
 * these are plain forms: a visit made by script cannot go there.
 */
import AuthSubmit from '@/components/auth/AuthSubmit.vue';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { approve } from '@/routes/passport/authorizations';
import { Head, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    app: string;
    /** Where the answer is sent. */
    host: string | null;
    onThisComputer: boolean;
    email: string;
    permissions: { name: string; onlyReads: boolean }[];
    timezone: string;
    authToken: string;
    csrfToken: string;
}>();

const { t } = useI18n();
const page = usePage();

const chosen = ref(
    props.permissions
        .filter(({ onlyReads }) => onlyReads)
        .map(({ name }) => name),
);

const choose = (name: string, on: boolean): void => {
    chosen.value = on
        ? [...chosen.value, name]
        : chosen.value.filter((other) => other !== name);
};

const sending = ref(false);

const timezone =
    Intl.DateTimeFormat().resolvedOptions().timeZone || props.timezone;
</script>

<template>
    <AuthLayout
        :title="
            permissions.length
                ? t('public.auth.connect_title', { name: app })
                : t('public.auth.connect_off_title')
        "
        :description="
            permissions.length
                ? t('public.auth.connect_body', { app: page.props.name })
                : t('public.auth.connect_off_body', { name: app })
        "
    >
        <Head :title="t('public.meta.connect')" />

        <form
            v-if="permissions.length"
            :action="approve().url"
            method="post"
            class="grid gap-4"
            data-test="connect-form"
            @submit="sending = true"
        >
            <input type="hidden" name="_token" :value="csrfToken" />
            <input type="hidden" name="auth_token" :value="authToken" />
            <input type="hidden" name="timezone" :value="timezone" />
            <input
                v-for="name in chosen"
                :key="name"
                type="hidden"
                name="permissions[]"
                :value="name"
            />

            <ul class="divide-y divide-border rounded-tile bg-muted px-4">
                <li
                    v-for="{ name } in permissions"
                    :key="name"
                    class="flex min-h-12 items-center justify-between gap-4 py-2"
                >
                    <Label :for="name" class="leading-normal font-medium">
                        {{ t(`ai.permissions.${name}`) }}
                    </Label>
                    <Switch
                        :id="name"
                        :model-value="chosen.includes(name)"
                        @update:model-value="choose(name, $event)"
                    />
                </li>
            </ul>

            <ul
                class="grid list-disc gap-1.5 ps-4 text-[0.8125rem] leading-relaxed text-muted-foreground"
            >
                <li>{{ t('ai.names_shared') }}</li>
                <li>{{ t('ai.private_note') }}</li>
                <li>{{ t('ai.sent_note') }}</li>
                <li v-if="onThisComputer">
                    {{ t('public.auth.connect_local') }}
                </li>
                <li v-else-if="host">
                    {{ t('public.auth.connect_returns', { host }) }}
                </li>
            </ul>

            <AuthSubmit
                :processing="sending"
                :disabled="!chosen.length"
                data-test="connect-allow"
            >
                {{ t('public.auth.connect_allow') }}
            </AuthSubmit>
        </form>

        <form :action="approve().url" method="post" class="mt-2.5">
            <input type="hidden" name="_token" :value="csrfToken" />
            <input type="hidden" name="_method" value="DELETE" />
            <input type="hidden" name="auth_token" :value="authToken" />
            <button
                type="submit"
                class="pub-btn pub-btn-secondary w-full"
                data-test="connect-refuse"
            >
                {{
                    permissions.length
                        ? t('public.auth.connect_refuse')
                        : t('public.auth.connect_back')
                }}
            </button>
        </form>

        <p class="mt-5 text-center text-[0.8125rem] text-muted-foreground">
            {{ t('public.auth.connect_account', { email }) }}
        </p>
    </AuthLayout>
</template>
