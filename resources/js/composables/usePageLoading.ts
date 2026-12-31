import { router } from '@inertiajs/vue3';
import { onMounted, onUnmounted, ref } from 'vue';

/** Fast pages should not flicker through a placeholder first. */
const PATIENCE = 250;

/**
 * The path of a page that is taking a moment to arrive, or null. Reloading
 * part of a page, filtering a list and saving do not count. Without patience
 * it is said at once, for a menu to answer the press.
 */
export function usePageLoading(patience = PATIENCE) {
    const path = ref<string | null>(null);
    let timer: ReturnType<typeof setTimeout> | undefined;
    let stop: (() => void)[] = [];

    const settle = (): void => {
        clearTimeout(timer);
        path.value = null;
    };

    onMounted(() => {
        stop = [
            router.on('start', ({ detail: { visit } }) => {
                const elsewhere =
                    visit.url.pathname !== window.location.pathname;

                if (
                    visit.method === 'get' &&
                    elsewhere &&
                    !visit.prefetch &&
                    !visit.async &&
                    visit.only.length === 0
                ) {
                    clearTimeout(timer);

                    if (patience === 0) {
                        path.value = visit.url.pathname;
                    } else {
                        timer = setTimeout(
                            () => (path.value = visit.url.pathname),
                            patience,
                        );
                    }
                }
            }),
            router.on('finish', ({ detail: { visit } }) => {
                // An interrupted visit makes way for a newer one, which has its own.
                if (!visit.interrupted && !visit.prefetch && !visit.async) {
                    settle();
                }
            }),
        ];
    });

    onUnmounted(() => {
        stop.forEach((off) => off());
        clearTimeout(timer);
    });

    return path;
}
