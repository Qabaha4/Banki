<script lang="ts">
/** When a tab was last pressed. The bar is drawn again with each page. */
let pressedAt = -Infinity;
</script>

<script setup lang="ts">
/** Phone navigation. */
import SlidingHighlight from '@/components/SlidingHighlight.vue';
import { useNavigation } from '@/composables/useNavigation';
import { usePageLoading } from '@/composables/usePageLoading';
import { onDemand } from '@/lib/onDemand';
import { urlIsActive } from '@/lib/utils';
import { Link, usePage } from '@inertiajs/vue3';
import { House, Menu } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const MoreSheet = onDemand(() => import('@/components/MoreSheet.vue'));

const { t } = useI18n();
const page = usePage();
const { primary, secondary } = useNavigation();

const moreOpen = ref(false);

// The highlight sets off as soon as a tab is pressed, ahead of the page.
const next = usePageLoading(0);
const here = computed(() => next.value ?? page.url);

const isMore = (url: string): boolean =>
    url.startsWith('/settings') ||
    secondary.value.some((item) => urlIsActive(item.href, url));

const current = computed(() =>
    isMore(here.value)
        ? 'more'
        : primary.value.findIndex((item) => urlIsActive(item.href, here.value)),
);

watch(next, (path) => {
    if (path) {
        pressedAt = performance.now();
    }
});

/** The icon gives a small hop, and goes on with it on the page that follows. */
const hop = computed(() => {
    void current.value;
    const since = performance.now() - pressedAt;

    return since < 400
        ? { class: 'tab-hop', style: { animationDelay: `${-since}ms` } }
        : {};
});

const tab =
    'press flex h-15 w-full min-w-0 cursor-pointer items-center justify-center px-0.5';
const face =
    'flex h-12 w-full max-w-24 min-w-0 flex-col items-center justify-center gap-0.5 rounded-2xl px-0.5 text-[0.6875rem] font-medium max-[359px]:text-[0.625rem] transition-colors duration-200';
const colours = (active: boolean): string =>
    active ? 'text-secondary-foreground' : 'text-muted-foreground';
</script>

<template>
    <nav
        class="fixed inset-x-0 bottom-0 z-40 border-t border-border bg-background pr-[env(safe-area-inset-right)] pb-[env(safe-area-inset-bottom)] pl-[env(safe-area-inset-left)] in-data-[keyboard=open]:invisible in-data-[keyboard=open]:opacity-0 md:hidden print:hidden"
        :aria-label="t('nav.label')"
        data-test="bottom-bar"
    >
        <ul class="relative isolate mx-auto grid max-w-lg grid-cols-4 px-1.5">
            <SlidingHighlight
                class="rounded-2xl bg-secondary"
                :current="current"
                name="bottom-bar"
            />
            <li
                v-for="(item, index) in primary"
                :key="item.title"
                class="min-w-0"
            >
                <Link
                    :href="item.href"
                    :class="tab"
                    :aria-current="
                        urlIsActive(item.href, page.url) ? 'page' : undefined
                    "
                >
                    <span
                        :class="[face, colours(current === index)]"
                        :data-current="current === index"
                    >
                        <component
                            :is="index === 0 ? House : item.icon"
                            class="size-5 shrink-0"
                            v-bind="current === index ? hop : {}"
                            aria-hidden="true"
                        />
                        <span class="max-w-full truncate">
                            {{ index === 0 ? t('nav.home') : item.title }}
                        </span>
                    </span>
                </Link>
            </li>
            <li class="min-w-0">
                <button
                    type="button"
                    :class="tab"
                    aria-haspopup="dialog"
                    :aria-expanded="moreOpen"
                    data-test="bottom-bar-more"
                    @click="moreOpen = true"
                >
                    <span
                        :class="[face, colours(current === 'more')]"
                        :data-current="current === 'more'"
                    >
                        <Menu
                            class="size-5 shrink-0"
                            v-bind="current === 'more' ? hop : {}"
                            aria-hidden="true"
                        />
                        <span class="max-w-full truncate">
                            {{ t('nav.more') }}
                        </span>
                    </span>
                </button>
            </li>
        </ul>
    </nav>

    <MoreSheet v-model:open="moreOpen" />
</template>
