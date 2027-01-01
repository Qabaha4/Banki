<script setup lang="ts">
import UserInfo from '@/components/UserInfo.vue';
import {
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { useLocale } from '@/composables/useLocale';
import { onDemand } from '@/lib/onDemand';
import { usePage } from '@inertiajs/vue3';
import { ChevronsUpDown } from '@lucide/vue';
import { ref } from 'vue';

const UserMenu = onDemand(() => import('@/components/UserMenu.vue'));

const page = usePage();
const { state } = useSidebar();
const { isRTL } = useLocale();

const open = ref(false);
const button = ref<HTMLElement>();

const toggle = (event: Event): void => {
    button.value = event.currentTarget as HTMLElement;
    open.value = !open.value;
};
</script>

<template>
    <SidebarMenu>
        <SidebarMenuItem>
            <SidebarMenuButton
                size="lg"
                class="text-sidebar-foreground data-[state=open]:bg-sidebar-accent"
                aria-haspopup="menu"
                :aria-expanded="open"
                :data-state="open ? 'open' : 'closed'"
                data-test="sidebar-menu-button"
                @click="toggle"
                @keydown.down.prevent="toggle"
            >
                <UserInfo :user="page.props.auth.user" />
                <ChevronsUpDown class="ms-auto size-4" aria-hidden="true" />
            </SidebarMenuButton>
            <UserMenu
                v-model:open="open"
                :anchor="button"
                :side="
                    state === 'collapsed'
                        ? isRTL
                            ? 'left'
                            : 'right'
                        : 'bottom'
                "
            />
        </SidebarMenuItem>
    </SidebarMenu>
</template>
