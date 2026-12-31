<script setup lang="ts">
/** The calendar under a date button. Apart from it, to come only when opened. */
import { computed } from 'vue'
import type { DateValue } from 'reka-ui'
import { parseStringToDateValue } from 'reka-ui/date'
import { useFormatting } from '@/composables/useFormatting'
import { Calendar } from '@/components/ui/calendar'
import { Popover, PopoverContent } from '@/components/ui/popover'

const props = defineProps<{
  /** The button it belongs to. */
  anchor?: HTMLElement
  /** The chosen day, as yyyy-MM-dd. */
  day?: string
}>()

defineEmits<{ select: [day: string] }>()

const open = defineModel<boolean>('open', { required: true })

const { currentLocale } = useFormatting()

// The library reads the day into the calendar of the date it is shown.
const gregorian = { calendar: { identifier: 'gregory' } } as DateValue

const chosen = computed(() => props.day ? parseStringToDateValue(props.day, gregorian) : undefined)

// Without this the arrow to the month before comes first.
const focusDay = (event: Event) => {
  const day = (event.target as HTMLElement).querySelector<HTMLElement>('[data-selected]:not([data-outside-view]), [data-today]:not([data-outside-view])')

  if (day) {
    event.preventDefault()
    day.focus()
  }
}

// The button closes it by itself. Counting that press as one outside would
// close the calendar, only for the button to open it again.
const leaveToButton = (event: Event) => {
  if (props.anchor?.contains(event.target as Node)) {
    event.preventDefault()
  }
}

const returnToButton = (event: Event) => {
  event.preventDefault()

  if (document.activeElement === document.body || (event.target as HTMLElement).contains(document.activeElement)) {
    props.anchor?.focus()
  }
}
</script>

<template>
  <Popover v-model:open="open">
    <PopoverContent
      class="w-auto p-0"
      align="start"
      :reference="anchor"
      @open-auto-focus="focusDay"
      @interact-outside="leaveToButton"
      @close-auto-focus="returnToButton"
    >
      <!-- The value reads as yyyy-MM-dd. Going through a Date would shift it by a day west of London. -->
      <Calendar
        prevent-deselect
        :model-value="chosen"
        :locale="currentLocale"
        @update:model-value="(date) => date && $emit('select', date.toString().slice(0, 10))"
      />
      <slot />
    </PopoverContent>
  </Popover>
</template>
