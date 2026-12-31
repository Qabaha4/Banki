<script setup lang="ts">
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarTrigger,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { Link } from '@inertiajs/vue3';
import { Languages, Moon, Sun } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { useAppearance } from '@/composables/useAppearance';
import { useLocale } from '@/composables/useLocale';
import { useNavigation } from '@/composables/useNavigation';
import AppLogo from './AppLogo.vue';

const { t } = useI18n();
const { toggleLocale, isRTL } = useLocale();
const { appearance, updateAppearance } = useAppearance();

const { primary, secondary, links } = useNavigation();

function cycleAppearance() {
    const next: Record<string, string> = {
        light: 'dark',
        dark: 'system',
        system: 'light',
    };
    updateAppearance(next[appearance.value] as 'light' | 'dark' | 'system');
}
</script>

<template>
    <Sidebar
        collapsible="icon"
        variant="sidebar"
        :side="isRTL ? 'right' : 'left'"
    >
        <SidebarHeader
            class="flex-row items-center group-data-[collapsible=icon]:flex-col"
        >
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton
                        size="lg"
                        class="text-sidebar-foreground hover:bg-transparent"
                        as-child
                    >
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
            <SidebarTrigger class="text-muted-foreground" />
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="[...primary, ...secondary]" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="links" />

            <SidebarMenu>
                <SidebarMenuItem>
                    <div
                        class="flex items-center gap-1 group-data-[collapsible=icon]:flex-col"
                    >
                        <button
                            @click="cycleAppearance"
                            type="button"
                            class="press inline-flex min-h-8 flex-1 cursor-pointer items-center justify-center gap-2 rounded-lg px-3 text-[0.8125rem] font-medium text-muted-foreground hover:bg-sidebar-accent hover:text-foreground pointer-coarse:min-h-10"
                            :title="t('appearance.title')"
                            :aria-label="t('appearance.title')"
                        >
                            <Sun v-if="appearance === 'light'" class="size-4" />
                            <Moon
                                v-else-if="appearance === 'dark'"
                                class="size-4"
                            />
                            <Sun v-else class="size-4" />
                            <span
                                class="group-data-[collapsible=icon]:hidden"
                                >{{
                                    appearance === 'light'
                                        ? t('appearance.light')
                                        : appearance === 'dark'
                                          ? t('appearance.dark')
                                          : t('appearance.system')
                                }}</span
                            >
                        </button>

                        <button
                            @click="toggleLocale"
                            type="button"
                            class="press inline-flex min-h-8 flex-1 cursor-pointer items-center justify-center gap-2 rounded-lg px-3 text-[0.8125rem] font-medium text-muted-foreground hover:bg-sidebar-accent hover:text-foreground pointer-coarse:min-h-10"
                            :title="t('common.language')"
                            :aria-label="t('common.language')"
                        >
                            <Languages class="size-4" />
                            <span
                                class="group-data-[collapsible=icon]:hidden"
                                >{{ isRTL ? 'AR' : 'EN' }}</span
                            >
                        </button>
                    </div>
                </SidebarMenuItem>
            </SidebarMenu>

            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
