import { onUnmounted, ref, watch, type Ref } from 'vue';

/** Long enough to be seen, short enough not to be in the way. */
const MOMENT = 550;

/**
 * Work has finished: its button shows a tick for a moment, and then the page
 * goes on. Closing the window meanwhile calls the rest off.
 */
export function useTick(open?: Ref<boolean>) {
    const ticked = ref(false);
    let timer: ReturnType<typeof setTimeout> | undefined;

    const stop = (): void => {
        clearTimeout(timer);
        ticked.value = false;
    };

    const tick = (then?: () => void): void => {
        clearTimeout(timer);
        ticked.value = true;
        timer = setTimeout(() => {
            ticked.value = false;
            then?.();
        }, MOMENT);
    };

    if (open) {
        watch(open, stop);
    }

    onUnmounted(stop);

    return { ticked, tick };
}
