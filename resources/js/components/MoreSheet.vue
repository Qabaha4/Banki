<script setup lang="ts">
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import SlidingHighlight from '@/components/SlidingHighlight.vue';
import { Button } from '@/components/ui/button';
import UserInfo from '@/components/UserInfo.vue';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetTitle,
} from '@/components/ui/sheet';
import { useLocale } from '@/composables/useLocale';
import { useNavigation } from '@/composables/useNavigation';
import { toUrl, urlIsActive } from '@/lib/utils';
import { logout } from '@/routes';
import { edit } from '@/routes/profile';
import { Link, router, usePage } from '@inertiajs/vue3';
import { LogOut, Settings } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const open = defineModel<boolean>('open', { required: true });

const { t } = useI18n();
const page = usePage();
const { secondary, links } = useNavigation();
const { currentLocale, setLocale } = useLocale();

const languages = [
    { value: 'en', label: 'English' },
    { value: 'ar', label: 'العربية' },
];

// Where it goes, as tiles side by side: near the thumb and quick to tell apart.
const places = computed(() => [
    ...secondary.value.map((item) => ({
        ...item,
        href: toUrl(item.href),
        current: urlIsActive(item.href, page.url),
    })),
    {
        title: t('settings.title'),
        href: edit().url,
        icon: Settings,
        hue: 'hue-green',
        external: false,
        current: page.url.startsWith('/settings'),
    },
]);

const row = 'flex min-h-14 items-center justify-between gap-3';
</script>

<template>
    <Sheet v-model:open="open">
        <SheetContent
            side="bottom"
            class="max-h-[85dvh] gap-0 overflow-y-auto rounded-t-field px-4 pt-2 pb-[calc(env(safe-area-inset-bottom)+0.5rem)] [&>button.absolute]:top-5"
            data-test="more-sheet"
        >
            <SheetTitle class="sr-only">{{ t('nav.more') }}</SheetTitle>
            <SheetDescription class="sr-only">
                {{ t('nav.more_description') }}
            </SheetDescription>

            <div
                class="mx-auto h-1 w-10 shrink-0 rounded-full bg-input"
                aria-hidden="true"
            ></div>

            <div class="flex min-h-14 items-center gap-3 pe-10">
                <UserInfo :user="page.props.auth.user" show-email />
            </div>

            <nav :aria-label="t('nav.more')" class="mt-1.5">
                <ul
                    class="grid gap-2"
                    :class="places.length > 3 ? 'grid-cols-4' : 'grid-cols-3'"
                >
                    <li v-for="place in places" :key="place.title">
                        <component
                            :is="place.external ? 'a' : Link"
                            :href="place.href"
                            class="press flex h-full min-h-21 flex-col items-center justify-center gap-2 rounded-tile px-1 py-3 text-center text-[0.8125rem] leading-tight font-medium"
                            :class="
                                place.current
                                    ? 'bg-secondary text-secondary-foreground'
                                    : 'bg-muted hover:bg-strong'
                            "
                            :aria-current="place.current ? 'page' : undefined"
                            @click="open = false"
                        >
                            <span
                                class="flex size-9 items-center justify-center rounded-full bg-tint text-ink"
                                :class="place.hue"
                            >
                                <component
                                    :is="place.icon"
                                    class="size-4.5"
                                    aria-hidden="true"
                                />
                            </span>
                            {{ place.title }}
                        </component>
                    </li>
                </ul>
            </nav>

            <div class="mt-2.5">
                <div :class="row">
                    <span class="text-[0.9375rem] font-medium">
                        {{ t('settings.appearance') }}
                    </span>
                    <AppearanceTabs
                        compact
                        :aria-label="t('settings.appearance')"
                    />
                </div>
                <div :class="row">
                    <span class="text-[0.9375rem] font-medium">
                        {{ t('common.language') }}
                    </span>
                    <div
                        class="relative isolate grid grid-cols-2 gap-1 rounded-full bg-muted p-1"
                        role="group"
                        :aria-label="t('common.language')"
                    >
                        <SlidingHighlight
                            class="rounded-full bg-card shadow-soft"
                            :current="currentLocale"
                        />
                        <button
                            v-for="{ value, label } in languages"
                            :key="value"
                            type="button"
                            :lang="value"
                            class="press flex min-h-10 cursor-pointer items-center justify-center rounded-full px-3.5 text-sm font-medium"
                            :class="
                                currentLocale === value
                                    ? 'text-foreground'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                            :aria-pressed="currentLocale === value"
                            :data-current="currentLocale === value"
                            :data-test="`more-language-${value}`"
                            @click="currentLocale !== value && setLocale(value)"
                        >
                            {{ label }}
                        </button>
                    </div>
                </div>
            </div>

            <Button
                variant="outline"
                class="mt-2 w-full text-destructive hover:text-destructive"
                as-child
            >
                <Link :href="logout()" as="button" @click="router.flushAll()">
                    <LogOut aria-hidden="true" />
                    {{ t('common.logout') }}
                </Link>
            </Button>

            <p
                class="mt-1 flex justify-center gap-5 text-xs text-muted-foreground"
            >
                <a
                    v-for="link in links"
                    :key="link.title"
                    :href="toUrl(link.href)"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex min-h-10 min-w-10 items-center justify-center hover:text-foreground"
                >
                    {{ link.title }}
                </a>
            </p>
        </SheetContent>
    </Sheet>
</template>
