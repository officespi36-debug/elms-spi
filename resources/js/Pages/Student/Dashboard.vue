<script setup lang="ts">
// Student Dashboard. Its one job: get the student back into the right lesson fast.
// Order: compact greeting -> Continue learning (hero) + Due soon -> one quiet stats strip ->
// today's goals, an AI suggestion with its reason, announcements.
// Props and data are unchanged; only how they are shown changed.
import { ref, computed, onMounted, onBeforeUnmount, watch } from 'vue'
import { usePage, router } from '@inertiajs/vue3'
import { AlertCircle, RefreshCw, WifiOff } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import TodaysGoalWidget from '@/Components/Student/TodaysGoalWidget.vue'
import ContinueHero from '@/Components/Student/Dashboard/ContinueHero.vue'
import DueSoonList from '@/Components/Student/Dashboard/DueSoonList.vue'
import StatsStrip from '@/Components/Student/Dashboard/StatsStrip.vue'
import AiSuggestionCard from '@/Components/Student/Dashboard/AiSuggestionCard.vue'
import AnnouncementsCard from '@/Components/Student/Dashboard/AnnouncementsCard.vue'
import UiPageHeader from '@/Components/UI/UiPageHeader.vue'
import UiEmptyState from '@/Components/UI/UiEmptyState.vue'
import { i18n } from '@/Services/i18n'
import { latinDigits } from '@/utils/format'
import { tr } from '@/utils/tr'

const props = defineProps<{
  // true when the server showed its stored copy and is rebuilding it in the background
  dashboardStale?: boolean
  studentProfile?: {
    id: number
    student_id?: string | number
    major?: string
    major_en?: string
    greeting_kh?: string
    greeting_en?: string
    time_greeting?: string
    name: string
    name_kh?: string
    email?: string
    avatar?: string | null
    avatar_url?: string | null
  }
  academicTerm?: {
    id?: number | null
    code?: string | null
    name?: string | null
    semesterName?: string | null
    semesterNum?: string | null
    en: string
    km: string
  }
  announcements?: Array<{
    id: number
    title_en: string
    title_kh: string
    body_en: string
    body_kh: string
    priority?: string
    is_pinned?: boolean
    is_read?: boolean
    created_at?: string
    href?: string
  }>
  unreadAnnouncementsCount?: number
  hasStudiedBefore?: boolean
  stats?: {
    enrolledCount: number
    inProgressCount: number
    completedCount: number
    certificatesCount: number
    learningTime: string
    averageScore: string
    studyHours?: number
    studyMinutes?: number
    averageScoreNum?: number
  }
  continueCourse?: {
    id?: number
    title: string
    title_kh?: string
    chapter: string
    chapter_kh?: string
    major_name?: string
    major_kh?: string
    lessons_total?: number
    lessons_done?: number
    last_accessed?: string
    last_accessed_km?: string
    teacher: string
    teacher_kh?: string
    progress: number
    lastLesson: string
    lastLesson_kh?: string
    timeLeft: string
    thumbnail?: string | null
    href: string
    overviewHref?: string
  } | null
  dbCourses?: Array<{
    id: number
    title: string
    title_kh?: string
    major_name?: string
    major_kh?: string
    lessons_total?: number
    lessons_done?: number
    last_accessed?: string
    last_accessed_km?: string
    teacher: string
    teacher_kh?: string
    progress: number
    status: 'in_progress' | 'completed' | 'not_started' | 'no_content'
    statusLabel: string
    badgeClass: string
    iconType: string
    iconColor: string
    bgGradient?: string
    thumbnail?: string | null
    href: string
    continue_url?: string
    overview_url?: string
  }>
  recentActivities?: Array<{
    id: string | number
    type: 'lesson' | 'quiz' | 'assignment' | 'play' | 'check' | 'doc' | string
    iconBg?: string
    title: string
    title_km?: string
    course: string
    course_km?: string
    time: string
    time_km?: string
    href: string
    progress?: number
    percent?: number
    score?: number | string
    status?: string
    status_km?: string
    category?: string
    category_km?: string
  }>
  upcomingEvents?: Array<{
    id: string | number
    type: 'quiz' | 'live' | 'assignment' | string
    title: string
    title_km?: string
    course: string
    course_km?: string
    date: string
    date_km?: string
    time: string
    time_km?: string
    status?: 'urgent' | 'due_soon' | 'upcoming' | string
    status_km?: string
    href: string
  }>
  todayGoals?: {
    completedCount: number
    totalCount: number
    percentage: number
    items: Array<{
      id: string | number
      titleEn?: string
      titleKm?: string
      title?: string
      completed?: boolean
      isCompleted?: boolean
      href?: string
      targetRoute?: string
      createdAt?: number
    }>
  }
  enrollments?: any[]
  studyTimeBreakdown?: {
    total: string
    lessons: string
    practice: string
    quiz: string
    dailyAverage: string
    lessonsPct: number
    practicePct: number
    quizPct: number
    trend?: string | null
    trendPct?: number | null
    series?: Array<{
      date: string
      label: string
      label_km?: string
      seconds: number
      formatted: string
    }>
  }
  quizPerformance?: {
    hasData?: boolean
    attemptsCount?: number
    averageScore: string | null
    averageScoreNum: number | null
    correctPct: string | null
    incorrectPct: string | null
    highestScore: string | null
    trend: string | null
  }
  aiRecommendations?: Array<{
    id: number
    type: string
    title: string
    title_km?: string
    badge: string
    badge_km?: string
    desc: string
    desc_km?: string
    actionLabel: string
    actionLabel_km?: string
    actionHref: string
  }>
  achievements?: Array<{
    id: string
    title: string
    title_km?: string
    desc: string
    desc_km?: string
    type: string
    color: string
    shadowColor?: string
    progress?: string
    progress_km?: string
    metric?: number
    bestScore?: number
    href: string
    unlocked?: boolean
  }>
}>()

