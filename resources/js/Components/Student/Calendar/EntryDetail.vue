<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowRight, CalendarPlus, Check, Clock, GraduationCap, MapPin, Repeat, Video, X } from 'lucide-vue-next'
import { dayName, longDate, nowParts, shortDate, t, weekday } from '@/Components/Calendar/dates'
import { i18n } from '@/Services/i18n'
import { useDialog } from '@/composables/useDialog'
import { COLOURS, GLYPHS, courseOf, isLate, label, placeOf, teacherOf, timeOf, titleOf, type Entry } from './types'

// Everything about one class, exam or due date.
const props = defineProps<{ entry: Entry | null; mayOpen: (href: string) => boolean }>()
const emit = defineEmits<{ close: [] }>()
const panel = ref<HTMLElement | null>(null)
useDialog(computed(() => !!props.entry), panel, () => emit('close'))

const go = computed(() => {
  const item = props.entry?.item
  if (!item?.href || !props.mayOpen(item.href)) return ''
  return item.kind === 'quiz' ? t('បើកកម្រងសំណួរ', 'Open the quiz') : item.href.includes('/assignments/') ? t('បើកកិច្ចការ', 'Open the assignment') : t('មើលវគ្គសិក្សា', 'View the course')
})
const file = computed(() => (props.entry ? `/student/calendar/export?item=${encodeURIComponent(props.entry.item.key)}&lang=${i18n.locale.value}` : ''))
const rows = computed(() => {
  const e = props.entry
  if (!e) return []
  return [
    { icon: Clock, text: `${longDate(e.date)}`, more: timeOf(e) },
    ...(placeOf(e.item) ? [{ icon: e.item.online ? Video : MapPin, text: placeOf(e.item), more: e.item.online && !e.item.link ? t('តំណចូលរៀនមិនទាន់មាន', 'The link is not there yet') : '' }] : []),
    ...(teacherOf(e.item) ? [{ icon: GraduationCap, text: teacherOf(e.item), more: '' }] : []),
    ...(e.item.until ? [{ icon: Repeat, text: t(`រៀងរាល់ថ្ងៃ${dayName(weekday(e.date))}`, `Every ${dayName(weekday(e.date))}`), more: t(`រហូតដល់ ${shortDate(e.item.until)} ${e.item.until.slice(0, 4)}`, `Until ${shortDate(e.item.until)} ${e.item.until.slice(0, 4)}`) }] : []),
  ]
})
</script>

<template>
  <div v-if="entry" class="fixed inset-0 z-[80] flex items-end justify-center bg-black/60 sm:items-center sm:p-6" @click.self="emit('close')">
    <div ref="panel" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="entry-title" class="custom-scrollbar max-h-[88dvh] w-full overflow-y-auto rounded-t-[20px] border border-(--d-line) bg-(--d-panel) text-(color:--d-ink) outline-none sm:max-w-[520px] sm:rounded-[20px]">
      <span class="block h-1.5" :style="{ background: COLOURS[entry.item.kind] }" aria-hidden="true"></span>
      <div class="p-5 sm:p-7">
        <div class="flex items-start justify-between gap-4">
          <p class="flex items-center gap-3 text-[15px] leading-relaxed text-(color:--d-muted)"><img :src="GLYPHS[entry.item.kind]" alt="" width="44" height="44" class="size-11 shrink-0" />{{ label(entry.item) }}</p>
          <button type="button" class="-mr-2 grid size-11 shrink-0 cursor-pointer place-items-center rounded-full text-(color:--d-muted) hover:bg-(--d-raised)" :aria-label="t('បិទ', 'Close')" @click="emit('close')"><X class="size-5" aria-hidden="true" /></button>
        </div>
        <h2 id="entry-title" class="mt-3 text-2xl font-normal leading-[1.6]">{{ titleOf(entry.item) }}</h2>
        <p v-if="courseOf(entry.item) && courseOf(entry.item) !== titleOf(entry.item)" class="mt-1 text-[15px] leading-relaxed text-(color:--d-muted)">{{ courseOf(entry.item) }}</p>
        <p v-if="entry.item.done" class="mt-2 inline-flex items-center gap-1.5 text-sm text-(color:--d-done)"><Check class="size-4" :stroke-width="2.6" aria-hidden="true" />{{ t('ធ្វើរួចហើយ', 'Done') }}</p>
        <p v-else-if="isLate(entry, nowParts())" class="mt-2 text-sm text-[#c22744] dark:text-[#ff8b9c]">{{ t('ហួសកំណត់ មិនទាន់ប្រគល់', 'Past due, not handed in') }}</p>

        <ul class="mt-6 space-y-4">
          <li v-for="(row, i) in rows" :key="i" class="flex items-start gap-3.5">
            <component :is="row.icon" class="mt-1 size-[18px] shrink-0 text-(color:--d-muted)" :stroke-width="1.8" aria-hidden="true" />
            <span><span class="block text-[15px] leading-relaxed">{{ row.text }}</span><span v-if="row.more" class="block text-sm leading-relaxed tabular-nums text-(color:--d-muted)">{{ row.more }}</span></span>
          </li>
        </ul>
        <p v-if="entry.item.note" class="mt-6 whitespace-pre-line border-t border-(--d-line) pt-5 text-[15px] leading-relaxed text-(color:--d-muted)">{{ entry.item.note }}</p>

        <div class="mt-7 flex flex-wrap gap-2.5">
          <a v-if="entry.item.link" :href="entry.item.link" target="_blank" rel="noopener noreferrer" class="dash-solid h-11 px-5 text-sm"><Video class="size-4" aria-hidden="true" />{{ t('ចូលរៀនអនឡាញ', 'Join online') }}</a>
          <Link v-if="go" :href="entry.item.href!" class="h-11 px-5 text-sm" :class="entry.item.link ? 'dash-outline' : 'dash-solid'">{{ go }}<ArrowRight class="size-4" aria-hidden="true" /></Link>
          <a :href="file" download class="dash-outline h-11 px-5 text-sm"><CalendarPlus class="size-4" aria-hidden="true" />{{ t('ដាក់ក្នុងប្រតិទិនទូរស័ព្ទ', 'Add to my calendar') }}</a>
        </div>
      </div>
    </div>
  </div>
</template>
