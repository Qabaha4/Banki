import { router } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import { computed, reactive, ref, watch } from 'vue';

type Values = Record<string, string>;

/**
 * Search and filters of a list page, kept in the address so they survive a
 * refresh. Choices in the filter panel are drafts until they are applied;
 * searching applies itself after a short pause.
 */
export function useListFilters<Defaults extends Values & { search: string }>(
    url: string,
    defaults: Defaults,
    current: () => Partial<Values> | undefined,
    only: string[],
) {
    const applied = computed(() => {
        const values: Values = { ...defaults };

        for (const [key, value] of Object.entries(current() ?? {})) {
            if (key in defaults && value) {
                values[key] = String(value);
            }
        }

        return values as Defaults;
    });

    const values = reactive({ ...applied.value }) as Defaults;
    const loading = ref(false);

    const visit = (page = 1): void => {
        const query: Record<string, string | number> = {};

        for (const [key, value] of Object.entries(values)) {
            const wanted = value.trim();

            if (wanted && wanted !== defaults[key]) {
                query[key] = wanted;
            }
        }

        if (page > 1) {
            query.page = page;
        }

        router.get(url, query, {
            only: [...only, 'filters'],
            preserveState: true,
            preserveScroll: page === 1,
            replace: page === 1,
            onStart: () => (loading.value = true),
            onFinish: () => (loading.value = false),
        });
    };

    const search = useDebounceFn(() => {
        if (values.search.trim() !== applied.value.search) {
            visit();
        }
    }, 350);

    watch(() => values.search, search);

    /** Puts one filter back to its default. */
    const remove = (...keys: string[]): void => {
        for (const key of keys) {
            (values as Values)[key] = defaults[key];
        }

        visit();
    };

    /** Drops choices that were made but never applied. */
    const discard = (): void => {
        Object.assign(values, { ...applied.value, search: values.search });
    };

    const reset = (): void => {
        Object.assign(values, defaults);
        visit();
    };

    return { values, applied, loading, visit, remove, discard, reset };
}
