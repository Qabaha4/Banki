<script lang="ts" setup>
import type { CalendarNextProps } from "reka-ui"
import type { HTMLAttributes } from "vue"
import { reactiveOmit } from "@vueuse/core"
import { ChevronRight } from "@lucide/vue"
import { CalendarNext, useForwardProps } from "reka-ui"
import { useI18n } from "vue-i18n"
import { cn } from "@/lib/utils"
import { buttonVariants } from '@/components/ui/button'

const { t } = useI18n()

const props = defineProps<CalendarNextProps & { class?: HTMLAttributes["class"] }>()

const delegatedProps = reactiveOmit(props, "class")

const forwardedProps = useForwardProps(delegatedProps)
</script>

<template>
  <CalendarNext
    data-slot="calendar-next-button"
    :aria-label="t('common.next_month')"
    :class="cn(
      buttonVariants({ variant: 'outline' }),
      'absolute end-1',
      'size-7 pointer-coarse:size-10 bg-transparent p-0 opacity-50 hover:opacity-100',
      props.class,
    )"
    v-bind="forwardedProps"
  >
    <slot>
      <ChevronRight class="size-4" />
    </slot>
  </CalendarNext>
</template>
