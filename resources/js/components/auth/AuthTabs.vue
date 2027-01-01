<script setup lang="ts">
import { login, register } from '@/routes';
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

defineProps<{
    current: 'login' | 'register';
}>();

const { t } = useI18n();

const tabs = [
    { key: 'login', href: login(), label: 'public.auth.sign_in' },
    { key: 'register', href: register(), label: 'public.auth.register_button' },
] as const;
</script>

<template>
    <nav
        class="mb-5 grid grid-cols-2 gap-1 rounded-full bg-muted p-1"
        :aria-label="t('public.auth.switch_form')"
    >
        <Link
            v-for="tab in tabs"
            :key="tab.key"
            :href="tab.href"
            view-transition
            class="flex min-h-10 items-center justify-center rounded-full px-2 text-center text-sm font-medium transition-colors duration-200"
            :class="
                current === tab.key
                    ? 'bg-card text-foreground shadow-soft'
                    : 'text-muted-foreground hover:text-foreground'
            "
            :aria-current="current === tab.key ? 'page' : undefined"
            :style="
                current === tab.key
                    ? 'view-transition-name: auth-tab'
                    : undefined
            "
        >
            {{ t(tab.label) }}
        </Link>
    </nav>
</template>