const page = usePage<any>()
const user = computed(() => page.props.auth?.user || {})
const currentLang = computed(() => i18n.locale.value)
const km = computed(() => currentLang.value === 'km')

// ── Greeting ────────────────────────────────────────────────────────────────
// Time of day in Cambodia, worked out in the browser: the server's copy of the dashboard can be
// hours old when it is served from its cache.
const dayPart = (() => {
  const hour = Number(new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Phnom_Penh', hour: 'numeric', hourCycle: 'h23' }).format(new Date()))
  return hour >= 5 && hour < 12 ? 'morning' : hour >= 12 && hour < 17 ? 'afternoon' : hour >= 17 && hour < 21 ? 'evening' : 'night'
})()
const greeting = computed(() => tr(`dash.greet.${dayPart}`))

const studentName = computed(() => {
  const p = props.studentProfile
  const u: any = user.value
  return km.value ? p?.name_kh || u?.name_kh || p?.name || u?.name || '' : p?.name || u?.name || ''
})
const program = computed(() => {
  const p = props.studentProfile
  const u: any = user.value
  return latinDigits(km.value ? p?.major || u?.major?.name_kh || u?.major?.name || '' : p?.major_en || u?.major?.name || p?.major || '')
})
// The server writes the Khmer term with Khmer digits ("ឆមាសទី ១ • ២០២៦"): shown with Latin digits.
const term = computed(() => latinDigits(km.value ? props.academicTerm?.km || props.academicTerm?.en : props.academicTerm?.en || props.academicTerm?.km))

const avatarUrl = computed<string | null>(() => {
  const p = props.studentProfile
  const u: any = user.value
  return p?.avatar || p?.avatar_url || u?.avatar_url || u?.avatar || null
})
const avatarFailed = ref(false)
watch(avatarUrl, () => { avatarFailed.value = false })
const initials = computed(() => {
  const parts = String(props.studentProfile?.name || (user.value as any)?.name || '').trim().split(/\s+/).filter(Boolean)
  return ((parts[0]?.[0] || '') + (parts.length > 1 ? parts[parts.length - 1][0] : '')).toUpperCase() || 'S'
})

// ── Data, loading and errors ────────────────────────────────────────────────
// The server sends everything with the page. Only when stats are missing does the page ask the
// API (skeletons meanwhile); if that fails as well, an error with a retry button is shown.
const loading = ref(!props.stats)
const loadError = ref(false)
const isRefreshing = ref(false)
const liveStats = ref<any>(props.stats || null)

async function loadDashboard() {
  loadError.value = false
  if (props.stats) {
    liveStats.value = props.stats
    loading.value = false
    return
  }

  loading.value = true
  try {
    const response = await fetch('/api/student/dashboard', {
      credentials: 'same-origin',
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    })
    if (response.ok) {
      const data = await response.json()
      liveStats.value = data.stats || data
    } else {
      loadError.value = true
    }
  } catch (err: any) {
    console.warn('Dashboard API fallback:', err)
    loadError.value = true
  }
  loading.value = false
}

// Asks the server for fresh props (it rebuilds its stored copy with ?refresh=1).
const refreshDashboard = (onFinish?: () => void) => {
  if (isRefreshing.value) return
  isRefreshing.value = true
  router.get('/student/dashboard', { refresh: 1 }, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    only: [
      'stats',
      'continueCourse',
      'dbCourses',
      'recentActivities',
      'upcomingEvents',
      'todayGoals',
      'studyTimeBreakdown',
      'quizPerformance',
      'aiRecommendations',
      'achievements',
      'unreadAnnouncementsCount',
      'announcements',
      'academicTerm',
    ],
    onFinish: () => {
      isRefreshing.value = false
      onFinish?.()
    },
  })
}
const retry = () => refreshDashboard(() => { if (!props.stats) loadDashboard() })

watch(() => props.stats, (newStats) => {
  if (newStats) {
    liveStats.value = newStats
    loading.value = false
    loadError.value = false
  }
}, { deep: true })

