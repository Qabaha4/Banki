<script setup lang="ts">
/** The app passcode, one box for each digit. */
import {
    PinInput,
    PinInputGroup,
    PinInputSlot,
} from '@/components/ui/pin-input';
import { shake } from '@/lib/motion';
import {
    computed,
    nextTick,
    onMounted,
    useId,
    useTemplateRef,
    watch,
} from 'vue';
import { useI18n } from 'vue-i18n';
import { usePasscodeLength } from '@/composables/usePasscodeLength';

const props = defineProps<{
    label: string;
    /** Sends the digits along with an ordinary form. */
    name?: string;
    hint?: string;
    /** Digits of a new passcode. Otherwise as many as the reader's own has. */
    length?: number;
    error?: string;
    disabled?: boolean;
    autofocus?: boolean;
    /** In the middle, for a window that asks for nothing else. */
    centered?: boolean;
}>();

const value = defineModel<string>({ default: '' });

// A password field shows each digit for a moment on phones, so the digits are
// typed into a text field drawn as discs. A browser that can't draw discs keeps
// the password field.
const drawsDiscs =
    typeof CSS !== 'undefined' && CSS.supports('-webkit-text-security', 'disc');

const { t } = useI18n();
const id = useId();
const boxes = useTemplateRef<HTMLElement>('boxes');

const { boxes: own } = usePasscodeLength();
const count = computed(() => props.length ?? own.value);

const digits = computed({
    get: () => [...value.value].map(Number),
    set: (typed) => (value.value = typed.join('').slice(0, count.value)),
});

const focus = (): void => {
    void nextTick(() => boxes.value?.querySelector('input')?.focus());
};

onMounted(() => {
    if (props.autofocus) {
        focus();
    }
});

// After a wrong passcode, start again from the first box. The same message a
// second time shows only in the boxes being emptied.
watch([() => props.error, value] as const, ([error, now], [before, was]) => {
    const emptied = now === '' && was.length === count.value;

    if (!error || (error === before && !emptied)) {
        return;
    }

    if (boxes.value) {
        shake(boxes.value);
    }

    if (now === '') {
        focus();
    }
});
</script>

<template>
    <div
        ref="boxes"
        role="group"
        class="grid gap-1.5"
        :class="{ 'text-center': centered }"
        :aria-labelledby="`${id}-label`"
        :aria-describedby="error || hint ? `${id}-help` : undefined"
    >
        <span :id="`${id}-label`" class="text-sm font-medium">{{ label }}</span>
        <input v-if="name" type="hidden" :name="name" :value="value" />
        <PinInput
            v-model="digits"
            type="number"
            dir="ltr"
            :mask="!drawsDiscs"
            :class="
                centered ? 'justify-center' : 'justify-start rtl:justify-end'
            "
        >
            <PinInputGroup
                class="w-full gap-1.5"
                :class="count > 4 ? 'max-w-72' : 'max-w-48'"
            >
                <PinInputSlot
                    v-for="(_, index) in count"
                    :key="index"
                    :index="index"
                    :disabled="disabled"
                    :aria-label="t('passcode.digit', { number: index + 1 })"
                    :aria-invalid="error ? true : undefined"
                    :class="{ '[-webkit-text-security:disc]': drawsDiscs }"
                    class="pub-input h-11 w-full min-w-0 rounded-lg border border-input bg-card text-base font-medium"
                />
            </PinInputGroup>
        </PinInput>
        <p
            v-if="error"
            :id="`${id}-help`"
            class="text-[0.8125rem] text-destructive"
            role="alert"
        >
            {{ error }}
        </p>
        <p
            v-else-if="hint"
            :id="`${id}-help`"
            class="text-[0.8125rem] text-muted-foreground"
        >
            {{ hint }}
        </p>
    </div>
</template>
