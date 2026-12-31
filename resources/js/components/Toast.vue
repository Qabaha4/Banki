<script setup lang="ts">
import { ref, computed, nextTick } from 'vue';
import { Check, TriangleAlert, X } from '@lucide/vue';
import { useToast, type ToastAction } from '@/composables/useToast';
import { useI18n } from 'vue-i18n';

const { toasts, removeToast, pauseToast, resumeToast, prefersReducedMotion } =
    useToast();

const { t } = useI18n();

function act(id: number, action: ToastAction): void {
    removeToast(id);
    action.run();
}

interface DragState {
    toastId: number;
    startX: number;
    startY: number;
    currentX: number;
    currentY: number;
    isDragging: boolean;
    direction: 'horizontal' | 'vertical';
    pointerId: number;
}

const dragState = ref<DragState | null>(null);
const toastEls = new Map<number, HTMLElement>();
const isMobile = ref(false);

function setToastRef(toastId: number, el: unknown) {
    if (el instanceof HTMLElement) {
        toastEls.set(toastId, el);
    } else {
        toastEls.delete(toastId);
    }
}

function getDragTransform(toastId: number): string {
    if (!dragState.value || dragState.value.toastId !== toastId) {
        return '';
    }
    const { currentX, startX, currentY, startY } = dragState.value;
    return `translate(${currentX - startX}px, ${currentY - startY}px)`;
}

function getDragTransition(toastId: number): string {
    if (!dragState.value || dragState.value.toastId !== toastId) {
        return '';
    }
    return dragState.value.isDragging
        ? 'none'
        : 'transform 0.45s cubic-bezier(0.22,0.61,0.36,1), opacity 0.45s cubic-bezier(0.22,0.61,0.36,1)';
}

function getDragOpacity(toastId: number): number {
    if (
        !dragState.value ||
        dragState.value.toastId !== toastId ||
        !dragState.value.isDragging
    ) {
        return 1;
    }
    const el = toastEls.get(toastId);
    if (!el) return 1;

    const { currentX, startX, currentY, startY, direction } = dragState.value;
    const distX = Math.abs(currentX - startX);
    const distY = Math.abs(currentY - startY);
    const distance = direction === 'horizontal' ? distX : distY;
    const maxDist =
        direction === 'horizontal'
            ? el.offsetWidth * 0.8
            : el.offsetHeight * 1.5;
    return Math.max(0.2, 1 - distance / maxDist);
}

const dragStyle = computed(() => {
    if (!dragState.value || !dragState.value.isDragging) return {};
    const toastId = dragState.value.toastId;
    return {
        transform: getDragTransform(toastId),
        transition: getDragTransition(toastId),
        opacity: String(getDragOpacity(toastId)),
    };
});

function onPointerDown(e: PointerEvent, toastId: number) {
    if (prefersReducedMotion.value) return;
    if (e.target instanceof Element && e.target.closest('button')) return;
    const el = toastEls.get(toastId);
    if (!el) return;

    isMobile.value = window.innerWidth < 640;

    dragState.value = {
        toastId,
        startX: e.clientX,
        startY: e.clientY,
        currentX: e.clientX,
        currentY: e.clientY,
        isDragging: false,
        direction: isMobile.value ? 'vertical' : 'horizontal',
        pointerId: e.pointerId,
    };

    el.setPointerCapture(e.pointerId);
    pauseToast(toastId);
    e.preventDefault();
}

function onPointerMove(e: PointerEvent) {
    if (!dragState.value || e.pointerId !== dragState.value.pointerId) return;

    const dx = Math.abs(e.clientX - dragState.value.startX);
    const dy = Math.abs(e.clientY - dragState.value.startY);

    if (!dragState.value.isDragging && (dx > 3 || dy > 3)) {
        dragState.value.isDragging = true;
    }

    dragState.value.currentX = e.clientX;
    dragState.value.currentY = e.clientY;
    e.preventDefault();
}

function onPointerUp(e: PointerEvent) {
    if (!dragState.value || e.pointerId !== dragState.value.pointerId) return;

    const el = toastEls.get(dragState.value.toastId);
    const state = { ...dragState.value };

    if (el) el.releasePointerCapture(state.pointerId);

    if (!state.isDragging) {
        dragState.value = null;
        resumeToast(state.toastId);
        return;
    }

    const dx = state.currentX - state.startX;
    const dy = state.currentY - state.startY;
    const absDx = Math.abs(dx);
    const absDy = Math.abs(dy);

    let shouldDismiss = false;

    if (state.direction === 'vertical') {
        // Off the edge it came from.
        const atBottom =
            (el?.getBoundingClientRect().top ?? 0) - dy >
            window.innerHeight / 2;
        shouldDismiss =
            (atBottom ? dy > 10 : dy < -10) &&
            absDy > (el?.offsetHeight ?? 40) * 0.3;
    } else {
        shouldDismiss = absDx > (el?.offsetWidth ?? 100) * 0.4;
    }

    if (shouldDismiss) {
        removeToast(state.toastId);
        nextTick(() => {
            dragState.value = null;
        });
    } else {
        dragState.value = {
            ...state,
            isDragging: false,
            currentX: state.startX,
            currentY: state.startY,
        };
        resumeToast(state.toastId);
        setTimeout(() => {
            if (
                dragState.value &&
                dragState.value.toastId === state.toastId &&
                !dragState.value.isDragging
            ) {
                dragState.value = null;
            }
        }, 300);
    }
}
</script>

