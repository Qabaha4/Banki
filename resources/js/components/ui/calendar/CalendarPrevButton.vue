<script lang="ts" setup>
import type { CalendarPrevProps } from "reka-ui"
import type { HTMLAttributes } from "vue"
import { reactiveOmit } from "@vueuse/core"
import { ChevronLeft } from "@lucide/vue"
import { CalendarPrev, useForwardProps } from "reka-ui"
import { useI18n } from "vue-i18n"
import { cn } from "@/lib/utils"
import { buttonVariants } from '@/components/ui/button'

const { t } = useI18n()

const props = defineProps<CalendarPrevProps & { class?: HTMLAttributes["class"] }>()

const delegatedProps = reactiveOmit(props, "class")

const forwardedProps = useForwardProps(delegatedProps)
</script>

<template>
  <CalendarPrev
    data-slot="calendar-prev-button"
    :aria-label="t('common.previous_month')"
    :class="cn(
      buttonVariants({ variant: 'outline' }),
      'absolute start-1',
      'size-7 pointer-coarse:size-10 bg-transparent p-0 opacity-50 hover:opacity-100',
      props.class,
    )"
    v-bind="forwardedProps"
  >
    <slot>
      <ChevronLeft class="size-4" />
    </slot>
  </CalendarPrev>
</template>
