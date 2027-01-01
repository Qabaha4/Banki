<script lang="ts">
interface Place {
    x: number;
    y: number;
    width: number;
    height: number;
}

/** Where each highlight was when its page made way for the next. */
const left = new Map<string, { place: Place; at: number }>();
</script>

<script setup lang="ts">
/**
 * The colour behind the current one of several choices. It slides from one to
 * the next. Goes inside the element around the choices, which is `relative
 * isolate`; the current choice carries data-current="true".
 */
import { EASE, lessMotion } from '@/lib/motion';
import { onBeforeUnmount, onMounted, useTemplateRef, watch } from 'vue';

const props = defineProps<{
    /** What is current. A change sets it moving. */
    current: string | number | null | undefined;
    /** For one that is on every page: it carries on from where it was. */
    name?: string;
}>();

const box = useTemplateRef<HTMLElement>('box');
let aim: Place | null = null;
let sizes: ResizeObserver | undefined;

const find = (): HTMLElement | null =>
    box.value?.parentElement?.querySelector('[data-current="true"]') ?? null;

/** Measured without the sinking of a press, which is only drawn. */
const measure = (): Place | null => {
    const target = find();

    if (!target || target.offsetWidth === 0) {
        return null;
    }

    const place = {
        x: 0,
        y: 0,
        width: target.offsetWidth,
        height: target.offsetHeight,
    };

    for (
        let el: HTMLElement | null = target;
        el && el !== box.value?.parentElement;
        el = el.offsetParent as HTMLElement | null
    ) {
        place.x += el.offsetLeft;
        place.y += el.offsetTop;
    }

    return place;
};

const put = (place: Place | null, slide: boolean): void => {
    if (!box.value) {
        return;
    }

    const { style } = box.value;
    style.transition =
        slide && !lessMotion()
            ? ['translate', 'width', 'height']
                  .map((property) => `${property} 0.38s ${EASE}`)
                  .join()
            : 'none';
    // Nothing of its own when shown, so that it is hidden along with its page.
    style.visibility = place ? '' : 'hidden';

    if (place) {
        style.translate = `${place.x}px ${place.y}px`;
        style.width = `${place.width}px`;
        style.height = `${place.height}px`;
    }
};

const same = (a: Place | null, b: Place | null): boolean =>
    a?.x === b?.x &&
    a?.y === b?.y &&
    a?.width === b?.width &&
    a?.height === b?.height;

const follow = (slide: boolean): void => {
    const place = measure();

    if (!same(place, aim)) {
        put(place, slide && aim !== null);
        aim = place;
    }
};

watch(
    () => props.current,
    () => follow(true),
    { flush: 'post' },
);

onMounted(() => {
    const before = props.name ? left.get(props.name) : undefined;

    if (before && performance.now() - before.at < 1000) {
        put(before.place, false);
        aim = before.place;
        // Drawn there first, so that there is somewhere to slide from.
        void box.value?.offsetWidth;
        follow(true);
    } else {
        follow(false);
    }

    // The choices moved, rather than the choice: stay with it.
    sizes = new ResizeObserver(() => follow(false));
    sizes.observe(box.value!.parentElement!);
});

onBeforeUnmount(() => {
    sizes?.disconnect();

    if (props.name && box.value && aim) {
        const now = getComputedStyle(box.value);
        const [x, y = '0'] = now.translate.split(' ');

        left.set(props.name, {
            place: {
                x: parseFloat(x) || 0,
                y: parseFloat(y) || 0,
                width: parseFloat(now.width),
                height: parseFloat(now.height),
            },
            at: performance.now(),
        });
    }
});
</script>

<template>
    <span
        ref="box"
        class="pointer-events-none absolute top-0 left-0 -z-10"
        style="visibility: hidden"
        aria-hidden="true"
    ></span>
</template>
