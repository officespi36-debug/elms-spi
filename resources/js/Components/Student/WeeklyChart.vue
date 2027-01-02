<script setup lang="ts">
import { computed, ref } from 'vue'

// Two lines over the last weeks: lessons finished, and quizzes and assignments handed in.
const props = defineProps<{ weeks: Array<{ start: string; lessons: number; work: number }>; km: boolean }>()

type Key = 'lessons' | 'work'
const KM_MONTHS = ['មករា', 'កុម្ភៈ', 'មីនា', 'មេសា', 'ឧសភា', 'មិថុនា', 'កក្កដា', 'សីហា', 'កញ្ញា', 'តុលា', 'វិច្ឆិកា', 'ធ្នូ']
const dateOf = (start: string) => {
  const [y, m, d] = start.split('-').map(Number)
  return props.km ? `${d} ${KM_MONTHS[m - 1]}` : new Date(Date.UTC(y, m - 1, d)).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', timeZone: 'UTC' })
}
const series = computed(() => [
  { key: 'lessons' as const, name: props.km ? 'មេរៀនដែលរៀនចប់' : 'Lessons finished', colour: 'var(--c-orange)' },
  { key: 'work' as const, name: props.km ? 'កិច្ចការ និងកម្រងសំណួរ' : 'Tasks and quizzes done', colour: 'var(--c-green)' },
])
const empty = computed(() => props.weeks.every((w) => !w.lessons && !w.work))
// Whole numbers only: the top of the axis is always even, so the middle line is whole too.
const top = computed(() => {
  const most = Math.max(3, ...props.weeks.flatMap((w) => [w.lessons, w.work]))
  return Math.ceil((most + 1) / 4) * 4
})
const ticks = computed(() => [top.value, top.value / 2, 0])
const x = (i: number) => (props.weeks.length > 1 ? (i / (props.weeks.length - 1)) * 100 : 50)
const y = (n: number) => 100 - (n / top.value) * 100
const sum = (key: Key) => props.weeks.reduce((n, w) => n + w[key], 0)
// A soft curve through every point that never rises above or falls below the real numbers.
const line = (key: Key) => {
  const p = props.weeks.map((w, i) => [x(i), y(w[key])])
  const step = p.length > 1 ? p[1][0] - p[0][0] : 0
  const rise = p.slice(1).map((q, i) => (q[1] - p[i][1]) / step)
  const slope = p.map((_, i) => {
    const a = rise[i - 1] ?? 0
    const b = rise[i] ?? 0
    return a * b > 0 ? (2 * a * b) / (a + b) : 0
  })
  return p.map(([px, py], i) => i
    ? `C${px - step * 2 / 3} ${p[i - 1][1] + slope[i - 1] * step / 3} ${px - step / 3} ${py - slope[i] * step / 3} ${px} ${py}`
    : `M${px} ${py}`).join(' ')
}
// The week with the most of all gets its number written on the chart.
const best = computed(() => {
  let found = { i: 0, key: 'lessons' as Key, n: 0 }
  props.weeks.forEach((w, i) => (['lessons', 'work'] as Key[]).forEach((key) => { if (w[key] > found.n) found = { i, key, n: w[key] } }))
  return found
})

const at = ref<number | null>(null)
const point = (e: PointerEvent) => {
  const box = (e.currentTarget as HTMLElement).getBoundingClientRect()
  at.value = Math.min(props.weeks.length - 1, Math.max(0, Math.round(((e.clientX - box.left) / box.width) * (props.weeks.length - 1))))
}
</script>

