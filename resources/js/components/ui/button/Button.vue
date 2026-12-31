<script setup lang="ts">
import type { HTMLAttributes } from 'vue'
import { cn } from '@/lib/utils'
import { Check, LoaderCircle } from '@lucide/vue'
import { Primitive, type PrimitiveProps } from 'reka-ui'
import { type ButtonVariants, buttonVariants } from '.'

interface Props extends PrimitiveProps {
  variant?: ButtonVariants['variant']
  size?: ButtonVariants['size']
  class?: HTMLAttributes['class']
  /** Work it started is going on: a turning circle takes the place of its icon. */
  loading?: boolean
  /** That work has just finished: a tick, for a moment. */
  done?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  as: 'button',
})
</script>

<template>
  <Primitive
    v-if="asChild"
    data-slot="button"
    :as="as"
    as-child
    :class="cn(buttonVariants({ variant, size }), props.class)"
  >
    <slot />
  </Primitive>
  <Primitive
    v-else
    data-slot="button"
    :as="as"
    :class="cn(buttonVariants({ variant, size }), props.class)"
    :aria-busy="loading || undefined"
    :data-state-icon="loading || done ? '' : undefined"
  >
    <LoaderCircle v-if="loading" class="animate-spin" data-progress="going" aria-hidden="true" />
    <Check v-else-if="done" data-progress="done" aria-hidden="true" />
    <slot />
  </Primitive>
</template>
