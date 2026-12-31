<script setup lang="ts">
/** Search box, filter button and the filters in use, above a list. */
import Fold from '@/components/Fold.vue';
import { Button } from '@/components/ui/button';
import { onDemand } from '@/lib/onDemand';
import { LoaderCircle, Search, SlidersHorizontal, X } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';

const FilterWindow = onDemand(() => import('@/components/FilterWindow.vue'));

defineProps<{
    placeholder: string;
    /** Filters in use. Removing one puts its keys back to their defaults. */
    chips: { label: string; keys: string[] }[];
    loading?: boolean;
}>();

const emit = defineEmits<{
    apply: [];
    discard: [];
    reset: [];
    remove: [keys: string[]];
}>();

const search = defineModel<string>('search', { required: true });

const { t } = useI18n();
const open = ref(false);

const change = (value: boolean): void => {
    open.value = value;

    // Both when opening and when closing without applying: show what is in use.
    emit('discard');
};

const apply = (): void => {
    open.value = false;
    emit('apply');
};

const reset = (): void => {
    open.value = false;
    emit('reset');
};
</script>

<template>
    <div class="flex flex-col gap-2.5">
        <div class="flex gap-2">
            <div class="relative min-w-0 flex-1">
                <component
                    :is="loading ? LoaderCircle : Search"
                    class="pointer-events-none absolute inset-y-0 start-3.5 my-auto size-4 text-muted-foreground"
                    :class="{ 'animate-spin': loading }"
                    aria-hidden="true"
                />
                <input
                    v-model="search"
                    type="search"
                    enterkeyhint="search"
                    class="h-9 w-full min-w-0 rounded-full bg-muted ps-10 pe-4 text-base outline-none placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring pointer-coarse:h-10 md:pointer-fine:text-sm"
                    :placeholder="placeholder"
                    :aria-label="placeholder"
                />
            </div>
            <Button
                variant="outline"
                class="max-sm:w-10 max-sm:px-0"
                aria-haspopup="dialog"
                :aria-expanded="open"
                :aria-label="t('common.filter')"
                data-test="open-filters"
                @click="change(true)"
            >
                <SlidersHorizontal aria-hidden="true" />
                <span class="max-sm:hidden">{{ t('common.filter') }}</span>
            </Button>
            <slot name="action" />
        </div>

        <Fold>
            <ul v-if="chips.length" class="flex flex-wrap items-center gap-1.5">
                <li
                    v-for="chip in chips"
                    :key="chip.label"
                    class="settle max-w-full"
                >
                    <button
                        type="button"
                        class="press tap-area relative flex min-h-8 max-w-full cursor-pointer items-center gap-1.5 rounded-full bg-secondary px-3 text-[0.8125rem] font-medium text-secondary-foreground transition-colors duration-200 hover:bg-secondary/75"
                        :aria-label="
                            t('common.remove_filter', { name: chip.label })
                        "
                        @click="emit('remove', chip.keys)"
                    >
                        <span dir="auto" class="truncate">{{
                            chip.label
                        }}</span>
                        <X class="size-3.5 shrink-0" aria-hidden="true" />
                    </button>
                </li>
                <li v-if="chips.length > 1" class="settle">
                    <button
                        type="button"
                        class="tap-area relative min-h-8 cursor-pointer rounded-full px-2 text-sm font-medium text-muted-foreground transition-colors duration-200 hover:text-foreground"
                        @click="reset"
                    >
                        {{ t('common.clear_all') }}
                    </button>
                </li>
            </ul>
        </Fold>

        <FilterWindow
            :open="open"
            @update:open="change"
            @apply="apply"
            @reset="reset"
        >
            <template #filters="fields">
                <slot name="filters" v-bind="fields" />
            </template>
        </FilterWindow>
    </div>
</template>
