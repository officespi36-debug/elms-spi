<script setup lang="ts">
// One quiet strip: study time, quiz average, streak, certificates on a neutral surface, and the
// enrolled courses split into completed / in progress / not started on one segmented bar.
// Trends name their comparison: study time = last 7 days vs the 7 days before
// (DashboardAnalyticsService::getWindowAnalytics); quiz = last attempt vs the one before.
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Award, ClipboardCheck, Clock, Flame } from 'lucide-vue-next'
import UiStatItem from '@/Components/UI/UiStatItem.vue'
import UiSkeleton from '@/Components/UI/UiSkeleton.vue'
import { formatDuration, formatNumber, latinDigits, parseDuration } from '@/utils/format'
import { tr } from '@/utils/tr'

const props = defineProps<{
  stats?: {
    enrolledCount?: number
    inProgressCount?: number
    completedCount?: number
    certificatesCount?: number
    learningTime?: string
  } | null
  studyTrend?: string | null
  dailyAverage?: string | null
  quiz?: { averageScore?: string | null; highestScore?: string | null; attemptsCount?: number; trend?: string | null } | null
  streakDays: number
  lang: string
  loading?: boolean
}>()


const studyValue = computed(() => {
  const d = parseDuration(props.stats?.learningTime)
  return d ? formatDuration(d.hours, d.minutes, props.lang) : '—'
})
// "1h 20m / day" -> "Avg 1h 20m a day" / "មធ្យម 1 ម៉ោង 20 នាទី ក្នុងមួយថ្ងៃ"
const dailyNote = computed(() => {
  const d = parseDuration(props.dailyAverage)
  return d && (d.hours || d.minutes) ? tr('dash.stats.dailyAvg', { value: formatDuration(d.hours, d.minutes, props.lang) }) : undefined
})

const attempts = computed(() => Number(props.quiz?.attemptsCount) || 0)
const quizValue = computed(() => (attempts.value > 0 && props.quiz?.averageScore ? latinDigits(props.quiz.averageScore) : '—'))
const quizNote = computed(() =>
  attempts.value > 0
    ? tr(attempts.value === 1 ? 'dash.stats.bestOne' : 'dash.stats.best', { score: latinDigits(props.quiz?.highestScore || '—'), n: attempts.value })
    : tr('dash.stats.noAttempts'),
)

const certs = computed(() => Number(props.stats?.certificatesCount) || 0)

// Segmented bar. "Not started" is what is left of the enrolled courses.
const enrolled = computed(() => Math.max(0, Number(props.stats?.enrolledCount) || 0))
const completed = computed(() => Math.min(enrolled.value, Math.max(0, Number(props.stats?.completedCount) || 0)))
const inProgress = computed(() => Math.min(enrolled.value - completed.value, Math.max(0, Number(props.stats?.inProgressCount) || 0)))
const notStarted = computed(() => Math.max(0, enrolled.value - completed.value - inProgress.value))
const segments = computed(() => [
  { key: 'completed', n: completed.value, fill: 'bg-success', label: tr('dash.stats.completed') },
  { key: 'inProgress', n: inProgress.value, fill: 'bg-primary', label: tr('dash.stats.inProgress') },
  { key: 'notStarted', n: notStarted.value, fill: 'bg-border-strong', label: tr('dash.stats.notStarted') },
])
const barLabel = computed(() =>
  tr('dash.stats.barAria', { total: enrolled.value, completed: completed.value, inProgress: inProgress.value, notStarted: notStarted.value }),
)
const trendAria = (up: boolean, text: string) => tr(up ? 'dash.stats.trendUp' : 'dash.stats.trendDown', { value: text.replace(/^[+−-]/, '') })
</script>

<template>
  <section aria-labelledby="stats-title" class="rounded-card bg-surface border border-border shadow-card" :aria-busy="loading || undefined" data-dash="stats">
    <h2 id="stats-title" class="sr-only">{{ tr('dash.stats.title') }}</h2>

    <div v-if="loading" class="grid grid-cols-2 lg:grid-cols-4 gap-px p-2">
      <div v-for="n in 4" :key="n" class="flex gap-3 p-3">
        <UiSkeleton class="w-9 h-9 shrink-0" />
        <div class="flex-1 space-y-2"><UiSkeleton class="h-3 w-20" /><UiSkeleton class="h-5 w-24" /></div>
      </div>
    </div>

    <template v-else>
      <div class="grid grid-cols-2 lg:grid-cols-4 p-1 sm:p-2 [&>*]:min-w-0">
        <UiStatItem
          :icon="Clock"
          :label="tr('dash.stats.studyTime')"
          :value="studyValue"
          :trend="studyTrend"
          :comparison="tr('dash.stats.vsPrev7')"
          :note="dailyNote"
          :trend-label="trendAria"
          href="/student/progress/learning-time"
        />
        <UiStatItem
          :icon="ClipboardCheck"
          :label="tr('dash.stats.quizAverage')"
          :value="quizValue"
          :trend="attempts > 1 ? quiz?.trend : null"
          :comparison="tr('dash.stats.vsPrevQuiz')"
          :note="quizNote"
          :trend-label="trendAria"
          href="/student/quizzes/scores"
        />
        <UiStatItem
          :icon="Flame"
          :label="tr('dash.stats.streak')"
          :value="formatNumber(streakDays)"
          :unit="tr(streakDays === 1 ? 'dash.stats.day' : 'dash.stats.days')"
          :note="streakDays >= 7 ? tr('dash.stats.streakGoalMet') : tr('dash.stats.streakGoal')"
          href="/student/progress/achievements"
        />
        <UiStatItem
          :icon="Award"
          :label="tr('dash.stats.certificates')"
          :value="formatNumber(certs)"
          :note="certs > 0 ? tr('dash.stats.certsNote') : tr('dash.stats.certsNone')"
          href="/student/certificates/my-certificates"
        />
      </div>

      <!-- Enrolled courses on one segmented bar -->
      <div class="border-t border-border px-4 sm:px-5 py-3.5">
        <div class="flex items-baseline justify-between gap-3">
          <p class="text-label font-semibold text-fg">
            {{ tr('dash.stats.courses') }}
            <span class="font-normal text-fg-muted tabular-nums">· {{ tr('dash.stats.enrolledN', { n: enrolled }) }}</span>
          </p>
          <Link
            href="/student/my-courses/enrolled"
            prefetch="hover"
            cache-for="30s"
            class="shrink-0 inline-flex items-center min-h-11 -my-3 px-1 rounded-control text-label font-semibold text-primary hover:underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-primary"
          >{{ tr('dash.stats.myCourses') }}</Link>
        </div>
        <div class="mt-2 flex h-2.5 w-full gap-0.5 overflow-hidden rounded-full bg-surface-2" role="img" :aria-label="barLabel">
          <span
            v-for="s in segments"
            v-show="s.n > 0"
            :key="s.key"
            :class="[s.fill, 'h-full first:rounded-l-full last:rounded-r-full']"
            :style="{ flexGrow: s.n, flexBasis: 0 }"
          ></span>
        </div>
        <ul class="mt-2 flex flex-wrap gap-x-5 gap-y-1" role="list" aria-hidden="true">
          <li v-for="s in segments" :key="s.key" class="inline-flex items-center gap-1.5 text-caption text-fg-secondary">
            <span :class="[s.fill, 'w-2.5 h-2.5 rounded-[3px]']"></span>
            {{ s.label }}
            <span class="font-semibold text-fg tabular-nums">{{ s.n }}</span>
          </li>
        </ul>
      </div>
    </template>
  </section>
</template>