<template>
  <figure class="relative flex min-w-0 flex-1 flex-col" data-weekly-chart>
    <!-- The answer first: how much in all these weeks. It is the legend too. -->
    <ul class="grid grid-cols-2 gap-3">
      <li v-for="s in series" :key="s.key" class="min-w-0 border-l-[3px] pl-3" :style="{ borderColor: s.colour }">
        <span class="block text-2xl font-light leading-tight tabular-nums text-(color:--d-ink)">{{ sum(s.key) }}</span>
        <span class="block text-sm leading-normal text-(color:--d-muted)">{{ s.name }}</span>
      </li>
    </ul>
    <div class="mt-4 flex min-h-40 flex-1 gap-2" aria-hidden="true">
      <div class="relative w-5 shrink-0 text-right text-xs tabular-nums text-(color:--d-muted)">
        <span v-for="n in ticks" :key="n" class="absolute right-0 -translate-y-1/2" :style="{ top: y(n) + '%' }">{{ n }}</span>
      </div>
      <div class="relative mx-1.5 min-w-0 flex-1" @pointermove="point" @pointerdown="point" @pointerleave="at = null">
        <span v-for="n in ticks" :key="n" class="absolute inset-x-0 h-px bg-(--d-line)" :style="{ top: y(n) + '%' }"></span>
        <svg class="absolute inset-0 size-full overflow-visible" viewBox="0 0 100 100" preserveAspectRatio="none">
          <template v-if="!empty">
            <defs>
              <linearGradient v-for="s in series" :id="`week-${s.key}`" :key="s.key" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" :style="{ stopColor: s.colour }" stop-opacity=".32" /><stop offset="1" :style="{ stopColor: s.colour }" stop-opacity="0" />
              </linearGradient>
            </defs>
            <path v-for="s in series" v-show="sum(s.key)" :key="`a-${s.key}`" :d="`${line(s.key)} L100 100 L0 100 Z`" :fill="`url(#week-${s.key})`" />
            <path v-for="s in series" v-show="sum(s.key)" :key="s.key" :d="line(s.key)" fill="none" :style="{ stroke: s.colour }" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
          </template>
        </svg>
        <p v-if="empty" class="absolute inset-0 flex items-center justify-center text-center text-sm leading-relaxed text-(color:--d-muted)"><span class="bg-(--d-panel) px-3 py-1 rounded-full">{{ km ? 'ក្រាហ្វនឹងឡើង ពេលអ្នករៀនចប់មេរៀនមួយ' : 'The chart rises when you finish a lesson' }}</span></p>
        <template v-else>
          <span v-if="at !== null" class="absolute inset-y-0 w-px bg-(--d-line-strong)" :style="{ left: x(at) + '%' }"></span>
          <template v-for="(w, i) in weeks" :key="w.start">
            <span v-for="s in series" v-show="i === at || (i === best.i && s.key === best.key)" :key="s.key" class="absolute size-2.5 -translate-x-1/2 -translate-y-1/2 rounded-full ring-2 ring-(--d-panel)" :style="{ left: x(i) + '%', top: y(w[s.key]) + '%', background: s.colour }"></span>
          </template>
          <span v-if="at === null" class="absolute -translate-y-[calc(100%+10px)] whitespace-nowrap text-sm leading-none tabular-nums text-(color:--d-ink)" :class="best.i === 0 ? '' : best.i === weeks.length - 1 ? '-translate-x-full' : '-translate-x-1/2'" :style="{ left: x(best.i) + '%', top: y(best.n) + '%' }">{{ best.n }}</span>
          <div v-if="at !== null" class="pointer-events-none absolute top-0 z-10 w-max max-w-52 rounded-xl border border-(color:--d-line-strong) bg-(--d-raised) px-3 py-2 text-sm leading-relaxed text-(color:--d-ink)" :style="at < weeks.length / 2 ? { left: `calc(${x(at)}% + 10px)` } : { right: `calc(${100 - x(at)}% + 10px)` }">
            <p class="text-(color:--d-muted)">{{ km ? `សប្តាហ៍ចាប់ពី ${dateOf(weeks[at].start)}` : `Week of ${dateOf(weeks[at].start)}` }}</p>
            <p v-for="s in series" :key="s.key" class="flex items-center gap-2"><span class="h-0.5 w-3 rounded-full" :style="{ background: s.colour }"></span><b class="font-medium tabular-nums">{{ weeks[at][s.key] }}</b>{{ s.name }}</p>
          </div>
        </template>
      </div>
    </div>
    <div class="ml-7 mt-3 flex justify-between text-xs leading-relaxed text-(color:--d-muted)" aria-hidden="true">
      <span>{{ weeks[0] && dateOf(weeks[0].start) }}</span>
      <span>{{ weeks[4] && dateOf(weeks[4].start) }}</span>
      <span>{{ km ? 'សប្តាហ៍នេះ' : 'This week' }}</span>
    </div>
    <div class="sr-only"><table>
      <caption>{{ km ? 'សកម្មភាពតាមសប្តាហ៍' : 'Activity per week' }}</caption>
      <thead><tr><th scope="col">{{ km ? 'សប្តាហ៍' : 'Week' }}</th><th v-for="s in series" :key="s.key" scope="col">{{ s.name }}</th></tr></thead>
      <tbody><tr v-for="w in weeks" :key="w.start"><th scope="row">{{ dateOf(w.start) }}</th><td>{{ w.lessons }}</td><td>{{ w.work }}</td></tr></tbody>
    </table></div>
  </figure>
</template>
