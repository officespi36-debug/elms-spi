<script setup lang="ts">
import { usePage } from '@inertiajs/vue3'
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { ChevronLeft, ChevronRight } from 'lucide-vue-next'
import EntryRow from '@/Components/Student/Calendar/EntryRow.vue'
import { addDays, addMinutes, addMonths, columns, dayName, dayOf, isDate, longDate, monthDays, monthTitle, nowParts, shortDate, t, toMinutes, week, weekTitle, weekday } from '@/Components/Calendar/dates'
import { COLOURS, GLYPHS, isLate, KINDS, kindName, placeOf, titleOf, type CalendarItem, type Entry, type Kind } from '@/Components/Student/Calendar/types'

// The calendar itself: what to show, the month or the week, the chosen day and what comes next.
const props = defineProps<{ items: CalendarItem[]; emptyNote: string; aheadNote: string }>()
const emit = defineEmits<{ open: [entry: Entry] }>()
const page = usePage<any>()
const address = new URLSearchParams(page.url.split('?')[1] ?? '')

// ---- What is shown
const now = ref(nowParts())
const clock = setInterval(() => { now.value = nowParts() }, 30_000)
onBeforeUnmount(() => clearInterval(clock))
const today = computed(() => now.value.date)
const asked = address.get('date')
const day = ref(isDate(asked) ? asked : today.value)
const view = ref<'month' | 'week'>(address.get('view') === 'week' ? 'week' : 'month')
const show = ref<Kind | 'all'>(KINDS.find(k => k === address.get('show')) ?? 'all')

const entries = computed<Entry[]>(() => props.items
  .filter(item => show.value === 'all' || item.kind === show.value)
  .flatMap(item => item.starts.map(start => {
    const [date, time = ''] = start.split('T')
    return { id: `${item.key}-${date}`, item, date, time, end: time && item.minutes ? addMinutes(time, item.minutes) : '' }
  }))
  .sort((a, b) => a.date.localeCompare(b.date) || a.time.localeCompare(b.time)))
const byDay = computed(() => {
  const days = new Map<string, Entry[]>()
  for (const entry of entries.value) days.set(entry.date, [...(days.get(entry.date) ?? []), entry])
  return days
})
const on = (date: string) => byDay.value.get(date) ?? []
const counts = computed(() => Object.fromEntries(KINDS.map(k => [k, props.items.filter(i => i.kind === k).length])))
const over = (e: Entry) => e.date < today.value || (e.date === today.value && !!e.time && (e.end || e.time) <= now.value.time)
const ahead = computed(() => entries.value.filter(e => !over(e) && !e.item.done && e.date !== day.value).slice(0, 5))
const when = (date: string) => (date === today.value ? t('ថ្ងៃនេះ', 'Today') : date === addDays(today.value, 1) ? t('ស្អែក', 'Tomorrow') : shortDate(date))

// ---- Moving
const title = computed(() => (view.value === 'month' ? monthTitle(day.value) : weekTitle(day.value)))
const move = (step: number) => { day.value = view.value === 'month' ? addMonths(day.value, step) : addDays(day.value, 7 * step) }

// ---- Week: hours down, days across. The hours follow what is planned, at least 07:00 to 17:00.
const HOUR = 64
const days = computed(() => week(day.value))
const timed = (date: string) => on(date).filter(e => e.time && e.item.minutes)
const loose = (date: string) => on(date).filter(e => !e.time || !e.item.minutes)
const hours = computed(() => {
  const all = days.value.flatMap(timed)
  const first = Math.min(7, ...all.map(e => Math.floor(toMinutes(e.time) / 60)))
  const last = Math.max(17, ...all.map(e => Math.ceil((toMinutes(e.time) + e.item.minutes) / 60)))
  return { first, last: Math.min(24, last), list: Array.from({ length: Math.min(24, last) - first }, (_, i) => first + i) }
})
const blocks = (date: string) => columns(timed(date).map(entry => ({ entry, from: toMinutes(entry.time), to: Math.min(1440, toMinutes(entry.time) + Math.max(30, entry.item.minutes)) })))
// A week without classes has no use for the hours; due dates are cut short only when hours follow.
const planned = computed(() => days.value.some(date => timed(date).length))
const DUE = 3
const allDue = ref(false)
const due = (date: string) => (planned.value && !allDue.value && loose(date).length > DUE + 1 ? loose(date).slice(0, DUE) : loose(date))
const top = (minutes: number) => ((minutes - hours.value.first * 60) / 60) * HOUR
const line = computed(() => top(toMinutes(now.value.time)))

