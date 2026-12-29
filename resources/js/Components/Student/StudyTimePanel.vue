<script setup lang="ts">
import { computed, ref } from 'vue'
import { TrendingDown, TrendingUp } from 'lucide-vue-next'
import DashSection from '@/Components/Student/DashSection.vue'

interface StudyTimeBreakdown {
  total?: string
  lessons?: string
  quiz?: string
  practice?: string
  dailyAverage?: string
  lessonsSeconds?: number
  practiceSeconds?: number
  quizSeconds?: number
  lessonsPct?: number
  quizPct?: number
  practicePct?: number
  trend?: string | null
  series?: Array<{ date: string; label: string; label_km?: string; seconds: number; formatted: string }>
}

const props = defineProps<{ breakdown?: StudyTimeBreakdown | null; lang: 'km' | 'en' }>()

const km = computed(() => props.lang === 'km')
const series = computed(() => (Array.isArray(props.breakdown?.series) ? props.breakdown!.series! : []))

// Short times are shown in seconds, so a first minute of study never reads as "0h 0m".
const duration = (sec: number) => {
  const n = Math.max(0, Math.round(Number(sec) || 0))
  const h = Math.floor(n / 3600)
  const m = Math.floor((n % 3600) / 60)
  const [H, M, S] = km.value ? ['ម៉ោង', 'នាទី', 'វិនាទី'] : ['h', 'm', 's']
  const one = (value: number, unit: string) => (km.value ? `${value} ${unit}` : `${value}${unit}`)
  if (n < 60) return one(n, S)
  return h ? `${one(h, H)} ${one(m, M)}` : one(m, M)
}
const parts = (text: string) => [...text.matchAll(/(\d+)\s*([^\d\s]+)/g)].map((x) => ({ n: x[1], u: x[2] }))
const totalSeconds = computed(() => series.value.reduce((sum, d) => sum + (Number(d.seconds) || 0), 0))

// Round y-axis steps, in seconds (5 s ... 12 h); four steps always cover the tallest day.
const STEPS = [5, 15, 30, 60, 120, 300, 600, 900, 1800, 3600, 7200, 10800, 14400, 21600, 28800, 36000, 43200]
const axisLabel = (sec: number) => (sec <= 0 ? '0' : duration(sec).replace(/ 0\D+$/, '').replace(/ /g, '').replace('វិនាទី', 'វិ'))
const hasStudyTime = computed(() => series.value.length > 1 && totalSeconds.value > 0)
const chart = computed(() => {
  const max = Math.max(0, ...series.value.map((d) => Number(d.seconds) || 0))
  const step = STEPS.find((s) => s * 4 >= max) ?? Math.ceil(max / 4 / 3600) * 3600
  const last = series.value.length - 1
  return {
    ticks: [4, 3, 2, 1, 0].map((k) => ({ label: axisLabel(step * k), bottom: k * 25 })),
    days: series.value.map((d, i) => ({
      key: d.date || String(i),
      name: i === last ? (km.value ? 'ថ្ងៃនេះ' : 'Today') : km.value ? d.label_km || d.label : d.label,
      value: duration(d.seconds),
      height: ((Number(d.seconds) || 0) / (step * 4)) * 100,
    })),
  }
})

// Exactly one column carries its value: the one under the pointer, otherwise today.
const active = ref<number | null>(null)
const labelled = computed(() => active.value ?? chart.value.days.length - 1)

const trend = computed(() => {
  const m = String(props.breakdown?.trend || '').match(/^([+\-\u2212])?\s*(\d+(?:[.,]\d+)?)\s*%/)
  if (!m || Number(m[2]) === 0) return null
  const down = m[1] === '-' || m[1] === '\u2212'
  return {
    down,
    text: km.value
      ? `${down ? 'តិចជាង' : 'ច្រើនជាង'} 7 ថ្ងៃមុន ${m[2]}%`
      : `${m[2]}% ${down ? 'less' : 'more'} than the 7 days before`,
  }
})

const split = computed(() => {
  const b = props.breakdown
  return [
    { key: 'lessons', label: km.value ? 'មេរៀន' : 'Lessons', pct: Number(b?.lessonsPct) || 0, icon: 'lesson', time: duration(b?.lessonsSeconds ?? 0) },
    { key: 'practice', label: km.value ? 'ការអនុវត្ត' : 'Practice', pct: Number(b?.practicePct) || 0, icon: 'lab', time: duration(b?.practiceSeconds ?? 0) },
    { key: 'quiz', label: 'Quiz', pct: Number(b?.quizPct) || 0, icon: 'quiz', time: duration(b?.quizSeconds ?? 0) },
  ].sort((a, c) => c.pct - a.pct)
})
</script>