<template>
    <TransitionGroup
        tag="div"
        :name="prefersReducedMotion ? '' : 'toast'"
        move-class="toast-move"
        aria-live="polite"
        class="toasts pointer-events-none fixed inset-x-0 z-[100] flex flex-col items-center gap-2 pr-[max(0.75rem,env(safe-area-inset-right))] pl-[max(0.75rem,env(safe-area-inset-left))] sm:items-end print:hidden"
    >
        <div
            v-for="toast in toasts"
            :key="toast.id"
            :ref="(el: unknown) => setToastRef(toast.id, el)"
            class="toast-item pointer-events-auto relative flex w-full max-w-md touch-none items-start gap-3 overflow-hidden rounded-tile border border-border bg-popover py-2.5 ps-3 pe-2 shadow-soft select-none sm:max-w-sm"
            :class="
                dragState?.toastId === toast.id && dragState.isDragging
                    ? 'cursor-grabbing'
                    : 'cursor-default'
            "
            :style="
                dragState?.toastId === toast.id
                    ? { ...dragStyle, transition: getDragTransition(toast.id) }
                    : {}
            "
            role="alert"
            data-toast
            @mouseenter="pauseToast(toast.id)"
            @mouseleave="resumeToast(toast.id)"
            @focusin="pauseToast(toast.id)"
            @focusout="resumeToast(toast.id)"
            @pointerdown="(e: PointerEvent) => onPointerDown(e, toast.id)"
            @pointermove="onPointerMove"
            @pointerup="onPointerUp"
            @pointercancel="
                () => {
                    if (!dragState || dragState.toastId !== toast.id) return;
                    const el = toastEls.get(toast.id);
                    const state = dragState;
                    dragState = null;
                    resumeToast(toast.id);
                    if (el) el.releasePointerCapture(state.pointerId);
                }
            "
        >
            <span
                class="flex size-8 shrink-0 items-center justify-center rounded-full bg-tint text-ink"
                :class="toast.type === 'success' ? 'hue-green' : 'hue-rose'"
            >
                <component
                    :is="toast.type === 'success' ? Check : TriangleAlert"
                    class="size-4.5"
                    aria-hidden="true"
                />
            </span>

            <!-- A long message keeps its width, and the button goes below it. -->
            <div
                class="flex min-w-0 flex-1 flex-wrap items-center gap-x-2 text-sm"
            >
                <p
                    class="min-w-0 flex-[1_1_9.5rem] py-1.5 leading-5 font-medium text-pretty break-words text-popover-foreground"
                >
                    {{ toast.message }}
                </p>
                <button
                    v-if="toast.action"
                    type="button"
                    class="press tap-area relative min-h-8 shrink-0 cursor-pointer rounded-full bg-secondary px-3.5 font-semibold text-secondary-foreground hover:bg-secondary/75"
                    data-test="toast-action"
                    @click.stop="act(toast.id, toast.action)"
                >
                    {{ toast.action.label }}
                </button>
            </div>

            <button
                type="button"
                class="press tap-area relative flex size-8 shrink-0 cursor-pointer items-center justify-center rounded-full text-muted-foreground hover:bg-muted hover:text-foreground"
                :aria-label="t('common.close')"
                @click.stop="removeToast(toast.id)"
            >
                <X class="size-4" aria-hidden="true" />
            </button>

            <!-- How long it stays. -->
            <span
                class="toast-time absolute inset-x-0 bottom-0 h-0.5"
                :class="
                    toast.type === 'success' ? 'bg-success' : 'bg-destructive'
                "
                :style="{ animationDuration: `${toast.duration}ms` }"
                aria-hidden="true"
            />
        </div>
    </TransitionGroup>
</template>
<style scoped>
.toasts {
    --from: -1.5rem;
    top: calc(env(safe-area-inset-top) + 1rem);
}

/*
 * On a phone: just above the bottom bar, near the thumb. A window rises from
 * there too, with its buttons at the bottom, so while one is open messages
 * keep to the top.
 */
@media (width < 48rem) {
    :global(
        body:not(
                :has(
                    :is(
                        [data-slot='dialog-content'],
                        [data-slot='sheet-content']
                    )[data-state='open']
                )
            )
            .toasts
    ) {
        --from: 1.5rem;
        top: auto;
        bottom: calc(env(safe-area-inset-bottom) + 4.5rem);
    }
}

.toast-enter-active {
    transition:
        transform 0.4s var(--ease-smooth),
        opacity 0.25s;
}

.toast-leave-active {
    transition:
        transform 0.25s ease-in,
        opacity 0.25s;
    position: absolute;
}

.toast-move {
    transition: transform 0.35s var(--ease-smooth);
}

.toast-enter-from,
.toast-leave-to {
    opacity: 0;
    transform: translateY(var(--from));
}

.toast-time {
    transform-origin: left;
    animation: toast-time linear forwards;
}

[dir='rtl'] .toast-time {
    transform-origin: right;
}

.toast-item:hover .toast-time,
.toast-item:focus-within .toast-time {
    animation-play-state: paused;
}

@keyframes toast-time {
    to {
        scale: 0 1;
    }
}
</style>
