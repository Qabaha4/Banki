import type { Account } from '@/types/ledger';
import { computed, ref, watch } from 'vue';

/** An account's balance, covered until asked for when its owner hides it. */
export function useCoveredBalance(account: () => Account) {
    const covered = ref(account().hide_balance ?? false);
    const asking = ref(false);
    let asked = false;

    watch(
        () => account().hide_balance,
        (hidden) => (covered.value = hidden ?? false),
    );

    // Asked for with the passcode, so uncovered as soon as it arrives.
    watch(
        () => account().balance,
        (balance) => {
            if (asked && balance !== null) {
                asked = false;
                covered.value = false;
            }
        },
    );

    const shown = computed(() => (covered.value ? null : account().balance));

    /** Hidden and not sent: the passcode brings it. */
    const withheld = computed(
        () => !!account().hide_balance && account().balance === null,
    );

    const canUncover = computed(() => !!account().hide_balance);

    const toggle = (): void => {
        if (withheld.value) {
            asked = true;
            asking.value = true;
        } else {
            covered.value = !covered.value;
        }
    };

    return { covered, shown, canUncover, asking, toggle };
}