<template>
  <DashSection
    :title="km ? 'ពេលវេលាសិក្សា' : 'Study time'"
    href="/student/progress/learning-time"
    :href-label="km ? 'មើលទាំងអស់' : 'View all'"
  >
    <div v-if="hasStudyTime" class="flex-1 grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_14.5rem] gap-6 lg:gap-8">
      <div class="min-w-0 flex flex-col">
        <p class="flex items-baseline gap-3 text-5xl font-light leading-tight tabular-nums text-(color:--d-ink) sm:text-6xl">
          <span v-for="t in parts(duration(totalSeconds))" :key="t.u">{{ t.n }}<span class="ml-1 text-2xl text-(color:--d-accent)">{{ t.u }}</span></span>
        </p>
        <p class="mt-0.5 flex flex-wrap items-center gap-x-2 text-[13px] leading-relaxed text-slate-600 dark:text-slate-300">
          <span>{{ km ? 'ក្នុង 7 ថ្ងៃចុងក្រោយ' : 'in the last 7 days' }}</span>
          <span v-if="trend" class="inline-flex items-center gap-1 font-medium" :class="trend.down ? 'text-slate-700 dark:text-slate-200' : 'text-(color:--d-done)'">
            <component :is="trend.down ? TrendingDown : TrendingUp" class="w-4 h-4" aria-hidden="true" />
            {{ trend.text }}
          </span>
        </p>

        <!-- Columns: one per day. The axis column stops above the day names so ticks meet their grid lines. -->
        <div class="mt-8 flex-1 flex gap-3 max-h-[19rem]">
          <div class="relative min-h-44 mb-8 shrink-0" :class="km ? 'w-14' : 'w-8'" aria-hidden="true">
            <span
              v-for="t in chart.ticks"
              :key="t.bottom"
              class="absolute right-0 translate-y-1/2 text-xs font-inter tabular-nums text-slate-500 dark:text-slate-400 whitespace-nowrap"
              :style="{ bottom: t.bottom + '%' }"
            >{{ t.label }}</span>
          </div>
          <div class="flex-1 min-w-0 flex flex-col">
            <div class="relative flex-1 min-h-44">
              <div
                v-for="t in chart.ticks"
                :key="t.bottom"
                class="absolute inset-x-0 h-px"
                :class="t.bottom === 0 ? 'bg-slate-300 dark:bg-white/20' : 'bg-slate-100 dark:bg-white/[0.06]'"
                :style="{ bottom: t.bottom + '%' }"
                aria-hidden="true"
              ></div>
              <div class="absolute inset-0 grid" :style="{ gridTemplateColumns: `repeat(${chart.days.length}, minmax(0, 1fr))` }">
                <div
                  v-for="(day, i) in chart.days"
                  :key="day.key"
                  role="img"
                  tabindex="0"
                  :aria-label="`${day.name}: ${day.value}`"
                  class="relative outline-none rounded-md focus-visible:outline-2 focus-visible:outline-(color:--d-accent)"
                  @mouseenter="active = i"
                  @mouseleave="active = null"
                  @focus="active = i"
                  @blur="active = null"
                >
                  <span class="absolute inset-y-0 left-1/2 w-9 max-w-[72%] -translate-x-1/2 rounded-[10px] bg-(--d-raised)/60" aria-hidden="true"></span>
                  <span
                    class="nav-motion absolute bottom-0 left-1/2 w-9 max-w-[72%] -translate-x-1/2 rounded-[10px] transition-opacity duration-200"
                    :class="i === labelled ? 'day-bar' : 'day-bar opacity-45'"
                    :style="{ height: day.height > 0 ? `max(10px, ${day.height}%)` : '0' }"
                  ></span>
                  <span
                    v-if="i === labelled"
                    class="absolute left-1/2 -translate-x-1/2 mb-1.5 text-[12.5px] font-semibold font-inter tabular-nums whitespace-nowrap text-slate-900 dark:text-white pointer-events-none"
                    :style="{ bottom: day.height + '%' }"
                  >{{ day.value }}</span>
                </div>
              </div>
            </div>
            <div class="grid h-8 items-end shrink-0" :style="{ gridTemplateColumns: `repeat(${chart.days.length}, minmax(0, 1fr))` }" aria-hidden="true">
              <span
                v-for="(day, i) in chart.days"
                :key="day.key"
                class="text-center text-xs leading-normal whitespace-nowrap"
                :class="i === labelled ? 'font-semibold text-slate-900 dark:text-white' : 'text-slate-500 dark:text-slate-400'"
              >{{ day.name }}</span>
            </div>
          </div>
        </div>
      </div>

      <div class="flex flex-col border-t lg:border-t-0 lg:border-l border-slate-200 dark:border-white/10 pt-5 lg:pt-0 lg:pl-8">
        <h4 class="text-sm font-semibold text-slate-900 dark:text-white">{{ km ? 'ចំណាយពេលលើ' : 'Where the time went' }}</h4>
        <dl class="mt-4 grid flex-1 gap-5 sm:grid-cols-3 lg:grid-cols-1 lg:content-center">
          <div v-for="row in split" :key="row.key" class="flex items-center gap-3.5">
            <span class="grid size-11 shrink-0 place-items-center" aria-hidden="true"><img :src="`/images/glyphs/${row.icon}.svg`" alt="" class="size-8" /></span>
            <div class="min-w-0 flex-1">
              <dt class="flex items-baseline justify-between gap-3 text-[13px] leading-relaxed text-(color:--d-muted)">
                {{ row.label }}
                <span class="tabular-nums">{{ row.pct }}%</span>
              </dt>
              <dd>
                <span class="block text-xl leading-snug tabular-nums text-(color:--d-ink)">{{ row.time }}</span>
                <span class="mt-2 block h-1.5 overflow-hidden rounded-full bg-(--d-raised)" aria-hidden="true">
                  <span class="nav-motion block h-full rounded-full bg-(--d-accent) transition-[width] duration-500" :style="{ width: row.pct + '%' }"></span>
                </span>
              </dd>
            </div>
          </div>
        </dl>
      </div>
    </div>
    <p v-else class="pb-4 text-[15px] leading-relaxed text-slate-500 dark:text-slate-400">
      {{ km ? 'មិនទាន់មានពេលសិក្សាក្នុង 7 ថ្ងៃចុងក្រោយទេ។ បើកមេរៀនមួយដើម្បីចាប់ផ្តើម។' : 'No study time in the last 7 days yet. Open a lesson to start.' }}
    </p>
  </DashSection>
</template>

<style scoped>
.day-bar { background: linear-gradient(to top, var(--d-accent-fill), var(--d-accent)); }
</style>