const phone = ref(false)
let wide: MediaQueryList | undefined
const measure = () => { phone.value = !wide?.matches }
onMounted(() => { wide = window.matchMedia('(min-width: 768px)'); measure(); wide.addEventListener('change', measure) })
onBeforeUnmount(() => wide?.removeEventListener('change', measure))
const tint = (kind: Kind) => ({ '--k': COLOURS[kind] })
</script>

<template>
  <div class="min-w-0">
    <!-- What to show -->
    <div class="no-bar flex gap-2 overflow-x-auto pb-5" role="group" :aria-label="t('ប្រភេទ', 'Type')">
      <button type="button" :aria-pressed="show === 'all'" class="chip" @click="show = 'all'">{{ t('ទាំងអស់', 'All') }}</button>
      <button v-for="k in KINDS" :key="k" type="button" :aria-pressed="show === k" class="chip" @click="show = show === k ? 'all' : k">
        <img :src="GLYPHS[k]" alt="" width="22" height="22" class="size-[22px]" />{{ kindName(k) }}<span class="tabular-nums opacity-70">{{ counts[k] }}</span>
      </button>
    </div>

    <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_340px]">
      <section class="min-w-0 overflow-hidden rounded-[28px] border border-(--d-line) bg-(--d-panel)" :aria-label="title">
        <div class="flex flex-wrap items-center justify-between gap-3 px-3 py-3 sm:px-5 sm:py-4">
          <h2 class="min-w-0 pl-1 text-xl font-normal leading-relaxed text-(color:--d-ink)" aria-live="polite">{{ title }}</h2>
          <div class="flex items-center gap-2">
            <button type="button" class="arrow" :aria-label="t('មុន', 'Previous')" @click="move(-1)"><ChevronLeft class="size-5" aria-hidden="true" /></button>
            <button type="button" class="dash-outline h-10 px-4 text-sm" @click="day = today">{{ t('ថ្ងៃនេះ', 'Today') }}</button>
            <button type="button" class="arrow" :aria-label="t('បន្ទាប់', 'Next')" @click="move(1)"><ChevronRight class="size-5" aria-hidden="true" /></button>
            <div class="ml-1 flex rounded-full border border-(--d-line-strong) p-1" role="group" :aria-label="t('របៀបមើល', 'View')">
              <button v-for="v in (['month', 'week'] as const)" :key="v" type="button" :aria-pressed="view === v" class="h-8 cursor-pointer rounded-md px-3 text-sm transition-colors" :class="view === v ? 'bg-(--d-ink) text-(color:--d-canvas)' : 'text-(color:--d-muted) hover:text-(color:--d-ink)'" @click="view = v">{{ v === 'month' ? t('ខែ', 'Month') : t('សប្តាហ៍', 'Week') }}</button>
            </div>
          </div>
        </div>

        <!-- MONTH -->
        <div v-if="view === 'month'">
          <div class="grid grid-cols-7 border-y border-(--d-line) text-center text-[11px] leading-9 text-(color:--d-muted) sm:text-[13px]" aria-hidden="true"><span v-for="i in 7" :key="i" class="truncate">{{ dayName(i - 1, true) }}</span></div>
          <div class="grid grid-cols-7 gap-px bg-(--d-line)">
            <div v-for="date in monthDays(day)" :key="date" class="relative min-w-0 bg-(--d-panel) md:min-h-[118px]" :class="date === day && 'is-day'" :data-day="date">
              <button type="button" class="flex h-14 w-full cursor-pointer flex-col items-center justify-center gap-1 md:absolute md:inset-0 md:h-full md:items-start md:justify-start md:p-1.5" :aria-pressed="date === day" :aria-label="`${longDate(date)}, ${on(date).length}`" @click="day = date">
                <span class="grid size-7 place-items-center rounded-full text-sm tabular-nums" :class="date === today ? 'bg-(--d-accent-fill) font-medium text-(color:--d-on-accent)' : date.slice(0, 7) === day.slice(0, 7) ? 'text-(color:--d-ink)' : 'text-(color:--d-muted) opacity-60'">{{ dayOf(date) }}</span>
                <span class="flex h-1.5 gap-1 md:hidden" aria-hidden="true"><span v-for="e in on(date).slice(0, 3)" :key="e.id" class="size-1.5 rounded-full" :style="{ background: COLOURS[e.item.kind] }"></span></span>
              </button>
              <div class="pointer-events-none relative hidden space-y-1 px-1 pb-1.5 pt-10 md:block">
                <button v-for="e in on(date).slice(0, on(date).length > 3 ? 2 : 3)" :key="e.id" type="button" class="pill pointer-events-auto" :class="(over(e) || e.item.done) && 'is-past'" :style="tint(e.item.kind)" @click="day = date; emit('open', e)">
                  <span v-if="e.end" class="block truncate text-[11px] leading-snug tabular-nums opacity-80">{{ e.time }}{{ e.item.room ? ` · ${e.item.room}` : '' }}</span><img v-else :src="GLYPHS[e.item.kind]" alt="" width="14" height="14" class="mr-1 inline size-3.5 align-[-2px]" />{{ titleOf(e.item) }}
                </button>
                <button v-if="on(date).length > 3" type="button" class="pointer-events-auto cursor-pointer px-1.5 text-xs leading-relaxed text-(color:--d-muted) hover:text-(color:--d-ink)" @click="day = date">{{ t(`+${on(date).length - 2} ទៀត`, `+${on(date).length - 2} more`) }}</button>
              </div>
            </div>
          </div>
        </div>

        <!-- WEEK, wide screens -->
        <div v-else-if="!phone" class="border-t border-(--d-line)">
          <div class="grid grid-cols-[52px_repeat(7,minmax(0,1fr))] border-b border-(--d-line)">
            <span></span>
            <div v-for="date in days" :key="date" class="min-w-0 border-l border-(--d-line) px-1 pb-1.5 pt-2" :data-day="date">
              <button type="button" class="flex w-full cursor-pointer flex-col items-center gap-1 text-[13px] text-(color:--d-muted)" :aria-pressed="date === day" :aria-label="longDate(date)" @click="day = date">
                <span class="max-w-full truncate">{{ dayName(weekday(date), true) }}</span>
                <span class="grid size-9 place-items-center rounded-full text-lg tabular-nums" :class="date === today ? 'bg-(--d-accent-fill) text-(color:--d-on-accent)' : date === day ? 'border border-(--d-line-strong) text-(color:--d-ink)' : 'text-(color:--d-ink)'">{{ dayOf(date) }}</span>
              </button>
              <div class="mt-1.5 space-y-1">
                <button v-for="e in due(date)" :key="e.id" type="button" class="due" :class="(over(e) || e.item.done) && 'is-past'" :style="tint(e.item.kind)" @click="day = date; emit('open', e)"><img :src="GLYPHS[e.item.kind]" alt="" width="18" height="18" class="mt-px size-[18px] shrink-0" /><span class="line-clamp-2 min-w-0 [overflow-wrap:anywhere]">{{ titleOf(e.item) }}</span></button>
                <button v-if="due(date).length < loose(date).length" type="button" class="w-full cursor-pointer px-1.5 text-left text-xs leading-relaxed text-(color:--d-muted) hover:text-(color:--d-ink)" @click="allDue = true">{{ t(`+${loose(date).length - due(date).length} ទៀត`, `+${loose(date).length - due(date).length} more`) }}</button>
              </div>
            </div>
          </div>
          <div v-if="!planned" v-show="show === 'all' || show === 'class' || !days.some(date => on(date).length)" class="flex flex-col items-center px-6 py-16 text-center" data-free>
            <img :src="GLYPHS[show === 'all' ? 'class' : show]" alt="" width="64" height="64" class="size-16" />
            <p class="mt-4 text-lg leading-relaxed text-(color:--d-ink)">{{ show === 'all' || show === 'class' ? t('គ្មានម៉ោងរៀនក្នុងសប្តាហ៍នេះទេ', 'No classes this week') : t(`គ្មាន${kindName(show)}ក្នុងសប្តាហ៍នេះទេ`, `No ${kindName(show).toLowerCase()} this week`) }}</p>
            <p v-if="!counts.class && (show === 'all' || show === 'class')" class="mt-1 text-[15px] leading-relaxed text-(color:--d-muted)">{{ emptyNote }}</p>
          </div>
          <div v-else class="relative grid grid-cols-[52px_repeat(7,minmax(0,1fr))]" :style="{ height: `${hours.list.length * HOUR + 12}px` }">
            <div class="relative" aria-hidden="true"><span v-for="(h, i) in hours.list" v-show="i" :key="h" class="absolute right-2 -translate-y-1/2 text-xs tabular-nums text-(color:--d-muted)" :style="{ top: `${i * HOUR}px` }">{{ String(h).padStart(2, '0') }}:00</span></div>
            <div v-for="date in days" :key="date" class="relative border-l border-(--d-line)">
              <span v-for="(h, i) in hours.list" v-show="i" :key="h" class="absolute inset-x-0 h-px bg-(--d-line)/70" :style="{ top: `${i * HOUR}px` }" aria-hidden="true"></span>
              <button
                v-for="b in blocks(date)" :key="b.entry.id" type="button" class="block-pill" :class="over(b.entry) && 'is-past'"
                :style="{ ...tint(b.entry.item.kind), top: `${top(b.from) + 1}px`, height: `${((b.to - b.from) / 60) * HOUR - 2}px`, left: `calc(${(b.col / b.cols) * 100}% + 2px)`, width: `calc(${100 / b.cols}% - 4px)` }"
                @click="day = date; emit('open', b.entry)"
              >
                <span class="block truncate text-[11px] tabular-nums opacity-80">{{ b.entry.time }}{{ placeOf(b.entry.item) ? ` · ${b.entry.item.room || placeOf(b.entry.item)}` : '' }}</span>
                <span class="lines text-xs leading-[1.65]" :style="{ '--n': Math.max(1, Math.floor((((b.to - b.from) / 60) * HOUR - 28) / 20)) }">{{ titleOf(b.entry.item) }}</span>
              </button>
              <span v-if="date === today && line >= 0 && line <= hours.list.length * HOUR" class="pointer-events-none absolute inset-x-0 z-[3] h-0.5 bg-(--d-accent)" :style="{ top: `${line}px` }" aria-hidden="true"><span class="absolute -left-1 -top-[3px] size-2 rounded-full bg-(--d-accent)"></span></span>
            </div>
          </div>
        </div>

        <!-- WEEK, phones: day by day -->
        <ul v-else class="divide-y divide-(--d-line) border-t border-(--d-line)">
          <li v-for="date in days" :key="date" class="flex gap-2 px-2 py-2.5" :data-day="date">
            <span class="w-14 shrink-0 pt-2 text-center"><span class="block truncate text-[11px] leading-relaxed text-(color:--d-muted)">{{ dayName(weekday(date), true) }}</span><span class="mx-auto grid size-9 place-items-center rounded-full text-lg tabular-nums" :class="date === today ? 'bg-(--d-accent-fill) text-(color:--d-on-accent)' : 'text-(color:--d-ink)'">{{ dayOf(date) }}</span></span>
            <div class="min-w-0 flex-1"><EntryRow v-for="e in on(date)" :key="e.id" :entry="e" :dim="over(e)" :late="isLate(e, now)" @click="emit('open', e)" /><p v-if="!on(date).length" class="px-3 py-5 text-sm text-(color:--d-muted)">{{ t('ទំនេរ', 'Free') }}</p></div>
          </li>
        </ul>
      </section>

      <!-- The day chosen, and what comes after -->
      <aside class="grid min-w-0 gap-5 md:grid-cols-2 xl:grid-cols-1">
        <section v-if="!(phone && view === 'week')" class="min-w-0 rounded-[28px] border border-(--d-line) bg-(--d-panel) p-3" data-chosen>
          <h2 class="px-3 pb-2 pt-2.5 text-base font-medium leading-relaxed text-(color:--d-ink)">{{ day === today ? t('ថ្ងៃនេះ', 'Today') : longDate(day) }}</h2>
          <EntryRow v-for="e in on(day)" :key="e.id" :entry="e" :dim="over(e)" :late="isLate(e, now)" @click="emit('open', e)" />
          <p v-if="!on(day).length" class="px-3 pb-4 pt-1 text-sm leading-relaxed text-(color:--d-muted)">{{ t('គ្មានអ្វីក្នុងថ្ងៃនេះទេ។', 'Nothing on this day.') }}</p>
        </section>
        <section class="min-w-0 rounded-[28px] border border-(--d-line) bg-(--d-panel) p-3" data-ahead>
          <h2 class="px-3 pb-2 pt-2.5 text-base font-medium leading-relaxed text-(color:--d-ink)">{{ t('ខាងមុខ', 'Coming up') }}</h2>
          <EntryRow v-for="e in ahead" :key="e.id" :entry="e" :when="when(e.date)" @click="emit('open', e)" />
          <p v-if="!ahead.length" class="px-3 pb-4 pt-1 text-sm leading-relaxed text-(color:--d-muted)">{{ aheadNote }}</p>
        </section>
      </aside>
    </div>
  </div>
