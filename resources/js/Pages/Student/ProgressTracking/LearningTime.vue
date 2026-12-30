<script setup lang="ts">
// Learning Analytics (STU-017). The page holds one year of the student's own records and filters them itself.
import { computed, ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Download } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import GoalList, { type GoalKind } from '@/Components/Student/Analytics/GoalList.vue'
import TrendChart from '@/Components/Student/Analytics/TrendChart.vue'
import { between, buckets, dayLabel, longDay, shift, spent } from '@/Components/Student/Analytics/periods'
import { heading, panel } from '@/Components/Student/Lab/Tools/ui'
import { glyph, say, t, type Text } from '@/Components/Student/Lab/work'

interface Row { on: string; kind: string; course_id: number | null; seconds: number }
interface Result extends Text { item: string; kind: 'quiz' | 'assignment' | 'skill' | 'lab'; course_id: number | null; score: number; target: number; on: string; href: string }
interface Course extends Text { id: number; done: number; total: number; last_on: string | null; href: string }
const props = defineProps<{ analytics: { today: string; from: string; courses: Course[]; days: Row[]; lessons: (Text & { on: string; course_id: number })[]; results: Result[]; goals: Partial<Record<GoalKind, number>>; limits: Record<GoalKind, [number, number]> } }>()
const data = computed(() => props.analytics)
const today = computed(() => data.value.today)

// ── Filters, kept in the address ──
const RANGES = ['7d', '30d', '90d', '1y', 'custom'] as const
type Range = typeof RANGES[number]
const address = new URLSearchParams(typeof window === 'undefined' ? '' : window.location.search)
const valid = (day: string | null) => (day && /^\d{4}-\d\d-\d\d$/.test(day) && day >= props.analytics.from && day <= props.analytics.today ? day : null)
const range = ref<Range>(RANGES.find(key => key === address.get('range')) ?? '30d')
const courseId = ref<number | ''>(props.analytics.courses.find(row => row.id === Number(address.get('course_id')))?.id ?? '')
const first = ref(valid(address.get('from')) ?? shift(props.analytics.today, -29))
const last = ref(valid(address.get('to')) ?? props.analytics.today)
watch([range, courseId, first, last], () => {
  const url = new URL(window.location.href)
  const custom = range.value === 'custom'
  for (const [key, value] of [['range', range.value === '30d' ? '' : range.value], ['course_id', String(courseId.value)], ['from', custom ? first.value : ''], ['to', custom ? last.value : '']]) value ? url.searchParams.set(key, value) : url.searchParams.delete(key)
  window.history.replaceState(window.history.state, '', url)
})
const names = computed<Record<Range, string>>(() => ({ '7d': t('7 ថ្ងៃ', '7 days'), '30d': t('30 ថ្ងៃ', '30 days'), '90d': t('90 ថ្ងៃ', '90 days'), '1y': t('1 ឆ្នាំ', '1 year'), custom: t('ជ្រើសថ្ងៃ', 'Choose dates') }))
const span = computed(() => {
  if (range.value === 'custom') { const a = valid(first.value) ?? data.value.from; const b = valid(last.value) ?? today.value; return a <= b ? { from: a, to: b } : { from: b, to: a } }
  return { from: range.value === '1y' ? shift(today.value, -364) : shift(today.value, 1 - Number.parseInt(range.value)), to: today.value }
})
const before = computed(() => { const size = between(span.value.from, span.value.to); return { from: shift(span.value.from, -size), to: shift(span.value.from, -1) } })
const mine = <T extends { course_id: number | null }>(rows: T[]) => (courseId.value === '' ? rows : rows.filter(row => row.course_id === courseId.value))
const within = <T extends { on: string }>(rows: T[], from: string, to: string) => rows.filter(row => row.on >= from && row.on <= to)
const seconds = (rows: Row[]) => rows.reduce((sum, row) => sum + row.seconds, 0)
const mean = (rows: { score: number }[]) => (rows.length ? rows.reduce((sum, row) => sum + row.score, 0) / rows.length : null)

