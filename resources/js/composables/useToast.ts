import i18n from '@/i18n';
import { restore } from '@/routes/transactions';
import { router } from '@inertiajs/vue3';
import { ref, readonly, onMounted, onUnmounted } from 'vue';

export type ToastType = 'success' | 'error';

export interface ToastAction {
    label: string;
    run: () => void;
}

export interface Toast {
    id: number;
    type: ToastType;
    message: string;
    /** How long it stays, in milliseconds. */
    duration: number;
    action?: ToastAction;
}

interface ToastTimer {
    timeoutId: ReturnType<typeof setTimeout> | null;
    remainingMs: number;
    startedAt: number;
}

const toasts = ref<Toast[]>([]);
const timers = new Map<number, ToastTimer>();
let nextId = 0;

const DISMISS_MS: Record<ToastType, number> = {
    success: 5000,
    error: 8000,
};

// Long enough to read, change your mind and reach the button.
const ACTION_MS = 10000;

const prefersReducedMotion = ref(false);

function clearToastTimer(id: number): void {
    const timer = timers.get(id);
    if (timer && timer.timeoutId !== null && timer.timeoutId !== undefined) {
        clearTimeout(timer.timeoutId);
        timer.timeoutId = null;
    }
}

function scheduleTimer(id: number, durationMs: number): void {
    const timer = timers.get(id);
    if (!timer) return;
    clearToastTimer(id);
    timer.startedAt = Date.now();
    timer.remainingMs = durationMs;
    timer.timeoutId = setTimeout(() => {
        timers.delete(id);
        const index = toasts.value.findIndex((t) => t.id === id);
        if (index !== -1) {
            toasts.value.splice(index, 1);
        }
    }, durationMs);
}

function removeToast(id: number): void {
    clearToastTimer(id);
    timers.delete(id);
    const index = toasts.value.findIndex((t) => t.id === id);
    if (index !== -1) {
        toasts.value.splice(index, 1);
    }
}

export function addToast(type: ToastType, message: string, action?: ToastAction): void {
    // Saying the same again takes the place of the last one. One that can be
    // undone stays: each is about something else.
    const same = action
        ? undefined
        : toasts.value.find((t) => t.type === type && t.message === message && !t.action);

    if (same) {
        removeToast(same.id);
    }

    const id = ++nextId;
    const duration = action ? ACTION_MS : DISMISS_MS[type];
    toasts.value.push({ id, type, message, duration, action });

    if (toasts.value.length > 5) {
        const removed = toasts.value.shift();
        if (removed) {
            clearToastTimer(removed.id);
            timers.delete(removed.id);
        }
    }

    timers.set(id, {
        timeoutId: null,
        remainingMs: duration,
        startedAt: Date.now(),
    });
    scheduleTimer(id, duration);
}

// Messages from the server arrive once each, whichever page is open.
if (typeof window !== 'undefined') {
    router.on('flash', ({ detail }) => {
        const { success, error, undo } = detail.flash as {
            success?: string;
            error?: string;
            /** The transaction that was just deleted. */
            undo?: string;
        };

        if (success) {
            addToast(
                'success',
                success,
                undo
                    ? {
                          label: i18n.global.t('common.undo'),
                          run: () =>
                              router.post(
                                  restore(undo).url,
                                  {},
                                  { preserveScroll: true },
                              ),
                      }
                    : undefined,
            );
        }

        if (error) {
            addToast('error', error);
        }
    });
}

/** For the one place that shows toasts. */
export function useToast() {
    function pauseToast(id: number): void {
        const timer = timers.get(id);
        if (!timer || timer.timeoutId === null) return;
        const elapsed = Date.now() - timer.startedAt;
        timer.remainingMs = Math.max(0, timer.remainingMs - elapsed);
        clearToastTimer(id);
    }

    function resumeToast(id: number): void {
        const timer = timers.get(id);
        if (!timer) return;
        scheduleTimer(id, timer.remainingMs);
    }

    onMounted(() => {
        const mq = window.matchMedia('(prefers-reduced-motion: reduce)');
        prefersReducedMotion.value = mq.matches;
        const handler = (e: MediaQueryListEvent) => {
            prefersReducedMotion.value = e.matches;
        };
        mq.addEventListener('change', handler);
        onUnmounted(() => mq.removeEventListener('change', handler));
    });

    return {
        toasts: readonly(toasts),
        removeToast,
        pauseToast,
        resumeToast,
        prefersReducedMotion: readonly(prefersReducedMotion),
    };
}