</template>

<style scoped>
.no-bar { scrollbar-width: none; }
.chip { display: inline-flex; height: 40px; flex-shrink: 0; cursor: pointer; align-items: center; gap: 8px; white-space: nowrap; border: 1px solid var(--d-line-strong); border-radius: 999px; padding: 0 14px; font-size: 14px; color: var(--d-ink); transition: background-color .18s, border-color .18s; }
.chip:hover { border-color: var(--d-ink); }
.chip[aria-pressed="true"] { border-color: var(--d-ink); background: var(--d-ink); color: var(--d-canvas); }
.arrow { display: grid; width: 40px; height: 40px; cursor: pointer; place-items: center; border-radius: 999px; color: var(--d-ink); transition: background-color .18s; }
.arrow:hover { background: var(--d-raised); }
.is-day { box-shadow: inset 0 0 0 2px var(--d-accent); }
.pill, .block-pill, .due { cursor: pointer; overflow: hidden; text-align: left; color: var(--d-ink); background: color-mix(in srgb, var(--k) 20%, var(--d-panel)); border-left: 3px solid var(--k); transition: background-color .18s; }
.pill { display: block; width: 100%; border-radius: 999px; padding: 2px 6px; font-size: 12px; line-height: 1.65; text-overflow: ellipsis; white-space: nowrap; }
.due { display: flex; width: 100%; align-items: flex-start; gap: 6px; border-radius: 14px; padding: 5px 6px; font-size: 12px; line-height: 1.65; }
.block-pill { display: flex; flex-direction: column; position: absolute; z-index: 2; border-radius: 14px; padding: 4px 6px; }
.pill:hover, .block-pill:hover, .due:hover { background: color-mix(in srgb, var(--k) 36%, var(--d-panel)); }
.lines { overflow-wrap: anywhere; display: -webkit-box; overflow: hidden; -webkit-box-orient: vertical; -webkit-line-clamp: var(--n); }
.is-past { opacity: .62; }
/* The hour lines would show through. */
.block-pill.is-past { opacity: 1; color: var(--d-muted); background: color-mix(in srgb, var(--k) 11%, var(--d-panel)); border-left-color: color-mix(in srgb, var(--k) 60%, var(--d-panel)); }
</style>
