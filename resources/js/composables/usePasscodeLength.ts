import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const LONGEST = 6;
const SHORTEST = 4;

/** How many digits the reader's passcode has. */
export function usePasscodeLength() {
    const page = usePage();
    const known = computed(() => page.props.passcodeLength);

    return {
        /** Boxes to show. All of them for an older passcode of unknown length. */
        boxes: computed(() => known.value ?? LONGEST),
        /** Digits to enter before it can be sent. */
        needed: computed(() => known.value ?? SHORTEST),
    };
}
