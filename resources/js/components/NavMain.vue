<script setup lang="ts">
import SlidingHighlight from '@/components/SlidingHighlight.vue';
import {
    SidebarGroup,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { usePageLoading } from '@/composables/usePageLoading';
import { urlIsActive } from '@/lib/utils';
import { type NavItem } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    items: NavItem[];
}>();

const page = usePage();

// The highlight sets off as soon as an item is pressed, ahead of the page.
const next = usePageLoading(0);
const current = computed(() =>
    props.items.findIndex((item) =>
        urlIsActive(item.href, next.value ?? page.url),
    ),
);
</script>

<template>
    <SidebarGroup class="px-3 py-0">
        <SidebarMenu class="relative isolate">
            <SlidingHighlight
                class="rounded-lg bg-secondary"
                :current="current"
                name="side-menu"
            />
            <SidebarMenuItem v-for="(item, index) in items" :key="item.title">
                <SidebarMenuButton
                    as-child
                    :is-active="current === index"
                    :data-current="current === index"
                    :tooltip="item.title"
                    :aria-current="
                        urlIsActive(item.href, page.url) ? 'page' : undefined
                    "
                >
                    <Link v-if="!item.external" :href="item.href">
                        <component :is="item.icon" />
                        <span>{{ item.title }}</span>
                    </Link>
                    <a
                        v-else
                        :href="
                            typeof item.href === 'string'
                                ? item.href
                                : item.href.url
                        "
                    >
                        <component :is="item.icon" />
                        <span>{{ item.title }}</span>
                    </a>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
