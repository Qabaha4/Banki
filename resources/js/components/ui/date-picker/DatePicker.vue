<script setup lang="ts">
import { computed, ref, useTemplateRef } from 'vue'
import { Calendar as CalendarIcon } from '@lucide/vue'
import { cn } from '@/lib/utils'
import { useFormatting } from '@/composables/useFormatting'
import { Button } from '@/components/ui/button'
import { onDemand } from '@/lib/onDemand'

const CalendarPopover = onDemand(() => import('./CalendarPopover.vue'))

const isIOS = computed(() => {
  if (typeof navigator === 'undefined' || typeof navigator.userAgent !== 'string') return false
  return /iPad|iPhone|iPod/.test(navigator.userAgent) ||
         (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)
})

interface Props {
  modelValue?: string
  /** What the date is for, read out along with it. */
  label?: string
  placeholder?: string
  disabled?: boolean
  class?: string
}

interface Emits {
  (e: 'update:modelValue', value: string): void
}

const props = withDefaults(defineProps<Props>(), {
  placeholder: 'Pick a date',
  disabled: false,
})

const emit = defineEmits<Emits>()

const open = ref(false)
const button = useTemplateRef<InstanceType<typeof Button>>('button')
const { formatDate } = useFormatting()

const displayValue = computed(() => {
  return props.modelValue ? formatDate(`${props.modelValue}T12:00:00`) : props.placeholder
})

function select(day: string) {
  emit('update:modelValue', day)
  open.value = false
}

const nativeValue = computed({
  get: () => props.modelValue || '',
  set: (val: string) => {
    emit('update:modelValue', val)
  }
})
</script>

<template>
  <!-- iOS: native date input -->
  <div v-if="isIOS" class="relative min-w-0">
    <input
      v-model="nativeValue"
      type="date"
      data-slot="input"
      :aria-label="label"
      :disabled="disabled"
      :class="cn(
        'file:text-foreground placeholder:text-muted-foreground selection:bg-primary selection:text-primary-foreground flex h-9 pointer-coarse:h-10 w-full max-w-full min-w-0 rounded-lg border bg-card px-3 py-1 text-base transition-[color,box-shadow] outline-none file:inline-flex file:h-7 file:border-0 file:bg-transparent file:text-sm file:font-medium disabled:pointer-events-none disabled:cursor-not-allowed disabled:opacity-50 md:pointer-fine:text-sm',
        'appearance-none border-input focus-visible:border-ring focus-visible:ring-ring/20 focus-visible:ring-[3px]',
        'ps-9.5',
        props.class,
      )"
    />
    <CalendarIcon class="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2" aria-hidden="true" />
    <!-- An iPhone leaves an empty date blank. -->
    <span
      v-if="!nativeValue"
      class="pointer-events-none absolute inset-y-0 start-9.5 end-2 flex items-center text-muted-foreground"
      aria-hidden="true"
    >
      <span class="truncate py-1">{{ displayValue }}</span>
    </span>
  </div>

  <!-- Other OS: custom popover picker -->
  <template v-else>
    <Button
      ref="button"
      type="button"
      variant="outline"
      aria-haspopup="dialog"
      :aria-label="label && `${label}: ${displayValue}`"
      :aria-expanded="open"
      :class="cn(
        'w-full justify-start rounded-lg border border-input bg-card px-3 text-start has-[>svg]:px-3 font-normal hover:bg-muted',
        !modelValue && 'text-muted-foreground',
        props.class
      )"
      :disabled="disabled"
      @click="open = !open"
    >
      <CalendarIcon aria-hidden="true" />
      <span class="truncate">{{ displayValue }}</span>
    </Button>
    <CalendarPopover v-model:open="open" :anchor="button?.$el" :day="modelValue" @select="select" />
  </template>
</template>
