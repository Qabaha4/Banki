<script setup lang="ts">
import { computed, ref, useTemplateRef, watch } from 'vue'
import { Calendar as CalendarIcon, Clock } from '@lucide/vue'
import { useI18n } from 'vue-i18n'
import { dayOf, momentOf, timeOf } from '@/lib/dates'
import { onDemand } from '@/lib/onDemand'
import { cn } from '@/lib/utils'
import { useFormatting } from '@/composables/useFormatting'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'

const CalendarPopover = onDemand(() => import('@/components/ui/date-picker/CalendarPopover.vue'))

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
  placeholder: 'Pick a date and time',
  disabled: false,
})

const emit = defineEmits<Emits>()

const open = ref(false)
const button = useTemplateRef<InstanceType<typeof Button>>('button')
const { t } = useI18n()
const { formatDate } = useFormatting()

// The value travels as an ISO moment; people see it on their own clock.
const day = ref('')
const time = ref('')

watch(() => props.modelValue, (value) => {
  const date = value ? new Date(value) : undefined
  const known = date && !Number.isNaN(date.getTime())

  day.value = known ? dayOf(date) : ''
  time.value = known ? timeOf(date) : '12:00'
}, { immediate: true })

const displayValue = computed(() => {
  const moment = momentOf(day.value, time.value)

  return moment ? `${formatDate(moment.toISOString())}, ${time.value}` : props.placeholder
})

const send = () => {
  emit('update:modelValue', momentOf(day.value, time.value)?.toISOString() ?? '')
}

const selectDay = (value: string) => {
  day.value = value
  send()
}

// While a time is half typed the field reads empty; the last one stands until then.
const typedTime = computed({
  get: () => time.value,
  set: (value: string) => {
    if (value) {
      time.value = value
      send()
    }
  }
})

const setCurrentDateTime = () => {
  const now = new Date()
  day.value = dayOf(now)
  time.value = timeOf(now)
  send()
  open.value = false
}

const nativeValue = computed({
  get: () => day.value ? `${day.value}T${time.value}` : '',
  set: (value: string) => {
    [day.value = '', time.value = '12:00'] = value ? value.split('T') : []
    send()
  }
})
</script>

<template>
  <!-- iOS: native datetime-local input -->
  <div v-if="isIOS" class="relative min-w-0">
    <input
      v-model="nativeValue"
      type="datetime-local"
      data-slot="input"
      :aria-label="label"
      :disabled="disabled"
      :class="cn(
        'file:text-foreground placeholder:text-muted-foreground selection:bg-primary selection:text-primary-foreground flex h-9 pointer-coarse:h-10 w-full min-w-0 rounded-lg border bg-card px-3 py-1 text-base transition-[color,box-shadow] outline-none file:inline-flex file:h-7 file:border-0 file:bg-transparent file:text-sm file:font-medium disabled:pointer-events-none disabled:cursor-not-allowed disabled:opacity-50 md:pointer-fine:text-sm',
        'appearance-none border-input focus-visible:border-ring focus-visible:ring-ring/20 focus-visible:ring-[3px]',
        props.class,
      )"
    />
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
        'w-full justify-start rounded-lg border border-input bg-card px-4 text-start font-normal hover:bg-muted',
        !day && 'text-muted-foreground',
        props.class
      )"
      :disabled="disabled"
      @click="open = !open"
    >
      <CalendarIcon aria-hidden="true" />
      <span class="truncate">{{ displayValue }}</span>
    </Button>
    <CalendarPopover v-model:open="open" :anchor="button?.$el" :day="day" @select="selectDay">
      <div class="space-y-2 border-t p-3">
        <Label class="text-sm font-medium flex items-center gap-2">
          <Clock class="h-4 w-4" />
          {{ t('common.time') }}
        </Label>
        <div class="flex items-center gap-2">
          <Input
            v-model="typedTime"
            type="time"
            class="flex-1"
            :aria-label="t('common.time')"
          />
          <Button
            variant="outline"
            size="sm"
            class="px-3"
            type="button"
            @click="setCurrentDateTime"
          >
            {{ t('common.now') }}
          </Button>
        </div>
      </div>
    </CalendarPopover>
  </template>
</template>
