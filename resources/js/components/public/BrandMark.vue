<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { home } from '@/routes';
import { Link, usePage } from '@inertiajs/vue3';

defineProps<{
    compact?: boolean;
}>();

const page = usePage();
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
            <bdi>{{ page.props.name }}</bdi>
        </span>
    </Link>
</template>
