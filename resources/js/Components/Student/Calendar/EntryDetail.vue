<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowRight, CalendarPlus, Check, Clock, Video, X } from 'lucide-vue-next'
import { dayOf, daysBetween, longDate, monthName, nowParts, shortDate, t } from '@/Components/Calendar/dates'
import { i18n } from '@/Services/i18n'
import { useDialog } from '@/composables/useDialog'
import { COLOURS, courseOf, GLYPHS, isLate, label, placeOf, teacherOf, timeOf, titleOf, type Entry } from './types'

// Everything about one class, exam or due date.
const props = defineProps<{ entry: Entry | null; mayOpen?: (href: string) => boolean; exportUrl?: string }>()
const emit = defineEmits<{ close: [] }>()
const panel = ref<HTMLElement | null>(null)
useDialog(computed(() => !!props.entry), panel, () => emit('close'))

const go = computed(() => {
  const item = props.entry?.item
  if (!item?.href || !props.mayOpen?.(item.href)) return ''
  return item.kind === 'quiz' ? t('បើកកម្រងសំណួរ', 'Open the quiz') : item.href.includes('/assignments/') ? t('បើកកិច្ចការ', 'Open the assignment') : t('មើលវគ្គសិក្សា', 'View the course')
})
const file = computed(() => (props.entry ? `${props.exportUrl ?? '/student/calendar/export'}?item=${encodeURIComponent(props.entry.item.key)}&lang=${i18n.locale.value}` : ''))

const now = computed(() => (props.entry ? nowParts() : { date: '', time: '' }))
const over = computed(() => { const e = props.entry; return !!e && (e.date < now.value.date || (e.date === now.value.date && !!e.time && (e.end || e.time) <= now.value.time)) })
/** How it stands: done, late, over, or how long there is left. */
const state = computed(() => {
  const e = props.entry
  if (!e) return { text: '', tone: '' }
  if (e.item.done) return { text: t('ធ្វើរួចហើយ', 'Done'), tone: 'is-done' }
  const days = daysBetween(now.value.date, e.date)
  if (isLate(e, now.value)) return { text: days ? t(`ហួសកំណត់ ${-days} ថ្ងៃ`, `${-days} ${days === -1 ? 'day' : 'days'} late`) : t('ហួសកំណត់', 'Past due'), tone: 'is-late' }
  if (over.value) return { text: t('កន្លងហើយ', 'Over'), tone: '' }
  if (days < 2) return { text: days ? t('ស្អែក', 'Tomorrow') : t('ថ្ងៃនេះ', 'Today'), tone: 'is-soon' }
  return { text: t(`${days} ថ្ងៃទៀត`, `In ${days} days`), tone: '' }
})
const facts = computed(() => {
  const item = props.entry?.item
  if (!item) return []
  return [
    { name: t('កន្លែង', 'Place'), value: placeOf(item), more: item.online && !item.link ? t('តំណចូលរៀនមិនទាន់មាន', 'The link is not there yet') : '' },
    { name: t('សាស្ត្រាចារ្យ', 'Teacher'), value: teacherOf(item), more: '' },
    { name: t('រៀងរាល់សប្តាហ៍', 'Every week'), value: item.until ? t(`រហូតដល់ ${shortDate(item.until)} ${item.until.slice(0, 4)}`, `Until ${shortDate(item.until)} ${item.until.slice(0, 4)}`) : '', more: '' },
  ].filter(fact => fact.value)
})
// What is over for good is of no use in a phone's calendar.
const mayKeep = computed(() => !over.value || (!!props.entry?.item.until && props.entry.item.until >= now.value.date))
const sameTitle = computed(() => !!props.entry && courseOf(props.entry.item) === titleOf(props.entry.item))
</script>

