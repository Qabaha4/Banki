<script setup lang="ts">
import type { HTMLAttributes } from 'vue'
import { useI18n } from 'vue-i18n'
import { Button } from '@/components/ui/button'
import { PanelLeft } from '@lucide/vue'
import { useSidebar } from './utils'

const props = defineProps<{
  class?: HTMLAttributes['class']
}>()

const { t } = useI18n()
const { toggleSidebar } = useSidebar()
</script>

<template>
  <Button
    data-sidebar="trigger"
    data-slot="sidebar-trigger"
    variant="ghost"
    size="icon"
    :class="props.class"
    @click="toggleSidebar"
  >
    <PanelLeft />
    <span class="sr-only">{{ t('nav.toggle') }}</span>
  </Button>
</template>
