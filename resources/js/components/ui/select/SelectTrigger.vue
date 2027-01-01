<script setup lang="ts">
import { cn } from '@/lib/utils'
import { ChevronDown } from '@lucide/vue'
import { SelectTrigger, type SelectTriggerProps, useForwardProps } from 'reka-ui'
import { computed, type HTMLAttributes } from 'vue'

const props = defineProps<SelectTriggerProps & { class?: HTMLAttributes['class'] }>()

const delegatedProps = computed(() => {
  const { class: _, ...delegated } = props
  return delegated
})

const forwardedProps = useForwardProps(delegatedProps)
</script>

<template>
  <SelectTrigger
    v-bind="forwardedProps"
    :class="cn(
      'border-input bg-card placeholder:text-muted-foreground focus:border-ring focus:ring-ring/20 flex h-9 pointer-coarse:h-10 w-full items-center justify-between gap-2 rounded-lg border px-3 py-2 text-[0.9375rem] md:text-sm transition-[border-color,box-shadow] focus:outline-none focus:ring-[3px] disabled:cursor-not-allowed disabled:opacity-50 [&>span]:line-clamp-1 [&>span]:py-1 [&>span]:text-start aria-invalid:border-destructive aria-invalid:focus:ring-destructive/20',
      props.class,
    )"
  >
    <slot />
    <ChevronDown class="h-4 w-4 opacity-50" />
  </SelectTrigger>
</template>