<template>
  <div v-if="entry" class="fixed inset-0 z-[80] flex items-end justify-center bg-black/60 sm:items-center sm:p-6 notranslate" translate="no" @click.self="emit('close')">
    <div ref="panel" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="entry-title" class="flex max-h-[88dvh] w-full flex-col overflow-hidden rounded-t-[22px] border border-(--d-line) bg-(--d-panel) text-(color:--d-ink) outline-none sm:max-w-[500px] sm:rounded-[22px]" :style="{ '--k': COLOURS[entry.item.kind] }">
      <div class="head flex items-center gap-3.5 py-4 pl-5 pr-3 sm:pl-7 sm:pr-4">
        <img :src="GLYPHS[entry.item.kind]" alt="" width="40" height="40" class="size-10 shrink-0" />
        <p class="min-w-0 flex-1 text-[15px] leading-relaxed">{{ label(entry.item) }}</p>
        <span class="state" :class="state.tone" data-state><Check v-if="entry.item.done" class="size-3.5" :stroke-width="3" aria-hidden="true" />{{ state.text }}</span>
        <button type="button" class="grid size-11 shrink-0 cursor-pointer place-items-center rounded-full text-(color:--d-muted) transition-colors hover:bg-(--d-raised) hover:text-(color:--d-ink)" :aria-label="t('បិទ', 'Close')" @click="emit('close')"><X class="size-5" aria-hidden="true" /></button>
      </div>

      <div class="custom-scrollbar min-h-0 flex-1 overflow-y-auto px-5 pb-6 pt-6 sm:px-7">
        <h2 id="entry-title" class="text-balance text-[22px] font-medium leading-[1.55]">{{ titleOf(entry.item) }}</h2>
        <p v-if="courseOf(entry.item) && !sameTitle" class="mt-1.5 text-[15px] leading-relaxed text-(color:--d-muted)">{{ courseOf(entry.item) }}</p>

        <div class="mt-6 flex items-center gap-4">
          <span class="leaf" aria-hidden="true"><span class="leaf-month">{{ monthName(entry.date).slice(0, i18n.locale.value === 'km' ? undefined : 3) }}</span><span class="leaf-day">{{ dayOf(entry.date) }}</span></span>
          <span class="min-w-0">
            <span class="block text-base leading-relaxed">{{ longDate(entry.date) }}</span>
            <span class="mt-0.5 flex items-center gap-2 text-[15px] leading-relaxed tabular-nums text-(color:--d-muted)"><Clock class="size-4 shrink-0" aria-hidden="true" />{{ entry.item.sort === 'due' ? t(`មុនម៉ោង ${entry.time}`, `Before ${entry.time}`) : timeOf(entry) }}</span>
          </span>
        </div>

        <dl v-if="facts.length" class="mt-6 grid gap-x-6 gap-y-4 border-t border-(--d-line) pt-5 sm:grid-cols-2">
          <div v-for="fact in facts" :key="fact.name"><dt class="text-[13px] leading-relaxed text-(color:--d-muted)">{{ fact.name }}</dt><dd class="text-[15px] leading-relaxed">{{ fact.value }}<span v-if="fact.more" class="block text-[13px] text-(color:--d-muted)">{{ fact.more }}</span></dd></div>
        </dl>
        <p v-if="entry.item.note" class="mt-6 whitespace-pre-line rounded-xl bg-(--d-raised)/50 px-4 py-3 text-[15px] leading-relaxed">{{ entry.item.note }}</p>
        <slot :entry="entry" :over="over" />
      </div>

      <div v-if="$slots.actions || entry.item.link || go || mayKeep" class="flex flex-col gap-2.5 border-t border-(--d-line) px-5 py-4 sm:flex-row sm:px-7">
        <a v-if="entry.item.link && !over" :href="entry.item.link" target="_blank" rel="noopener noreferrer" class="dash-solid h-12 shrink-0 whitespace-nowrap px-4 text-sm sm:flex-1"><Video class="size-4" aria-hidden="true" />{{ t('ចូលរៀនអនឡាញ', 'Join online') }}</a>
        <Link v-if="go" :href="entry.item.href!" class="h-12 shrink-0 whitespace-nowrap px-4 text-sm sm:flex-1" :class="entry.item.link && !over ? 'dash-outline' : 'dash-solid'">{{ go }}<ArrowRight class="size-4" aria-hidden="true" /></Link>
        <slot name="actions" :entry="entry" :over="over" />
        <a v-if="mayKeep" :href="file" download class="dash-outline h-12 shrink-0 whitespace-nowrap px-4 text-sm sm:flex-1"><CalendarPlus class="size-4" aria-hidden="true" />{{ t('ដាក់ក្នុងទូរស័ព្ទ', 'Add to calendar') }}</a>
      </div>
    </div>
  </div>
</template>

<style scoped>
.head { background: color-mix(in srgb, var(--k) 13%, var(--d-panel)); }
.state { display: inline-flex; flex-shrink: 0; align-items: center; gap: 6px; white-space: nowrap; border-radius: 999px; padding: 4px 12px; font-size: 13px; line-height: 1.7; background: var(--d-panel); color: var(--d-ink); }
.state.is-late { background: #c22744; color: #fff; }
.state.is-soon { background: var(--d-ink); color: var(--d-canvas); }
.state.is-done { color: var(--d-done); }
.leaf { display: flex; width: 68px; flex-shrink: 0; flex-direction: column; overflow: hidden; text-align: center; border: 1px solid var(--d-line-strong); border-radius: 20px; }
.leaf-month { padding: 2px 4px; font-size: 12px; line-height: 1.8; white-space: nowrap; color: var(--d-ink); background: color-mix(in srgb, var(--k) 34%, var(--d-panel)); }
.leaf-day { padding: 5px 0 7px; font-size: 28px; line-height: 1.25; font-variant-numeric: tabular-nums; }
</style>