// ── Figures ──
const time = computed(() => within(mine(data.value.days), span.value.from, span.value.to))
const lessons = computed(() => within(mine(data.value.lessons), span.value.from, span.value.to))
const results = computed(() => within(mine(data.value.results), span.value.from, span.value.to))
// Compared with the period of the same length before it, when there is something to compare with.
const delta = (value: number | null, old: number | null, show: (by: number) => string) => {
  if (value === null || !old || before.value.from < data.value.from) return null
  const by = value - old
  return { up: by >= 0, text: Math.abs(by) < .5 ? t('ដូចមុន', 'as before') : `${by > 0 ? '+' : '−'}${show(Math.abs(by))} ${t('ធៀបនឹងមុន', 'vs before')}` }
}
const stats = computed(() => {
  const old = <T extends { on: string; course_id: number | null }>(rows: T[]) => within(mine(rows), before.value.from, before.value.to)
  const days = (rows: Row[]) => new Set(rows.map(row => row.on)).size
  const score = mean(results.value)
  return [
    { key: 'time', name: t('ម៉ោងរៀន', 'Study time'), value: spent(seconds(time.value)), delta: delta(seconds(time.value), seconds(old(data.value.days)), spent) },
    { key: 'days', name: t('ថ្ងៃដែលបានរៀន', 'Days studied'), value: `${days(time.value)}/${between(span.value.from, span.value.to)}`, delta: delta(days(time.value), days(old(data.value.days)), String) },
    { key: 'lessons', name: t('មេរៀនចប់', 'Lessons finished'), value: String(lessons.value.length), delta: delta(lessons.value.length, old(data.value.lessons).length, String) },
    { key: 'score', name: t('ពិន្ទុមធ្យម', 'Average score'), value: score === null ? '—' : `${Math.round(score)}%`, delta: delta(score, mean(old(data.value.results)), by => `${Math.round(by)}%`) },
  ]
})

// ── Charts ──
const columns = computed(() => buckets(span.value.from, span.value.to))
const spanName = (row: { from: string; to: string }) => (row.from === row.to ? longDay(row.from) : `${dayLabel(row.from)} – ${longDay(row.to)}`)
const inHours = computed(() => columns.value.some(row => seconds(within(time.value, row.from, row.to)) >= 5400))
const timePoints = computed(() => columns.value.map(row => { const sum = seconds(within(time.value, row.from, row.to)); return { name: row.name, title: spanName(row), value: Math.round(sum / (inHours.value ? 36 : .6)) / 100, tip: spent(sum) } }))
const KIND = computed<Record<string, string>>(() => ({ lesson: t('មេរៀន', 'Lessons'), document: t('ឯកសារ', 'Documents'), quiz: t('តេស្ត', 'Tests'), assignment: t('កិច្ចការ', 'Assignments'), practice: t('អនុវត្ត', 'Practice') }))
const kinds = computed(() => {
  const all = seconds(time.value)
  return Object.keys(KIND.value).map(key => { const sum = seconds(time.value.filter(row => row.kind === key)); return { key, name: KIND.value[key], seconds: sum, percent: all ? Math.round(sum / all * 100) : 0 } }).filter(row => row.seconds).sort((a, b) => b.seconds - a.seconds)
})
const unplaced = computed(() => (courseId.value === '' ? 0 : seconds(within(data.value.days, span.value.from, span.value.to).filter(row => row.course_id === null))))
const RESULT = computed(() => ({ quiz: t('តេស្ត', 'Test'), assignment: t('កិច្ចការ', 'Assignment'), skill: t('អនុវត្តជំនាញ', 'Skill practice'), lab: t('បន្ទប់អនុវត្ត', 'Lab') }))
const scorePoints = computed(() => results.value.slice(-40).map(row => ({ name: dayLabel(row.on), title: longDay(row.on), value: row.score, tip: `${Math.round(row.score)}% · ${say(row)} (${RESULT.value[row.kind]})` })))
const total = computed(() => mine(data.value.courses.map(row => ({ ...row, course_id: row.id }))).reduce((sum, row) => sum + row.total, 0))
const donePoints = computed(() => {
  const all = mine(data.value.lessons)
  return columns.value.map(row => { const count = all.filter(lesson => lesson.on <= row.to).length; return { name: row.name, title: spanName(row), value: count, tip: t(`${count}/${total.value} មេរៀន`, `${count} of ${total.value} lessons`) } })
})
const shown = computed(() => data.value.courses.filter(row => courseId.value === '' || row.id === courseId.value))
const percent = (row: Course) => (row.total ? Math.round(row.done / row.total * 100) : 0)

