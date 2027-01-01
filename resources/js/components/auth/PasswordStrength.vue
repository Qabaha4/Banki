<script setup lang="ts">
/**
 * Advice while typing. The server only enforces the minimum length, so the
 * other checks raise the rating without blocking anything.
 */
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    password: string;
}>();

const { t } = useI18n();

const score = computed(() => {
    const value = props.password;

    if (value.length < 8) {
        return value.length ? 1 : 0;
    }

    const extras = [
        value.length >= 12,
        /\p{Ll}/u.test(value) && /\p{Lu}/u.test(value),
        /\d/.test(value),
        /[^\p{L}\d]/u.test(value),
    ].filter(Boolean).length;

    return extras >= 3 ? 4 : extras === 2 ? 3 : 2;
});

const label = computed(() =>
    score.value
        ? t(
              `password_field.strength_${['short', 'fair', 'good', 'strong'][score.value - 1]}`,
          )
        : t('password_field.password_hint'),
);
</script>

<template>
    <div class="grid gap-1.5">
        <div class="grid grid-cols-4 gap-1" aria-hidden="true">
            <span
                v-for="step in 4"
                :key="step"
                class="h-1 rounded-full transition-colors duration-300"
                :class="
                    step > score
                        ? 'bg-border'
                        : score === 1
                          ? 'bg-destructive'
                          : 'bg-primary'
                "
            ></span>
        </div>
        <p class="text-[0.8125rem] text-muted-foreground" aria-live="polite">
            {{ label }}
        </p>
    </div>
</template>
