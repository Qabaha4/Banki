<script setup lang="ts">
import { cn } from '@/lib/utils'
import { useI18n } from 'vue-i18n'
import { X } from '@lucide/vue'
import {
  DialogClose,
  DialogContent,
  type DialogContentEmits,
  type DialogContentProps,
  DialogPortal,
  useForwardPropsEmits,
} from 'reka-ui'
import { computed, type HTMLAttributes } from 'vue'
import DialogOverlay from './DialogOverlay.vue'

// The portal is the root here, so attributes are handed on by name.
defineOptions({ inheritAttrs: false })

const props = defineProps<DialogContentProps & { class?: HTMLAttributes['class'] }>()
const emits = defineEmits<DialogContentEmits>()

const delegatedProps = computed(() => {
  const { class: _, ...delegated } = props

  return delegated
})

const forwarded = useForwardPropsEmits(delegatedProps, emits)

const { t } = useI18n()

// A message can appear while a window is open. Pressing it is not leaving the window.
const keepOpenForMessages = (event: Event): void => {
  const pressed = (event as CustomEvent<{ originalEvent: Event }>).detail.originalEvent.target

  if (pressed instanceof Element && pressed.closest('[data-toast]')) {
    event.preventDefault()
  }
}

// What opened the window can be gone by now (a deleted row, a replaced button).
// The keyboard then carries on from the page, not from the top of the document.
const keepPlace = (): void => {
  setTimeout(() => {
    const lost = !document.activeElement || document.activeElement === document.body

    if (lost && !document.querySelector('[role="dialog"][data-state="open"]')) {
      document.getElementById('content')?.focus({ preventScroll: true })
    }
  })
}
</script>

<template>
  <DialogPortal>
    <DialogOverlay />
    <DialogContent
      data-slot="dialog-content"
      v-bind="{ ...$attrs, ...forwarded }"
      @interact-outside="keepOpenForMessages"
      @close-auto-focus="keepPlace"
      :class="
        cn(
          'bg-card fixed z-50 grid w-full grid-cols-1 gap-4 overflow-y-auto overscroll-contain border-border p-5 text-[0.9375rem] shadow-soft duration-200 dark:border data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0',
          // --below, --seen, --home and --middle are there while a keyboard is open: see lib/keyboard.ts.
          // Phones: a sheet that rises from the bottom, within reach of the thumb.
          // Its shadow is more of itself, for behind the bar on top of an iPhone keyboard.
          'max-sm:[box-shadow:0_8rem_0_0_var(--card)] max-sm:border-b-0 max-sm:dark:border-b-0 max-sm:inset-x-0 max-sm:bottom-(--below,0px) max-sm:max-h-[min(92dvh,var(--seen,100dvh)-0.5rem)] max-sm:rounded-t-field max-sm:pb-[calc(var(--home,env(safe-area-inset-bottom))+1.25rem)] max-sm:data-[state=closed]:slide-out-to-bottom max-sm:data-[state=open]:slide-in-from-bottom',
          // Larger screens: centred.
          'sm:top-(--middle,50%) sm:left-[50%] sm:max-h-[calc(var(--seen,100dvh)-1.5rem)] sm:max-w-lg sm:translate-x-[-50%] sm:translate-y-[-50%] sm:rounded-field sm:p-6 md:text-sm sm:data-[state=closed]:zoom-out-95 sm:data-[state=open]:zoom-in-95',
          props.class,
        )"
    >
      <slot />

      <DialogClose
        class="ring-offset-background focus:ring-ring data-[state=open]:bg-accent data-[state=open]:text-muted-foreground tap-area absolute top-3.5 end-3.5 flex size-9 items-center justify-center rounded-full bg-muted opacity-70 transition-opacity hover:opacity-100 focus:ring-2 focus:ring-offset-2 focus:outline-hidden disabled:pointer-events-none [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-4.5"
      >
        <X />
        <span class="sr-only">{{ t('common.close') }}</span>
      </DialogClose>
    </DialogContent>
  </DialogPortal>
</template>
