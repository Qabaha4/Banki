import i18n from '@/i18n';
import { explainFailedDownload } from '@/lib/failedDownload';
import { progress } from '@inertiajs/vue3';
import {
    defineComponent,
    h,
    nextTick,
    ref,
    shallowRef,
    watch,
    type Component,
} from 'vue';

// Below this, a loading bar would only flash.
const PATIENCE_MS = 250;

/**
 * A window whose code is downloaded the first time it opens. Used like the
 * window itself, with the same props.
 */
export function onDemand<T extends Component>(
    load: () => Promise<{ default: T }>,
    model: 'open' | 'isOpen' = 'open',
): T {
    const loaded = shallowRef<T>();

    const download = async (): Promise<boolean> => {
        let waiting = false;
        const slow = setTimeout(() => {
            waiting = true;
            progress.start();
        }, PATIENCE_MS);

        try {
            loaded.value = (await load()).default;

            return true;
        } catch {
            void explainFailedDownload(i18n.global.t('common.open_failed'));

            return false;
        } finally {
            clearTimeout(slow);

            if (waiting) {
                progress.finish();
            }
        }
    };

    return defineComponent({
        inheritAttrs: false,
        props: { [model]: Boolean },
        emits: [`update:${model}`],
        setup(props, { attrs, emit, slots }) {
            const present = ref(false);
            const open = ref(false);
            const wanted = (): boolean => Boolean(props[model]);

            watch(
                wanted,
                async (value) => {
                    if (value && !loaded.value && !(await download())) {
                        emit(`update:${model}`, false);

                        return;
                    }

                    // It arrives closed, then opens, as if it had always been there.
                    if (value && !present.value) {
                        present.value = true;
                        await nextTick();
                    }

                    open.value = wanted();
                },
                { immediate: true },
            );

            return () =>
                present.value && loaded.value
                    ? h(
                          loaded.value,
                          {
                              ...attrs,
                              [model]: open.value,
                              [`onUpdate:${model}`]: (value: boolean) =>
                                  emit(`update:${model}`, value),
                          },
                          slots,
                      )
                    : null;
        },
    }) as unknown as T;
}
