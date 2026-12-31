<script setup lang="ts">
import { ArrowBigUp, Check, Eye, EyeOff } from '@lucide/vue';
import { computed, ref, type Component } from 'vue';
import { useI18n } from 'vue-i18n';

defineOptions({ inheritAttrs: false });

const props = withDefaults(
    defineProps<{
        name: string;
        /** When two forms on a page share a field name. */
        id?: string;
        /** What the field starts with. */
        initial?: string;
        label: string;
        type?: 'text' | 'email' | 'password';
        icon?: Component;
        error?: string;
        hint?: string;
        /** Keeps a plain text field left to right, for codes. */
        code?: boolean;
        /** Shows the hint as something that has been satisfied. */
        confirmed?: boolean;
    }>(),
    {
        type: 'text',
        id: undefined,
        initial: undefined,
        icon: undefined,
        error: undefined,
        hint: undefined,
    },
);

const { t } = useI18n();
const fieldId = computed(() => props.id ?? props.name);
const revealed = ref(false);
const capsLock = ref(false);

const inputType = computed(() =>
    props.type === 'password' && revealed.value ? 'text' : props.type,
);

// Addresses and passwords are typed left to right, even on Arabic pages.
const direction = computed(() =>
    props.type === 'text' && !props.code ? undefined : 'ltr',
);

const describedBy = computed(() => {
    if (props.error) {
        return `${fieldId.value}-error`;
    }

    return props.hint ? `${fieldId.value}-hint` : undefined;
});

const checkCapsLock = (event: Event): void => {
    if (props.type === 'password' && event instanceof KeyboardEvent) {
        capsLock.value = event.getModifierState?.('CapsLock') ?? false;
    }
};
</script>

<template>
    <div class="grid gap-1.5">
        <label :for="fieldId" class="text-sm font-medium">{{ label }}</label>

        <div class="group relative" :dir="direction">
            <component
                :is="icon"
                v-if="icon"
                class="pointer-events-none absolute start-3 top-3 size-4 text-muted-foreground transition-colors duration-200 group-focus-within:text-primary"
                aria-hidden="true"
            />
            <input
                :id="fieldId"
                :name="name"
                :value.attr="initial"
                :type="inputType"
                class="pub-input h-10 w-full min-w-0 rounded-lg border border-input bg-card px-4 text-base read-only:bg-muted read-only:text-muted-foreground aria-invalid:border-destructive sm:pointer-fine:text-sm"
                :class="{ 'ps-10': icon, 'pe-11': type === 'password' }"
                :aria-invalid="error ? true : undefined"
                :aria-describedby="describedBy"
                v-bind="$attrs"
                @keydown="checkCapsLock"
                @keyup="checkCapsLock"
                @blur="capsLock = false"
            />
            <button
                v-if="type === 'password'"
                type="button"
                class="absolute end-1 top-0 flex size-10 cursor-pointer items-center justify-center rounded-md text-muted-foreground transition-colors duration-200 hover:text-foreground"
                :aria-label="
                    t(
                        revealed
                            ? 'password_field.hide_password'
                            : 'password_field.show_password',
                    )
                "
                :aria-pressed="revealed"
                :aria-controls="fieldId"
                @click="revealed = !revealed"
            >
                <EyeOff v-if="revealed" class="size-4" aria-hidden="true" />
                <Eye v-else class="size-4" aria-hidden="true" />
            </button>
        </div>

        <p
            v-if="capsLock"
            class="flex items-center gap-1.5 text-[0.8125rem] text-muted-foreground"
            role="status"
        >
            <ArrowBigUp class="size-3.5" aria-hidden="true" />
            {{ t('password_field.caps_lock') }}
        </p>

        <p
            v-if="error"
            :id="`${fieldId}-error`"
            class="text-[0.8125rem] text-destructive"
            role="alert"
        >
            {{ error }}
        </p>
        <p
            v-else-if="hint"
            :id="`${fieldId}-hint`"
            class="flex items-center gap-1.5 text-[0.8125rem]"
            :class="confirmed ? 'text-primary' : 'text-muted-foreground'"
        >
            <Check v-if="confirmed" class="size-3.5" aria-hidden="true" />
            {{ hint }}
        </p>

        <slot />
    </div>
</template>
