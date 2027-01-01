<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { home } from '@/routes';
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

defineProps<{
    compact?: boolean;
}>();

const { t } = useI18n();
</script>

<template>
    <Link
        :href="home()"
        view-transition
        class="inline-flex min-h-10 min-w-10 items-center gap-2 rounded-lg"
    >
        <AppLogoIcon />
        <span
            class="text-[0.9375rem] font-semibold whitespace-nowrap"
            :class="{ 'max-[359px]:sr-only': compact }"
        >
            {{ t('app.name') }}
        </span>
    </Link>
</template>