// The server sent its stored dashboard and is rebuilding it after the response. Reload
// quietly (async, no progress bar, keep scroll) until the fresh copy arrives, so the numbers
// update in place. async: true means a click on a link is never cancelled by this reload.
const FRESH_RELOAD_DELAYS = [4000, 6000, 8000, 12000, 20000]
let freshReloadTimer: ReturnType<typeof setTimeout> | null = null
let freshReloadAttempt = 0
function scheduleFreshReload() {
  if (freshReloadTimer || freshReloadAttempt >= FRESH_RELOAD_DELAYS.length) return
  freshReloadTimer = setTimeout(() => {
    freshReloadTimer = null
    freshReloadAttempt++
    router.reload({
      async: true,
      showProgress: false,
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => { if (props.dashboardStale) scheduleFreshReload() },
    })
  }, FRESH_RELOAD_DELAYS[freshReloadAttempt])
}

// Offline: the page keeps what it has and says so.
const online = ref(typeof navigator === 'undefined' ? true : navigator.onLine)
const syncOnline = () => { online.value = navigator.onLine }

onMounted(() => {
  loadDashboard()
  if (props.dashboardStale) scheduleFreshReload()
  window.addEventListener('online', syncOnline)
  window.addEventListener('offline', syncOnline)
})
onBeforeUnmount(() => {
  if (freshReloadTimer) clearTimeout(freshReloadTimer)
  freshReloadTimer = null
  freshReloadAttempt = FRESH_RELOAD_DELAYS.length
  window.removeEventListener('online', syncOnline)
  window.removeEventListener('offline', syncOnline)
})

// Learning streak: days in a row, from the "streak" achievement's metric.
const streakDays = computed(() => {
  const metric = props.achievements?.find((a) => a.id === 'streak')?.metric
  return typeof metric === 'number' && metric > 0 ? metric : 0
})
</script>

<template>
  <StudentLayout
    :title="tr('dash.title')"
    :breadcrumbs="[{ label: tr('dash.crumbHome') }, { label: tr('dash.crumbDashboard') }]"
  >
    <div class="space-y-5 lg:space-y-6 notranslate" translate="no" data-dash="page">
      <!-- 1. Compact greeting: who, program, term -->
      <UiPageHeader :eyebrow="greeting" :title="studentName || tr('dash.student')" data-dash="greeting">
        <template #leading>
          <span class="w-11 h-11 sm:w-12 sm:h-12 shrink-0 rounded-full overflow-hidden bg-primary-soft text-primary flex items-center justify-center text-label font-semibold" aria-hidden="true">
            <img v-if="avatarUrl && !avatarFailed" :src="avatarUrl" alt="" class="w-full h-full object-cover" @error="avatarFailed = true" />
            <template v-else>{{ initials }}</template>
          </span>
        </template>
        <template v-if="program || term" #meta>
          <span>{{ program }}</span><span v-if="program && term" aria-hidden="true"> · </span><span class="tabular-nums">{{ term }}</span>
        </template>
      </UiPageHeader>

      <!-- Offline: what the student sees may be out of date -->
      <p v-if="!online" role="status" class="flex items-start gap-2.5 rounded-card border border-border bg-warning-soft px-4 py-3 text-label text-fg leading-[1.7]">
        <WifiOff class="w-4 h-4 mt-1 shrink-0 text-warning" :stroke-width="2.2" aria-hidden="true" />
        <span>{{ tr('dash.offline') }}</span>
      </p>

      <!-- Could not load: one clear message and a retry -->
      <section v-if="loadError && !liveStats" class="rounded-card bg-surface border border-border shadow-card" data-dash="error">
        <UiEmptyState
          variant="error"
          :icon="AlertCircle"
          :title="tr('dash.errorTitle')"
          :description="tr('dash.errorText')"
          :action-label="tr('dash.retry')"
          :action-icon="RefreshCw"
          :busy="isRefreshing"
          @action="retry"
        />
      </section>

      <template v-else>
        <!-- 2. Continue learning (the main task) + 3. Due soon -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 lg:gap-6">
          <ContinueHero class="xl:col-span-8" :course="props.continueCourse" :lang="currentLang" :loading="loading" />
          <DueSoonList class="xl:col-span-4" :events="props.upcomingEvents" :lang="currentLang" :loading="loading" />
        </div>

        <!-- 4. One quiet stats strip -->
        <StatsStrip
          :stats="liveStats"
          :study-trend="props.studyTimeBreakdown?.trend"
          :daily-average="props.studyTimeBreakdown?.dailyAverage"
          :quiz="props.quizPerformance"
          :streak-days="streakDays"
          :lang="currentLang"
          :loading="loading"
        />
      </template>

      <!-- 5. Today's goals, AI suggestion, announcements -->
      <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 lg:gap-6">
        <TodaysGoalWidget
          :initial-goals="props.todayGoals"
          :user-id="user?.id"
          :current-lang="currentLang"
          :is-loading="loading"
        />
        <AiSuggestionCard
          :items="props.aiRecommendations"
          :exclude="props.continueCourse?.href"
          :lang="currentLang"
          :loading="loading"
        />
        <AnnouncementsCard
          class="md:col-span-2 xl:col-span-1"
          :items="props.announcements"
          :unread="props.unreadAnnouncementsCount ?? 0"
          :lang="currentLang"
          :loading="loading"
        />
      </div>
    </div>
  </StudentLayout>
</template>
