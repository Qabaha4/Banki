<script setup lang="ts">
/**
 * A list that shows what changed: one that is added opens up, one that is
 * removed closes. When the whole list changes, the new one rises into place.
 */
import { fold, rise, unfold } from '@/lib/motion';
import { watch } from 'vue';

const props = withDefaults(
    defineProps<{
        /** The key of each item, in order. */
        keys: (string | number)[];
        tag?: string;
        /** Also when the page opens. */
        appear?: boolean;
    }>(),
    { tag: 'div' },
);

/** More than this at once is another list rather than a change to this one. */
const FEW = 2;

let few = false;
let order = 0;

// Before the list itself is drawn again.
watch(
    () => props.keys,
    (now, before) => {
        const was = new Set(before);
        const is = new Set(now);
        const changes =
            now.filter((key) => !was.has(key)).length +
            before.filter((key) => !is.has(key)).length;

        few = changes <= FEW;
        order = 0;
    },
);

const enter = (el: Element, done: () => void): void =>
    few ? unfold(el, done) : rise(el, order++, done);

const leave = (el: Element, done: () => void): void =>
    few ? fold(el, done) : done();
</script>

<template>
    <TransitionGroup
        :tag="tag"
        :css="false"
        :appear="appear"
        @enter="enter"
        @leave="leave"
    >
        <slot />
    </TransitionGroup>
</template>
