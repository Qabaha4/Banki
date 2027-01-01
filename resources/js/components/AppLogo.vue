<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
</script>

<template>
    <AppLogoIcon />
    <bdi
        class="line-clamp-2 text-start text-[0.9375rem] leading-tight font-semibold"
        >{{ page.props.name }}</bdi
    >
</template>
