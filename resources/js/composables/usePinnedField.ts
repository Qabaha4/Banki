import { useResizeObserver, useWindowSize } from '@vueuse/core';
import { computed, onScopeDispose, ref, watch, type Ref } from 'vue';

// Pinned, it may cover this much of the screen. A phone held sideways or a page
// that is zoomed in far would have too little room left to scroll in.
const MOST_OF_SCREEN = 0.45;

/**
 * Keeps the colour field in view under the header while the page scrolls.
 * Gives the distance from the top to pin it at, or null when it is too tall.
 */
export function usePinnedField(
    field: Ref<HTMLElement | null>,
): Ref<number | null> {
    const headerHeight = ref(0);
    const fieldHeight = ref(0);
    const { height: screen } = useWindowSize();

    useResizeObserver(field, () => {
        headerHeight.value =
            document.querySelector<HTMLElement>('.app-header')?.offsetHeight ??
            0;
        fieldHeight.value = field.value?.offsetHeight ?? 0;
    });

    const covered = computed(() => headerHeight.value + fieldHeight.value);
    const pinned = computed(() =>
        field.value &&
        fieldHeight.value > 0 &&
        covered.value <= screen.value * MOST_OF_SCREEN
            ? headerHeight.value
            : null,
    );

    // What takes focus, or is scrolled to, stops below it. See app.css.
    const clear = (): void => {
        document.documentElement.style.removeProperty('--pinned');
    };

    watch([pinned, covered], () => {
        if (pinned.value === null) {
            clear();
        } else {
            document.documentElement.style.setProperty(
                '--pinned',
                `${covered.value + 12}px`,
            );
        }
    });

    onScopeDispose(() => {
        if (typeof document !== 'undefined') {
            clear();
        }
    });

    return pinned;
}
