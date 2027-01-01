<script setup lang="ts">
import {
    DropdownMenu,
    DropdownMenuContent,
} from '@/components/ui/dropdown-menu';
import { usePage } from '@inertiajs/vue3';
import UserMenuContent from './UserMenuContent.vue';

const props = defineProps<{
    /** The button it opens from. */
    anchor?: HTMLElement;
    side: 'bottom' | 'left' | 'right';
}>();

const open = defineModel<boolean>('open', { required: true });

const page = usePage();

const returnToButton = (event: Event): void => {
    event.preventDefault();
    props.anchor?.focus();
};
</script>

<template>
    <DropdownMenu v-model:open="open">
        <DropdownMenuContent
            class="w-(--reka-dropdown-menu-trigger-width) min-w-56 rounded-lg"
            :reference="anchor"
            :side="side"
            align="end"
            :aria-label="page.props.auth.user.name"
            :side-offset="4"
            @close-auto-focus="returnToButton"
        >
            <UserMenuContent :user="page.props.auth.user" />
        </DropdownMenuContent>
    </DropdownMenu>
</template>
