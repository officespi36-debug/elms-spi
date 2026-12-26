<script setup lang="ts">
import { Check } from 'lucide-vue-next'
import { t } from '@/Components/Calendar/dates'
import { GLYPHS, courseOf, label, placeOf, timeOf, titleOf, type Entry } from './types'

// One line of the lists beside and under the calendar.
defineProps<{ entry: Entry; when?: string; dim?: boolean; late?: boolean }>()
</script>

<template>
  <button type="button" class="nav-motion flex w-full cursor-pointer items-start gap-3.5 rounded-xl px-3 py-3 text-left transition-colors hover:bg-(--d-raised)/60" :data-entry="entry.id">
    <img :src="GLYPHS[entry.item.kind]" alt="" width="32" height="32" class="mt-1 size-8 shrink-0" :class="dim && 'opacity-60'" />
    <span class="min-w-0 flex-1">
      <span class="flex items-center justify-between gap-3 text-[13px] leading-relaxed text-(color:--d-muted)">
        <span class="min-w-0 truncate">{{ label(entry.item) }}</span><span class="shrink-0 tabular-nums">{{ when ? `${when} · ` : '' }}{{ timeOf(entry) }}</span>
      </span>
      <span class="text-[15px] leading-relaxed text-(color:--d-ink) line-clamp-2">{{ titleOf(entry.item) }}</span>
      <span v-if="entry.item.done" class="flex items-center gap-1.5 text-[13px] leading-relaxed text-(color:--d-done)"><Check class="size-3.5" :stroke-width="2.6" aria-hidden="true" />{{ t('ធ្វើរួចហើយ', 'Done') }}</span>
      <span v-else-if="typeof entry.item.received === 'number'" class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ t(`បានប្រគល់ ${entry.item.received}`, `${entry.item.received} handed in`) }} · {{ courseOf(entry.item) }}</span>
      <span v-else-if="late" class="block text-[13px] leading-relaxed text-[#c22744] dark:text-[#ff8b9c]">{{ t('ហួសកំណត់', 'Past due') }}</span>
      <span v-else-if="placeOf(entry.item) || (courseOf(entry.item) && courseOf(entry.item) !== titleOf(entry.item))" class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ [placeOf(entry.item), courseOf(entry.item) !== titleOf(entry.item) ? courseOf(entry.item) : ''].filter(Boolean).join(' · ') }}</span>
    </span>
  </button>
</template>
