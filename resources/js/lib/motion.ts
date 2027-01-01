/** The reader has asked their system for less motion. */
export const lessMotion = (): boolean =>
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

export const EASE = 'cubic-bezier(0.22, 1, 0.36, 1)';

const folded = (el: HTMLElement): Keyframe => {
    const parent = el.parentElement && getComputedStyle(el.parentElement);
    // Taking up its gap as well, where the parent has gaps.
    const gap = parent?.display === 'flex' ? parseFloat(parent.rowGap) || 0 : 0;

    return {
        height: 0,
        minHeight: 0,
        paddingBlock: 0,
        marginTop: `${-gap}px`,
        marginBottom: 0,
        opacity: 0,
        overflow: 'clip',
    };
};

const play = (
    el: HTMLElement,
    frames: Keyframe[],
    options: KeyframeAnimationOptions,
    done: () => void,
): void => {
    if (lessMotion()) {
        done();

        return;
    }

    const animation = el.animate(frames, { easing: EASE, ...options });
    animation.onfinish = animation.oncancel = done;
};

const height = (el: HTMLElement): Keyframe => ({
    height: `${el.offsetHeight}px`,
    overflow: 'clip',
});

/** Opens up from nothing, pushing what is below it down. */
export const unfold = (el: Element, done: () => void): void => {
    const box = el as HTMLElement;
    play(box, [folded(box), height(box)], { duration: 260 }, done);
};

/** Closes to nothing, and what is below it moves up. */
export const fold = (el: Element, done: () => void): void => {
    const box = el as HTMLElement;
    // On its way out it no longer takes focus or presses.
    box.inert = true;
    play(box, [height(box), folded(box)], { duration: 220 }, done);
};

/** Shakes its head: that was not right. */
export const shake = (el: Element): void => {
    if (!lessMotion()) {
        el.animate(
            {
                translate: [
                    '0',
                    '-0.375rem',
                    '0.3rem',
                    '-0.2rem',
                    '0.1rem',
                    '0',
                ],
            },
            { duration: 380, easing: 'ease-out' },
        );
    }
};

/** Comes up into place, the ones further down a moment later. */
export const rise = (el: Element, order: number, done: () => void): void =>
    play(
        el as HTMLElement,
        [{ opacity: 0, translate: '0 0.5rem' }, {}],
        {
            duration: 280,
            delay: Math.min(order, 8) * 25,
            fill: 'backwards',
        },
        done,
    );
