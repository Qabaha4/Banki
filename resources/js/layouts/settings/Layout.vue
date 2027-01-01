<script setup lang="ts">
import SettingsSkeleton from '@/components/SettingsSkeleton.vue';
import SlidingHighlight from '@/components/SlidingHighlight.vue';
import { usePageLoading } from '@/composables/usePageLoading';
import { toUrl, urlIsActive } from '@/lib/utils';
import { index as showAiApps } from '@/routes/ai';
import { edit as editAppearance } from '@/routes/appearance';
import { show as showPasscode } from '@/routes/passcode';
import { edit as editPassword } from '@/routes/password';
import { edit as editProfile } from '@/routes/profile';
import { show as showTwoFactor } from '@/routes/two-factor';
import { Link, usePage } from '@inertiajs/vue3';
import { Key, Lock, Palette, ShieldCheck, Sparkles, User } from '@lucide/vue';
import { computed, onMounted, useTemplateRef } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();
const page = usePage();

const items = [
    { title: t('settings.profile'), href: editProfile(), icon: User },
    { title: t('settings.password'), href: editPassword(), icon: Key },
    {
        title: t('settings.two_factor'),
        href: showTwoFactor(),
        icon: ShieldCheck,
    },
    { title: t('settings.passcode'), href: showPasscode(), icon: Lock },
    { title: t('settings.ai'), href: showAiApps(), icon: Sparkles },
    { title: t('settings.appearance'), href: editAppearance(), icon: Palette },
];

// The highlight sets off as soon as a tab is pressed, ahead of the page.
const next = usePageLoading(0);
const current = computed(() =>
    items.findIndex((item) => urlIsActive(item.href, next.value ?? page.url)),
);

// The page beside the menu, when another one of these is on its way.
const loadingPath = usePageLoading();
const loading = computed(() =>
    loadingPath.value?.startsWith('/settings') ? loadingPath.value : null,
);

const list = useTemplateRef<HTMLElement>('list');

// On a phone the tabs scroll sideways; bring the current one into view.
const showCurrent = () =>
    list.value?.querySelector('[aria-current]')?.scrollIntoView({
        block: 'nearest',
        inline: 'center',
        behavior: 'instant',
    });

onMounted(() => {
    showCurrent();
    // The tabs change width once the typeface has arrived.
    void document.fonts?.ready.then(showCurrent);
});
</script>

<template>
    <div
        class="page-still mx-auto w-full max-w-5xl px-5 pt-2 md:px-7 lg:grid lg:grid-cols-[13rem_minmax(0,1fr)] lg:gap-9"
    >
        <nav :aria-label="t('settings.title')" class="max-lg:mb-5">
            <ul
                ref="list"
                class="no-scrollbar relative isolate -mx-5 flex gap-1.5 overflow-x-auto px-5 py-0.5 lg:mx-0 lg:flex-col lg:px-0"
            >
                <SlidingHighlight
                    class="rounded-full bg-secondary lg:rounded-lg"
                    :current="current"
                    name="settings"
                />
                <li
                    v-for="(item, index) in items"
                    :key="toUrl(item.href)"
                    class="shrink-0"
                >
                    <Link
                        :href="item.href"
                        class="press flex min-h-9 items-center gap-2.5 rounded-full px-3.5 text-sm font-medium whitespace-nowrap lg:gap-3 lg:rounded-lg lg:px-3 pointer-coarse:min-h-10"
                        :data-current="current === index"
                        :class="
                            current === index
                                ? 'text-secondary-foreground'
                                : 'bg-muted text-muted-foreground hover:bg-strong hover:text-foreground lg:bg-transparent lg:hover:bg-muted'
                        "
                        :aria-current="
                            urlIsActive(item.href, page.url)
                                ? 'page'
                                : undefined
                        "
                    >
                        <component
                            :is="item.icon"
                            class="size-4.5"
                            aria-hidden="true"
                        />
                        {{ item.title }}
                    </Link>
                </li>
            </ul>
        </nav>

        <div class="min-w-0">
            <div v-if="loading" role="status" data-test="settings-skeleton">
                <span class="sr-only">{{ t('common.loading') }}</span>
                <SettingsSkeleton :path="loading" aria-hidden="true" />
            </div>
            <div
                v-show="!loading"
                class="page-in space-y-7 *:not-first:border-t *:not-first:border-border *:not-first:pt-7"
            >
                <slot />
            </div>
        </div>
    </div>
</template>
