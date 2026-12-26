<script setup lang="ts">
import { Check } from 'lucide-vue-next'
import { t } from '@/Components/Calendar/dates'
import { COLOURS, courseOf, label, placeOf, timeOf, titleOf, type Entry } from './types'

// One line of the lists beside and under the calendar.
defineProps<{ entry: Entry; when?: string; dim?: boolean }>()
</script>

<template>
  <button type="button" class="nav-motion flex w-full cursor-pointer items-stretch gap-3.5 rounded-xl px-3 py-3 text-left transition-colors hover:bg-(--d-raised)/60" :class="dim && 'opacity-60'" :data-entry="entry.id">
    <span class="w-1 shrink-0 rounded-full" :style="{ background: COLOURS[entry.item.kind] }" aria-hidden="true"></span>
    <span class="min-w-0 flex-1">
      <span class="flex items-center justify-between gap-3 text-[13px] leading-relaxed text-(color:--d-muted)">
        <span class="min-w-0 truncate">{{ label(entry.item) }}</span><span class="shrink-0 tabular-nums">{{ when ? `${when} · ` : '' }}{{ timeOf(entry) }}</span>
      </span>
      <span class="text-[15px] leading-relaxed text-(color:--d-ink) line-clamp-2">{{ titleOf(entry.item) }}</span>
      <span v-if="entry.item.done" class="flex items-center gap-1.5 text-[13px] leading-relaxed text-(color:--d-done)"><Check class="size-3.5" :stroke-width="2.6" aria-hidden="true" />{{ t('ធ្វើរួចហើយ', 'Done') }}</span>
      <span v-else-if="placeOf(entry.item) || (courseOf(entry.item) && courseOf(entry.item) !== titleOf(entry.item))" class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ [placeOf(entry.item), courseOf(entry.item) !== titleOf(entry.item) ? courseOf(entry.item) : ''].filter(Boolean).join(' · ') }}</span>
    </span>
  </button>
</template>
