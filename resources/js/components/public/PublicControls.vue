<script setup lang="ts">
import { useAppearance } from '@/composables/useAppearance';
import { useLocale } from '@/composables/useLocale';
import { Moon, Sun } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();
const { currentLocale, toggleLocale } = useLocale();
const { updateAppearance } = useAppearance();

const otherLanguage = computed(() =>
    currentLocale.value === 'ar'
        ? { code: 'en', name: 'English', short: 'EN' }
        : { code: 'ar', name: 'العربية', short: 'ع' },
);

const toggleTheme = () => {
    const isDark = document.documentElement.classList.contains('dark');

    updateAppearance(isDark ? 'light' : 'dark');
};
</script>

<template>
    <div class="flex items-center">
        <button
            type="button"
            class="pub-btn pub-btn-quiet min-w-10 px-2.5"
            :lang="otherLanguage.code"
            data-test="language-toggle"
            @click="toggleLocale"
        >
            <span class="sm:hidden" aria-hidden="true">
                {{ otherLanguage.short }}
            </span>
            <span class="max-sm:sr-only">{{ otherLanguage.name }}</span>
        </button>
        <button
            type="button"
            class="pub-btn pub-btn-quiet size-10 px-0"
            :aria-label="t('public.nav.theme')"
            data-test="theme-toggle"
            @click="toggleTheme"
        >
            <Sun class="hidden size-[1.125rem] dark:block" aria-hidden="true" />
            <Moon class="size-[1.125rem] dark:hidden" aria-hidden="true" />
        </button>
    </div>
</template>
