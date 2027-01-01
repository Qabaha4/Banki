import { router, usePage } from '@inertiajs/vue3';
import { useIdle } from '@vueuse/core';
import { watch } from 'vue';

/**
 * Reloads a page left alone while unlocked, so that what the passcode opened
 * does not stay on screen. The server has locked it again by then.
 */
export function useIdleRelock() {
    const page = usePage();
    const { idle } = useIdle(Number(page.props.passcodeIdleSeconds) * 1000);

    watch(idle, (isIdle) => {
        if (isIdle && page.props.passcodeUnlocked) {
            router.visit(window.location.href, {
                replace: true,
                preserveScroll: true,
                preserveState: false,
            });
        }
    });
}
