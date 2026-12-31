<script setup lang="ts">
/** The search button and its shortcut. The window itself comes when needed. */
import { onDemand } from '@/lib/onDemand';
import { Search } from '@lucide/vue';
import { useEventListener } from '@vueuse/core';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';

defineProps<{
    /** Only the button, at every width. */
    compact?: boolean;
}>();

const SearchWindow = onDemand(() => import('@/components/SearchWindow.vue'));

const { t } = useI18n();
const open = ref(false);

useEventListener('keydown', (event: KeyboardEvent) => {
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        open.value = true;
    }
});
</script>

<template>
    <button
        type="button"
        class="press flex size-9 shrink-0 cursor-pointer items-center justify-center gap-2.5 rounded-full pointer-coarse:size-10"
        :class="
            compact
                ? 'hover:bg-current/12'
                : 'text-muted-foreground hover:bg-accent lg:w-60 lg:justify-start lg:bg-muted lg:px-3.5 lg:hover:bg-strong'
        "
        :aria-label="t('search.title')"
        aria-haspopup="dialog"
        :aria-expanded="open"
        data-test="search-trigger"
        @click="open = true"
    >
        <Search class="size-5 shrink-0 lg:size-4" aria-hidden="true" />
        <template v-if="!compact">
            <span class="text-sm max-lg:hidden">
                {{ t('search.trigger') }}
            </span>
            <kbd
                class="pointer-events-none ms-auto font-sans text-xs select-none max-lg:hidden"
                dir="ltr"
            >
                ⌘K
            </kbd>
        </template>
    </button>

    <SearchWindow v-model:open="open" />
</template>
