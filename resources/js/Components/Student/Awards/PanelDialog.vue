<script setup lang="ts">
import { computed, ref } from 'vue'
import { X } from 'lucide-vue-next'
import { t } from '@/Components/Student/Lab/work'
import { useDialog } from '@/composables/useDialog'

// A dialog with a picture, a title and a close button. On a phone it comes from the bottom.
const props = defineProps<{ open: boolean; title: string; note?: string; image?: string; wide?: boolean }>()
const emit = defineEmits<{ close: [] }>()
const panel = ref<HTMLElement | null>(null)
useDialog(computed(() => props.open), panel, () => emit('close'))
</script>

<template>
  <div v-if="open" class="fixed inset-0 z-[80] flex items-end justify-center bg-black/60 sm:items-center sm:p-6 notranslate" translate="no" @click.self="emit('close')">
    <div ref="panel" tabindex="-1" role="dialog" aria-modal="true" :aria-label="title" class="flex max-h-[92dvh] w-full flex-col overflow-hidden rounded-t-[22px] border border-(--d-line) bg-(--d-panel) text-(color:--d-ink) outline-none sm:rounded-[22px]" :class="wide ? 'sm:max-w-[980px]' : 'sm:max-w-[600px]'">
      <div class="flex items-center gap-3.5 border-b border-(--d-line) py-4 pl-5 pr-3 sm:pl-7 sm:pr-4">
        <img v-if="image" :src="image" alt="" width="40" height="40" class="size-9 shrink-0 object-contain sm:size-10" />
        <div class="min-w-0 flex-1"><h2 class="text-lg font-medium leading-relaxed line-clamp-2">{{ title }}</h2><p v-if="note" class="truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ note }}</p></div>
        <button type="button" class="grid size-11 shrink-0 cursor-pointer place-items-center rounded-full text-(color:--d-muted) transition-colors hover:bg-(--d-raised) hover:text-(color:--d-ink)" :aria-label="t('បិទ', 'Close')" @click="emit('close')"><X class="size-5" aria-hidden="true" /></button>
      </div>
      <div class="custom-scrollbar min-h-0 flex-1 overflow-y-auto px-5 py-5 sm:px-7"><slot /></div>
      <div v-if="$slots.actions" class="flex flex-col gap-2.5 border-t border-(--d-line) px-5 py-4 sm:flex-row sm:flex-wrap sm:px-7"><slot name="actions" /></div>
    </div>
  </div>
</template>
