import { useIntervalFn } from '@vueuse/core';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';

/** What to say when a passcode is refused, counting down after too many tries. */
export function usePasscodeError() {
    const { t } = useI18n();

    const message = ref('');
    /** Seconds until another try is allowed. */
    const wait = ref(0);

    const { pause, resume } = useIntervalFn(
        () => {
            wait.value -= 1;

            if (wait.value <= 0) {
                pause();
            }
        },
        1000,
        { immediate: false },
    );

    const error = computed(() =>
        wait.value > 0
            ? t('passcode.too_many_attempts', {
                  time: `${Math.floor(wait.value / 60)}:${String(wait.value % 60).padStart(2, '0')}`,
              })
            : message.value,
    );

    const refuse = (errors: Record<string, string>): void => {
        if (errors.passcode === 'too_many_attempts') {
            wait.value = parseInt(errors.passcode_retry_after, 10) || 60;
            resume();
        } else {
            message.value = t('passcode.invalid');
        }
    };

    const clear = (): void => {
        message.value = '';
    };

    return { error, wait, refuse, clear };
}
