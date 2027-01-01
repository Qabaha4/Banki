<script setup lang="ts">
import { ref } from 'vue'
import { reactiveOmit } from '@vueuse/core'
import SidebarMenuButtonChild, { type SidebarMenuButtonProps } from './SidebarMenuButtonChild.vue'
import { useSidebar } from './utils'

defineOptions({
  inheritAttrs: false,
})

const props = withDefaults(defineProps<SidebarMenuButtonProps & {
  /** Names the button while the sidebar is collapsed to icons. */
  tooltip?: string
}>(), {
  as: 'button',
  variant: 'default',
  size: 'default',
})

const { isMobile, state } = useSidebar()

const delegatedProps = reactiveOmit(props, 'tooltip')

// A label beside a fixed button needs no positioning library.
const place = ref<Record<string, string>>()

const show = (event: Event) => {
  if (!props.tooltip || state.value !== 'collapsed' || isMobile.value) {
    return
  }

  const button = (event.currentTarget as HTMLElement).getBoundingClientRect()
  const onRight = button.left > window.innerWidth / 2

  place.value = {
    top: `${button.top + button.height / 2}px`,
    ...(onRight
      ? { right: `${window.innerWidth - button.left + 8}px` }
      : { left: `${button.right + 8}px` }),
  }
}

const hide = () => (place.value = undefined)
</script>

<template>
  <SidebarMenuButtonChild
    v-bind="{ ...delegatedProps, ...$attrs }"
    @mouseenter="show"
    @mouseleave="hide"
    @focus="show"
    @blur="hide"
    @click="hide"
    @keydown.esc="hide"
  >
    <slot />
  </SidebarMenuButtonChild>

  <!-- The button already carries this name for screen readers. -->
  <Teleport v-if="place" to="body">
    <span
      aria-hidden="true"
      class="animate-in fade-in-0 pointer-events-none fixed z-50 w-fit -translate-y-1/2 rounded-md bg-primary px-3 py-1.5 text-xs text-primary-foreground"
      :style="place"
      data-test="sidebar-tip"
    >{{ tooltip }}</span>
  </Teleport>
</template>