// ── Goals always count every course ──
const goals = ref(props.analytics.goals)
watch(() => props.analytics.goals, value => { goals.value = value })
const count = (kind: GoalKind, from: string, to: string) => (kind === 'minutes' ? Math.floor(seconds(within(data.value.days, from, to)) / 60) : within<{ on: string }>(kind === 'lessons' ? data.value.lessons : data.value.results, from, to).length)
// Each test counts once with its best score, as in My Results.
const average = computed(() => { const best = new Map<string, number>(); data.value.results.forEach(row => best.set(row.item, Math.max(best.get(row.item) ?? 0, row.score))); return mean([...best.values()].map(score => ({ score }))) })

const download = () => {
  const cell = (value: unknown) => { const text = String(value ?? ''); return `"${(/^[=+\-@]/.test(text) ? `'${text}` : text).replace(/"/g, '""')}"` }
  const course = (id: number | null) => say(data.value.courses.find(row => row.id === id))
  const lines = [
    [t('ថ្ងៃ', 'Date'), t('ប្រភេទ', 'Type'), t('វគ្គសិក្សា', 'Course'), t('ចំណងជើង', 'Title'), t('នាទី', 'Minutes'), t('ពិន្ទុ', 'Score')],
    ...[
      ...time.value.map(row => [row.on, KIND.value[row.kind], course(row.course_id), t('ម៉ោងរៀន', 'Study time'), Math.round(row.seconds / 6) / 10, '']),
      ...lessons.value.map(row => [row.on, t('មេរៀនចប់', 'Lesson finished'), course(row.course_id), say(row), '', '']),
      ...results.value.map(row => [row.on, RESULT.value[row.kind], course(row.course_id), say(row), '', row.score]),
    ].sort((a, b) => String(a[0]).localeCompare(String(b[0]))),
  ]
  const url = URL.createObjectURL(new Blob([`\ufeff${lines.map(line => line.map(cell).join(',')).join('\r\n')}\r\n`], { type: 'text/csv;charset=utf-8' }))
  Object.assign(document.createElement('a'), { href: url, download: `learning-analytics-${span.value.from}-${span.value.to}.csv` }).click()
  URL.revokeObjectURL(url)
}
const input = 'h-11 rounded-xl border border-(--d-line) bg-(--d-panel) px-3.5 text-sm outline-none hover:border-(--d-line-strong) focus:border-(--d-accent) dark:[color-scheme:dark]'
const none = 'grid min-h-[255px] place-items-center px-6 text-center text-[15px] leading-relaxed text-(color:--d-muted)'
</script>

<template>
  <StudentLayout :title="t('ការវិភាគការសិក្សា', 'Learning Analytics')">
    <div class="mx-auto w-full max-w-[1440px] min-w-0 pb-24 text-(color:--d-ink) notranslate" translate="no" data-analytics>
      <header class="flex min-w-0 items-center gap-4 pb-6 pt-2"><img :src="glyph('progress')" alt="" width="60" height="60" class="size-11 shrink-0 sm:size-[60px]" /><div class="min-w-0"><h1 class="text-[28px] font-light leading-[1.5] sm:text-[42px] sm:leading-[1.45]">{{ t('ការវិភាគការសិក្សា', 'Learning Analytics') }}</h1><p class="text-[15px] leading-relaxed text-(color:--d-muted)" data-span>{{ span.from.slice(0, 4) === span.to.slice(0, 4) ? dayLabel(span.from) : longDay(span.from) }} – {{ longDay(span.to) }}</p></div></header>

      <div class="flex flex-wrap items-center gap-3">
        <div class="flex max-w-full overflow-x-auto [scrollbar-width:none] rounded-xl border border-(--d-line) bg-(--d-panel) p-0.5 text-sm" role="group" :aria-label="t('រយៈពេល', 'Period')"><button v-for="key in RANGES" :key="key" type="button" class="h-10 cursor-pointer whitespace-nowrap rounded-full px-2.5 sm:px-3.5 transition-colors" :class="range === key ? 'bg-(--d-raised)' : 'text-(color:--d-muted) hover:text-(color:--d-ink)'" :aria-pressed="range === key" :data-range="key" @click="range = key">{{ names[key] }}</button></div>
        <template v-if="range === 'custom'"><label><span class="sr-only">{{ t('ពីថ្ងៃ', 'From') }}</span><input v-model="first" type="date" :min="data.from" :max="today" :class="input" data-from /></label><label><span class="sr-only">{{ t('ដល់ថ្ងៃ', 'To') }}</span><input v-model="last" type="date" :min="data.from" :max="today" :class="input" data-to /></label></template>
        <label v-if="data.courses.length" class="min-w-0 max-sm:w-full"><span class="sr-only">{{ t('វគ្គសិក្សា', 'Course') }}</span><select v-model="courseId" :class="[input, 'w-full cursor-pointer sm:w-72']" data-course><option value="">{{ t('គ្រប់វគ្គ', 'All courses') }}</option><option v-for="row in data.courses" :key="row.id" :value="row.id">{{ say(row) }}</option></select></label>
        <button type="button" class="dash-outline h-11 cursor-pointer px-5 text-sm sm:ml-auto" :disabled="!time.length && !lessons.length && !results.length" data-csv @click="download"><Download class="size-4" aria-hidden="true" />{{ t('ទាញយក CSV', 'Download CSV') }}</button>
      </div>

      <dl class="mt-6 grid grid-cols-2 gap-x-6 gap-y-6 rounded-[28px] border border-(--d-line) bg-(--d-panel) p-5 sm:p-6 lg:grid-cols-4" data-stats><div v-for="row in stats" :key="row.key" class="flex min-w-0 flex-col" :data-stat="row.key"><dt class="order-2 text-sm leading-relaxed text-(color:--d-muted)">{{ row.name }}</dt><dd class="order-1 text-[24px] font-light leading-snug tabular-nums sm:text-[30px]">{{ row.value }}</dd><dd v-if="row.delta" class="order-3 text-[13px] leading-relaxed" :class="row.delta.up ? 'text-(color:--d-done)' : 'text-(color:--d-muted)'">{{ row.delta.text }}</dd></div></dl>

      <div class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1.7fr)_minmax(0,1fr)]">
        <div class="min-w-0 space-y-5">
          <section :class="panel" data-chart="time"><h2 :class="heading">{{ t('ម៉ោងរៀន', 'Study activity') }} <span class="text-sm font-normal text-(color:--d-muted)">({{ inHours ? t('ម៉ោង', 'hours') : t('នាទី', 'minutes') }})</span></h2>
            <template v-if="time.length"><TrendChart kind="bar" class="mt-2" :name="t('ម៉ោងរៀន', 'Study activity')" :points="timePoints" /><ul class="mt-2 grid gap-x-8 gap-y-3 border-t border-(--d-line) pt-4 sm:grid-cols-2" data-kinds><li v-for="row in kinds" :key="row.key"><div class="flex justify-between gap-4 text-sm leading-relaxed"><span>{{ row.name }}</span><span class="tabular-nums text-(color:--d-muted)">{{ spent(row.seconds) }} · {{ row.percent }}%</span></div><div class="mt-1 h-1.5 overflow-hidden rounded-full bg-(--d-raised)"><div class="h-full rounded-full bg-(--d-accent-fill)" :style="{ width: `${row.percent}%` }"></div></div></li></ul></template>
            <p v-else :class="none">{{ t('គ្មានម៉ោងរៀនក្នុងរយៈពេលនេះទេ។ វាត្រូវបានវាស់ពេលអ្នកបើកមេរៀន។', 'No study time in this period. It is measured while a lesson is open.') }}</p>
            <p v-if="unplaced" class="mt-3 text-[13px] leading-relaxed text-(color:--d-muted)">{{ t(`${spent(unplaced)} ទៀត មិនបានកត់ត្រាឈ្មោះវគ្គ ដូច្នេះមិនបង្ហាញទីនេះ`, `Another ${spent(unplaced)} was recorded without a course, so it is not shown here`) }}</p>
          </section>
          <section :class="panel" data-chart="score"><h2 :class="heading">{{ t('និន្នាការពិន្ទុ', 'Grade trend') }}</h2>
            <TrendChart v-if="scorePoints.length" kind="line" color="blue" class="mt-2" :name="t('និន្នាការពិន្ទុ', 'Grade trend')" :points="scorePoints" unit="%" :max="100" :target="goals.score" :target-name="t('គោលដៅ', 'Goal')" />
            <div v-else :class="none"><div><p>{{ t('គ្មានពិន្ទុក្នុងរយៈពេលនេះទេ', 'No scores in this period') }}</p><Link href="/student/quizzes/practice" class="mt-3 inline-block text-(color:--d-accent) underline underline-offset-4">{{ t('ធ្វើតេស្ត', 'Take a test') }}</Link></div></div>
          </section>
          <section :class="panel" data-chart="progress"><h2 :class="heading">{{ t('មេរៀនដែលបានបញ្ចប់', 'Lessons finished') }}</h2>
            <TrendChart v-if="total && donePoints.some(row => row.value)" kind="area" color="green" class="mt-2" :name="t('មេរៀនដែលបានបញ្ចប់', 'Lessons finished')" :points="donePoints" :max="total" whole />
            <p v-else :class="none">{{ t('មិនទាន់មានមេរៀនចប់ទេ', 'No lesson is finished yet') }}</p>
          </section>
        </div>

        <aside class="min-w-0 space-y-5">
          <section :class="panel"><h2 :class="heading">{{ t('គោលដៅផ្ទាល់ខ្លួន', 'Personal goals') }}</h2><p class="mb-2 text-[13px] leading-relaxed text-(color:--d-muted)">{{ t('សប្តាហ៍នេះ គ្រប់វគ្គ', 'This week, all courses') }}</p><GoalList :goals="goals" :limits="data.limits" :today="today" :count="count" :average="average" @change="goals = $event" /></section>
          <section :class="panel" data-courses><h2 :class="heading">{{ t('វឌ្ឍនភាពតាមវគ្គ', 'Progress by course') }}</h2>
            <ul v-if="shown.length" class="mt-3 space-y-1"><li v-for="row in shown" :key="row.id"><Link :href="row.href" class="-mx-3 block rounded-xl px-3 py-2.5 hover:bg-(--d-raised)/50"><span class="flex items-baseline justify-between gap-4"><span class="min-w-0 truncate text-[15px] leading-relaxed">{{ say(row) }}</span><span class="shrink-0 text-sm tabular-nums">{{ percent(row) }}%</span></span><span class="mt-1.5 block h-2 overflow-hidden rounded-full bg-(--d-raised)"><span class="block h-full rounded-full" :class="percent(row) === 100 ? 'bg-(--d-done)' : 'bg-(--d-accent-fill)'" :style="{ width: `${percent(row)}%` }"></span></span><span class="mt-1 flex justify-between gap-4 text-[13px] leading-relaxed text-(color:--d-muted)"><span class="tabular-nums">{{ row.done }}/{{ row.total }} {{ t('មេរៀន', 'lessons') }}</span><span v-if="row.last_on">{{ t('បើកចុងក្រោយ', 'Last opened') }} {{ dayLabel(row.last_on) }}</span></span></Link></li></ul>
            <div v-else class="py-6 text-center"><p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('អ្នកមិនទាន់មានវគ្គសិក្សា', 'You have no course yet') }}</p><Link href="/student/browse" class="dash-outline mt-4 h-11 px-5 text-sm">{{ t('រកវគ្គសិក្សា', 'Find a course') }}</Link></div>
          </section>
        </aside>
      </div>
    </div>
  </StudentLayout>
</template>
