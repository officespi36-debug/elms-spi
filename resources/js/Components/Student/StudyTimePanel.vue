<script setup lang="ts">
import { computed, ref } from 'vue'
import { TrendingDown, TrendingUp } from 'lucide-vue-next'
import DashCard from '@/Components/Student/DashCard.vue'

interface StudyTimeBreakdown {
  total?: string
  lessons?: string
  quiz?: string
  practice?: string
  dailyAverage?: string
  lessonsPct?: number
  quizPct?: number
  practicePct?: number
  trend?: string | null
  series?: Array<{ date: string; label: string; label_km?: string; seconds: number; formatted: string }>
}

const props = defineProps<{ breakdown?: StudyTimeBreakdown | null; lang: 'km' | 'en' }>()

const km = computed(() => props.lang === 'km')
const series = computed(() => (Array.isArray(props.breakdown?.series) ? props.breakdown!.series! : []))

const hasTime = computed(() => series.value.length > 1 && series.value.some((d) => Number(d.seconds) > 0))

// Round y-axis steps, in seconds (5 min ... 12 h); four steps always cover the tallest day.
const STEPS = [300, 600, 900, 1800, 3600, 7200, 10800, 14400, 21600, 28800, 36000, 43200]
const axisLabel = (sec: number) => {
  if (sec <= 0) return '0'
  const h = Math.floor(sec / 3600)
  const m = Math.round((sec % 3600) / 60)
  if (!h) return `${m}m`
  return m ? `${h}h${m}m` : `${h}h`
}
const chart = computed(() => {
  const max = Math.max(0, ...series.value.map((d) => Number(d.seconds) || 0))
  const step = STEPS.find((s) => s * 4 >= max) ?? Math.ceil(max / 4 / 3600) * 3600
  const last = series.value.length - 1
  return {
    ticks: [4, 3, 2, 1, 0].map((k) => ({ label: axisLabel(step * k), bottom: k * 25 })),
    days: series.value.map((d, i) => ({
      key: d.date || String(i),
      name: i === last ? (km.value ? 'ថ្ងៃនេះ' : 'Today') : km.value ? d.label_km || d.label : d.label,
      value: d.formatted,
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
    { key: 'lessons', label: km.value ? 'មេរៀន' : 'Lessons', pct: Number(b?.lessonsPct) || 0, time: b?.lessons || '0h 0m' },
    { key: 'practice', label: km.value ? 'ការអនុវត្ត' : 'Practice', pct: Number(b?.practicePct) || 0, time: b?.practice || '0h 0m' },
    { key: 'quiz', label: 'Quiz', pct: Number(b?.quizPct) || 0, time: b?.quiz || '0h 0m' },
  ].sort((a, c) => c.pct - a.pct)
})
</script>

<template>
  <DashCard
    dash-icon="study_time"
    :title="km ? 'ពេលវេលាសិក្សា' : 'Study time'"
    href="/student/progress/learning-time"
    :href-label="km ? 'មើលទាំងអស់' : 'View all'"
  >
    <div v-if="hasTime" class="flex-1 grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_14.5rem] gap-6 lg:gap-8">
      <div class="min-w-0 flex flex-col">
        <p class="font-inter text-[28px] font-semibold leading-tight tracking-[-0.02em] tabular-nums text-slate-900 dark:text-white">
          {{ breakdown?.total || '0h 0m' }}
        </p>
        <p class="mt-0.5 flex flex-wrap items-center gap-x-2 text-[13px] leading-relaxed text-slate-600 dark:text-slate-300">
          <span>{{ km ? 'ក្នុង 7 ថ្ងៃចុងក្រោយ' : 'in the last 7 days' }}</span>
          <span v-if="trend" class="inline-flex items-center gap-1 font-medium" :class="trend.down ? 'text-slate-700 dark:text-slate-200' : 'text-emerald-700 dark:text-[#82d9b4]'">
            <component :is="trend.down ? TrendingDown : TrendingUp" class="w-4 h-4" aria-hidden="true" />
            {{ trend.text }}
          </span>
        </p>

        <!-- Columns: one per day. The axis column stops above the day names so ticks meet their grid lines. -->
        <div class="mt-8 flex-1 flex gap-3 max-h-[19rem]">
          <div class="relative w-8 min-h-44 mb-8 shrink-0" aria-hidden="true">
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
                  class="relative outline-none rounded-md focus-visible:outline-2 focus-visible:outline-[#7045F5]"
                  @mouseenter="active = i"
                  @mouseleave="active = null"
                  @focus="active = i"
                  @blur="active = null"
                >
                  <span
                    class="nav-motion absolute bottom-0 left-1/2 -translate-x-1/2 w-6 max-w-[70%] rounded-t-[4px] transition-colors duration-200"
                    :class="i === labelled ? 'bg-[#6a3df0] dark:bg-[#a196f1]' : 'bg-[#b7a6f8] dark:bg-[#564d8c]'"
                    :style="{ height: day.height > 0 ? `max(3px, ${day.height}%)` : '0' }"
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
        <dl class="mt-4 lg:mt-1 flex-1 grid gap-5 sm:grid-cols-3 sm:gap-6 lg:grid-cols-1 lg:grid-rows-3 lg:gap-0 lg:divide-y lg:divide-slate-200 lg:dark:divide-white/10">
          <div v-for="row in split" :key="row.key" class="flex flex-col justify-center">
            <dt class="flex items-baseline justify-between gap-3 text-sm text-slate-700 dark:text-slate-200">
              {{ row.label }}
              <span class="font-inter tabular-nums text-[13px] text-slate-500 dark:text-slate-400">{{ row.pct }}%</span>
            </dt>
            <dd>
              <span class="block font-inter text-xl font-semibold leading-snug tabular-nums text-slate-900 dark:text-white">{{ row.time }}</span>
              <span class="mt-2 block h-1.5 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden" aria-hidden="true">
                <span class="nav-motion block h-full rounded-full bg-[#6a3df0] dark:bg-[#a196f1] transition-[width] duration-500" :style="{ width: row.pct + '%' }"></span>
              </span>
            </dd>
          </div>
        </dl>
      </div>
    </div>
    <!-- Nothing recorded yet: a week of empty days says more than an empty chart. -->
    <div v-else class="flex-1 flex flex-col items-center justify-center text-center py-8">
      <ul class="flex gap-2 sm:gap-3" aria-hidden="true">
        <li v-for="day in chart.days" :key="day.key" class="flex flex-col items-center gap-2">
          <span class="w-8 h-14 sm:w-10 sm:h-16 rounded-xl border-2 border-dashed border-slate-300 dark:border-white/20"></span>
          <span class="text-xs leading-normal text-slate-600 dark:text-slate-300">{{ day.name }}</span>
        </li>
      </ul>
      <p class="mt-6 text-base font-semibold leading-relaxed text-slate-900 dark:text-white">{{ km ? 'មិនទាន់មានម៉ោងសិក្សាក្នុង 7 ថ្ងៃនេះ' : 'No study time in the last 7 days' }}</p>
      <p class="mt-1 text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ km ? 'បើកមេរៀនមួយ ម៉ោងសិក្សារបស់អ្នកនឹងបង្ហាញនៅទីនេះ។' : 'Open a lesson and your time will show up here.' }}</p>
    </div>
  </DashCard>
</template>
