<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import AuthAside from '@/components/auth/AuthAside.vue';
import BrandMark from '@/components/public/BrandMark.vue';
import PublicControls from '@/components/public/PublicControls.vue';
import { useI18n } from 'vue-i18n';

defineProps<{
    title: string;
    description?: string;
}>();

const { t } = useI18n();
const currentYear = new Date().getFullYear();
const repository = 'https://github.com/Qabaha4/Banki';

const page = usePage();
</script>

<template>
    <div class="public-theme grid min-h-svh lg:grid-cols-2">
        <div class="flex min-w-0 flex-col">
            <header
                class="flex h-14 items-center justify-between gap-2 px-4 sm:h-16 sm:px-8"
            >
                <BrandMark compact />
                <PublicControls />
            </header>

            <main
                class="flex flex-1 items-start justify-center px-5 pt-5 pb-8 sm:items-center sm:px-8"
            >
                <div class="w-full max-w-sm">
                    <slot name="above" />
                    <h1
                        class="text-xl font-semibold text-balance sm:text-[1.375rem]"
                    >
                        {{ title }}
                    </h1>
                    <p
                        v-if="description"
                        class="mt-1.5 text-sm leading-relaxed text-muted-foreground"
                    >
                        {{ description }}
                    </p>
                    <div class="mt-5">
                        <slot />
                    </div>
                </div>
            </main>

            <footer
                class="flex flex-wrap items-center justify-between gap-x-5 px-5 py-2 text-xs text-muted-foreground sm:px-8"
            >
                <p>
                    © {{ currentYear }} <bdi>{{ page.props.name }}</bdi>
                </p>
                <a
                    :href="repository"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex min-h-10 items-center hover:text-foreground"
                >
                    {{ t('public.footer.source') }}
                </a>
            </footer>
        </div>

        <AuthAside />
    </div>
</template>
