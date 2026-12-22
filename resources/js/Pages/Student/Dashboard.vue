<script setup lang="ts">
import { ref, computed, onMounted, onBeforeUnmount, watch } from 'vue'
import { Link, usePage, router } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import TodaysGoalWidget from '@/Components/Student/TodaysGoalWidget.vue'
import WelcomeBanner from '@/Components/Student/WelcomeBanner.vue'
import DashCard from '@/Components/Student/DashCard.vue'
import KpiCard from '@/Components/Student/KpiCard.vue'
import DashIcon from '@/Components/Student/DashIcon.vue'
import StudyTimePanel from '@/Components/Student/StudyTimePanel.vue'
import type { DashIconName } from '@/Components/Student/dashIcons'
import { i18n } from '@/Services/i18n'
import {
  Play,
  BookOpen,
  ArrowRight,
  NotebookPen,
  RefreshCw,
  Check,
} from 'lucide-vue-next'

const props = defineProps<{
  // true when the server showed its stored copy and is rebuilding it in the background
  dashboardStale?: boolean
  dashboardUnavailable?: boolean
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
  skillPractice?: {
    majorCode: string
    majorName: string
    majorNameEn?: string
    majorNameKh?: string
    remaining: number
    total: number
    streak: number
    newCount: number
    href: string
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
}>()

const page = usePage<any>()
const user = computed(() => page.props.auth?.user || {})
const currentLang = computed(() => i18n.locale.value)

const practiceAction = computed(() => {
  const practice = props.skillPractice
  const km = currentLang.value === 'km'
  if (!practice?.total) return km ? 'មើលលំហាត់' : 'View exercises'
  if (!practice.remaining) return km ? 'អនុវត្តម្ដងទៀត' : 'Practice again'
  if (practice.remaining === practice.total) return km ? 'ចាប់ផ្ដើមអនុវត្ត' : 'Start practicing'
  return km ? 'បន្តអនុវត្ត' : 'Continue practicing'
})

// Determine whether student has actually studied before
const hasStudiedBefore = computed<boolean>(() => {
  if (typeof props.hasStudiedBefore === 'boolean') {
    return props.hasStudiedBefore
  }
  const enrolledCount = props.stats?.enrolledCount ?? props.enrollments?.length ?? props.dbCourses?.length ?? 0
  if (enrolledCount === 0) return false
  const inProgress = props.stats?.inProgressCount ?? 0
  const completed = props.stats?.completedCount ?? 0
  const hasContinue = Boolean(props.continueCourse && props.continueCourse.title)
  const hasActivities = Boolean(props.recentActivities && props.recentActivities.length > 0)
  return inProgress > 0 || completed > 0 || hasContinue || hasActivities
})

const formatStudyDuration = (timeStr?: string | null): string => {
  if (!timeStr) return currentLang.value === 'km' ? '0h 0m' : '0h 0m'
  return timeStr
}

// Loading & Animation System (zero-flash when Inertia props are already hydrated)
const loading = ref(!props.stats)
const loadingStep = ref<'skeleton' | 'counting' | 'ready'>(props.stats ? 'ready' : 'skeleton')
const isRefreshing = ref(false)
const justSynced = ref(false)
let syncedTimer: ReturnType<typeof setTimeout> | null = null
const error = ref('')
const liveStats = ref<any>(props.stats || null)

const DEFAULT_COURSE_THUMB = '/images/courses/default-study-book.png'
const handleCourseImgError = (e: Event) => {
  const img = e.target as HTMLImageElement | null
  if (img && !img.src.endsWith(DEFAULT_COURSE_THUMB)) {
    img.src = DEFAULT_COURSE_THUMB
  }
}

const refreshDashboard = () => {
  if (isRefreshing.value) return
  isRefreshing.value = true
  justSynced.value = false
  router.get('/student/dashboard', { refresh: 1 }, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    only: [
      'dashboardUnavailable',
      'dashboardStale',
      'studentProfile',
      'enrollments',
      'hasStudiedBefore',
      'stats',
      'continueCourse',
      'dbCourses',
      'recentActivities',
      'upcomingEvents',
      'todayGoals',
      'studyTimeBreakdown',
      'skillPractice',
      'quizPerformance',
      'unreadAnnouncementsCount',
      'announcements',
      'academicTerm',
    ],
    onSuccess: () => {
      if (props.dashboardUnavailable) return
      justSynced.value = true
      if (syncedTimer) clearTimeout(syncedTimer)
      syncedTimer = setTimeout(() => {
        justSynced.value = false
      }, 2400)
    },
    onFinish: () => {
      isRefreshing.value = false
    },
  })
}

// Animated count-up values
const animatedEnrolled = ref(0)
const animatedInProgress = ref(0)
const animatedCompleted = ref(0)
const animatedCertificates = ref(0)
const animatedStudyHours = ref(0)
const animatedStudyMinutes = ref(0)

const parseStudyTime = (timeStr: string) => {
  if (!timeStr) return { hours: 0, minutes: 0 }
  const hMatch = timeStr.match(/(\d+)\s*h/)
  const mMatch = timeStr.match(/(\d+)\s*m/)
  return {
    hours: hMatch ? parseInt(hMatch[1], 10) : 0,
    minutes: mMatch ? parseInt(mMatch[1], 10) : 0,
  }
}

function runCountUp(targets: {
  enrolled: number
  inProgress: number
  completed: number
  certificates: number
  studyHours: number
  studyMinutes: number
}) {
  const prefersReduced = typeof window !== 'undefined' && window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches

  if (prefersReduced) {
    animatedEnrolled.value = targets.enrolled
    animatedInProgress.value = targets.inProgress
    animatedCompleted.value = targets.completed
    animatedCertificates.value = targets.certificates
    animatedStudyHours.value = targets.studyHours
    animatedStudyMinutes.value = targets.studyMinutes
    loadingStep.value = 'ready'
    loading.value = false
    return
  }

  loadingStep.value = 'counting'
  const duration = 450
  const startTime = performance.now()

  function step(currentTime: number) {
    const elapsed = currentTime - startTime
    const progress = Math.min(elapsed / duration, 1)
    const easeOut = 1 - Math.pow(1 - progress, 3)

    animatedEnrolled.value = Math.round(targets.enrolled * easeOut)
    animatedInProgress.value = Math.round(targets.inProgress * easeOut)
    animatedCompleted.value = Math.round(targets.completed * easeOut)
    animatedCertificates.value = Math.round(targets.certificates * easeOut)
    animatedStudyHours.value = Math.round(targets.studyHours * easeOut)
    animatedStudyMinutes.value = Math.round(targets.studyMinutes * easeOut)

    if (progress < 1) {
      requestAnimationFrame(step)
    } else {
      loadingStep.value = 'ready'
      loading.value = false
    }
  }

  requestAnimationFrame(step)
}

async function loadDashboard() {
  error.value = ''
  if (props.stats) {
    liveStats.value = props.stats
    loading.value = false
    loadingStep.value = 'ready'
    return
  }

  loading.value = true
  loadingStep.value = 'skeleton'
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
    }
  } catch (err: any) {
    console.warn('Dashboard API fallback:', err)
  }

  const activeStats = liveStats.value || props.stats || {}
  const targetEnrolled = Number(activeStats.enrolledCount ?? 0)
  const targetInProgress = Number(activeStats.inProgressCount ?? 0)
  const targetCompleted = Number(activeStats.completedCount ?? 0)
  const targetCerts = Number(activeStats.certificatesCount ?? 0)
  const parsedTime = parseStudyTime(activeStats.learningTime || '0h 0m')
  const targetHours = Number(activeStats.studyHours ?? parsedTime.hours ?? 0)
  const targetMinutes = Number(activeStats.studyMinutes ?? parsedTime.minutes ?? 0)

  runCountUp({
    enrolled: targetEnrolled,
    inProgress: targetInProgress,
    completed: targetCompleted,
    certificates: targetCerts,
    studyHours: targetHours,
    studyMinutes: targetMinutes,
  })
}

onMounted(() => {
  loadDashboard()
  if (props.dashboardStale) scheduleFreshReload()
})

// Hover-prefetch only list pages, so a click shows the page at once. Lesson, quiz and AI chat
// pages are left out because opening them records something (seen_at, attempts, chats).
const canPrefetch = (href?: string | null): boolean =>
  !!href && href.startsWith('/student/')
  && !/\/lessons\/|\/my-courses\/current|\/ai-tutor|\/quizzes\/(practice|take|attempt)/.test(href)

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
onBeforeUnmount(() => {
  if (freshReloadTimer) clearTimeout(freshReloadTimer)
  freshReloadTimer = null
  freshReloadAttempt = FRESH_RELOAD_DELAYS.length
})

watch(() => props.stats, (newStats) => {
  if (newStats) {
    liveStats.value = newStats
  }
}, { deep: true })

// "+4% vs last test" -> "+4%" so trend badges stay short.
const shortTrend = (t?: string | null): string | null => {
  if (!t) return null
  const m = String(t).match(/^[+\-\u2212]?\s*\d+(?:[.,]\d+)?\s*%/)
  return m ? m[0].replace(/\s+/g, '') : null
}

// Icon for a recent activity, keyed by type.
const activityIcon = (type?: string): DashIconName =>
  type === 'quiz' || type === 'check' ? 'quiz' : type === 'assignment' || type === 'doc' ? 'goals' : 'in_progress'

const itemTypeLabel = (type?: string) => {
  const km = currentLang.value === 'km'
  if (type === 'quiz' || type === 'check') return km ? 'កម្រងសំណួរ' : 'Quiz'
  if (type === 'assignment' || type === 'doc') return km ? 'កិច្ចការ' : 'Assignment'
  if (type === 'live') return km ? 'ផ្ទាល់' : 'Live'
  return km ? 'មេរៀន' : 'Lesson'
}

// Share of enrolled courses that are in progress / completed, for the KPI captions.
const statShare = computed<Record<string, number>>(() => {
  const s: any = liveStats.value || props.stats || {}
  const enrolled = Number(s.enrolledCount) || 0
  const pct = (n: unknown) => (enrolled > 0 ? Math.min(100, Math.round(((Number(n) || 0) / enrolled) * 100)) : 0)
  return { in_progress: pct(s.inProgressCount), completed: pct(s.completedCount) }
})

// Today's goals progress shown in the welcome banner; kept in sync by the goals widget.
const goalsProgress = ref({
  done: Number(props.todayGoals?.completedCount) || 0,
  total: Number(props.todayGoals?.totalCount) || 0,
})
const onGoalsProgress = (value: { done: number; total: number }) => {
  goalsProgress.value = { done: value.done, total: value.total }
}

const statsCards = computed(() => {
  const activeStats = liveStats.value || props.stats || {
    enrolledCount: 0,
    inProgressCount: 0,
    completedCount: 0,
    learningTime: '0h 0m',
  }

  let enrolledDisplay = (activeStats.enrolledCount ?? 0).toString()
  let inProgressDisplay = (activeStats.inProgressCount ?? 0).toString()
  let completedDisplay = (activeStats.completedCount ?? 0).toString()
  let studyTimeDisplay = activeStats.learningTime || '0h 0m'

  if (loadingStep.value === 'counting') {
    enrolledDisplay = animatedEnrolled.value.toString()
    inProgressDisplay = animatedInProgress.value.toString()
    completedDisplay = animatedCompleted.value.toString()
    studyTimeDisplay = `${animatedStudyHours.value}h ${animatedStudyMinutes.value}m`
  }

  return [
    {
      type: 'enrolled',
      title: currentLang.value === 'km' ? 'វគ្គសិក្សាចុះឈ្មោះ' : 'Enrolled Courses',
      value: enrolledDisplay,
      subtitle: currentLang.value === 'km' ? 'វគ្គដែលបានចុះឈ្មោះ' : 'All enrolled courses',
      gradient: 'from-[#6E42E5] to-[#8C65F7]',
      wavePath: 'M0 18 Q 20 4, 40 14 T 70 6 T 100 12 L 100 25 L 0 25 Z',
      waveLine: 'M0 18 Q 20 4, 40 14 T 70 6 T 100 12',
      href: '/student/my-courses/enrolled',
    },
    {
      type: 'in_progress',
      title: currentLang.value === 'km' ? 'កំពុងសិក្សា' : 'In Progress',
      value: inProgressDisplay,
      subtitle: currentLang.value === 'km' ? 'កំពុងដំណើរការ' : 'In Progress',
      gradient: 'from-[#2563EB] to-[#3B82F6]',
      wavePath: 'M0 20 Q 25 8, 45 16 T 75 4 T 100 10 L 100 25 L 0 25 Z',
      waveLine: 'M0 20 Q 25 8, 45 16 T 75 4 T 100 10',
      href: '/student/my-courses/current',
    },
    {
      type: 'completed',
      title: currentLang.value === 'km' ? 'បានបញ្ចប់' : 'Completed',
      value: completedDisplay,
      subtitle: currentLang.value === 'km' ? 'បញ្ចប់ជោគជ័យ' : 'Completed Courses',
      gradient: 'from-[#10B981] to-[#34D399]',
      wavePath: 'M0 16 Q 20 22, 45 8 T 75 14 T 100 4 L 100 25 L 0 25 Z',
      waveLine: 'M0 16 Q 20 22, 45 8 T 75 14 T 100 4',
      href: '/student/my-courses/completed',
    },
    {
      type: 'study_time',
      title: currentLang.value === 'km' ? 'ម៉ោងសិក្សា 7 ថ្ងៃចុងក្រោយ' : 'Study time · Last 7 days',
      value: formatStudyDuration(studyTimeDisplay),
      subtitle: currentLang.value === 'km' ? 'ម៉ោងបានកត់ត្រា' : 'Total Study Time',
      gradient: 'from-[#0EA5E9] to-[#38BDF8]',
      wavePath: 'M0 19 Q 25 10, 50 18 T 80 8 T 100 12 L 100 25 L 0 25 Z',
      waveLine: 'M0 19 Q 25 10, 50 18 T 80 8 T 100 12',
      href: '/student/progress/learning-time',
    },
  ]
})

// Continue Learning Course
const continueCourseData = computed(() => {
  return props.continueCourse || null
})

const heroHeading = computed(() => {
  const km = currentLang.value === 'km'
  const p = continueCourseData.value?.progress ?? 0
  if (p === 100) return km ? 'វគ្គដែលបានរៀនចប់' : 'Course completed'
  return p > 0 ? (km ? 'បន្តការសិក្សា' : 'Continue learning') : (km ? 'វគ្គត្រូវចាប់ផ្ដើម' : 'Ready to start')
})
const heroAction = computed(() => {
  const km = currentLang.value === 'km'
  const p = continueCourseData.value?.progress ?? 0
  if (p === 100) return km ? 'ពិនិត្យវគ្គឡើងវិញ' : 'Review course'
  return p > 0 ? (km ? 'រៀនបន្ត' : 'Continue') : (km ? 'ចាប់ផ្ដើមរៀន' : 'Start lesson')
})
// Long courses would turn into slivers, so they get a plain bar instead.
const heroSegments = computed<boolean[]>(() => {
  const total = Number(continueCourseData.value?.lessons_total) || 0
  if (total < 1 || total > 20) return []
  const done = Number(continueCourseData.value?.lessons_done) || 0
  return Array.from({ length: total }, (_, i) => i < done)
})
// "1:15:00" and "50:00" read like a clock; write them as a length of time.
const heroDuration = computed(() => {
  const raw = continueCourseData.value?.timeLeft
  if (!raw || raw === 'Completed') return ''
  const m = raw.match(/^(?:(\d+):)?(\d{1,2}):(\d{2})$/)
  if (!m) return raw
  const km = currentLang.value === 'km'
  const h = Number(m[1]) || 0
  const min = Number(m[2]) || (h ? 0 : 1)
  return [h ? `${h} ${km ? 'ម៉ោង' : 'h'}` : '', min ? `${min} ${km ? 'នាទី' : 'min'}` : ''].filter(Boolean).join(' ')
})

// Course Filter
const coursesToDisplay = computed(() => {
  return props.dbCourses && props.dbCourses.length > 0 ? props.dbCourses : []
})

const totalCoursesCount = computed(() => coursesToDisplay.value.length)

// Courses for the progress card: in-progress first, then by progress.
const STATUS_RANK: Record<string, number> = { in_progress: 0, not_started: 1, completed: 2, no_content: 3 }
// Every course counts towards the average below the list, so none is left out of it. The card is
// hidden only when its single course is already shown under "Continue learning".
const courseProgressList = computed(() => {
  const list = coursesToDisplay.value
  if (list.length === 1 && list[0].id === continueCourseData.value?.id) return []
  return [...list]
    .sort((a, b) => (STATUS_RANK[a.status] ?? 4) - (STATUS_RANK[b.status] ?? 4) || (Number(b.progress) || 0) - (Number(a.progress) || 0))
    .slice(0, 5)
})
const avgCourseProgress = computed(() => {
  const list = coursesToDisplay.value
  if (!list.length) return 0
  return Math.round(list.reduce((sum, c) => sum + (Number(c.progress) || 0), 0) / list.length)
})

const allRecentActivities = computed(() => {
  if (!props.recentActivities || props.recentActivities.length === 0) {
    return []
  }
  return props.recentActivities.filter(a => a.href !== continueCourseData.value?.href).map((a) => {
    const rawTitle = (currentLang.value === 'km' && a.title_km) ? a.title_km : (a.title || '')
    const cleanTitle = rawTitle.replace(/\s*\((?:ពិន្ទុ\s*)?\d+(?:\.\d+)?%\)\s*$/, '').replace(/^(Watched:\s*|បានទស្សនា:\s*|Completed Quiz:\s*|បានបញ្ចប់ Quiz:\s*|Downloaded:\s*|បានទាញយក:\s*)/i, '').trim()
    const p = (a as any).progress ?? (a as any).percent ?? 0
    return {
      ...a,
      cleanTitle,
      progress: Math.min(100, Math.max(0, Math.round(p)))
    }
  })
})

// Upcoming quizzes, assignments and live classes
const upcomingEvents = computed(() => {
  if (props.upcomingEvents && props.upcomingEvents.length > 0) {
    return props.upcomingEvents
  }
  return []
})

const KM_MONTHS = ['មករា', 'កុម្ភៈ', 'មីនា', 'មេសា', 'ឧសភា', 'មិថុនា', 'កក្កដា', 'សីហា', 'កញ្ញា', 'តុលា', 'វិច្ឆិកា', 'ធ្នូ']
// "Dec 23, 2026" -> a calendar leaf. Quizzes without a deadline have no date and get an icon instead.
const eventDay = (date?: string) => {
  if (!date || !/\d{4}/.test(date)) return null
  const d = new Date(date)
  if (Number.isNaN(d.getTime())) return null
  return {
    day: d.getDate(),
    month: currentLang.value === 'km' ? KM_MONTHS[d.getMonth()] : d.toLocaleDateString('en', { month: 'short' }),
  }
}
// "02:30 PM" -> "14:30", the way Khmer schedules write it.
const to24h = (time: string) => {
  const m = time.match(/^(\d{1,2}):(\d{2})\s*([AP])M$/i)
  if (!m) return time
  return `${String((Number(m[1]) % 12) + (m[3].toUpperCase() === 'P' ? 12 : 0)).padStart(2, '0')}:${m[2]}`
}
const eventMeta = (item: any) => {
  const km = currentLang.value === 'km'
  const course = km ? item.course_km || item.course : item.course
  const when = eventDay(item.date)
    ? `${itemTypeLabel(item.type)}${item.time
      ? (km
        ? ` ${item.type === 'live' ? 'ចាប់ផ្តើម' : 'ផុតកំណត់'}ម៉ោង ${to24h(item.time)}`
        : ` ${item.type === 'live' ? 'starts' : 'due'} at ${item.time.replace(/^0/, '')}`)
      : ''}`
    : `${km ? 'ធ្វើបានឥឡូវនេះ' : 'Open now'}${item.time ? (km ? ` រយៈពេល ${item.time_km || item.time}` : `, ${item.time}`) : ''}`
  return { when, course }
}

type KpiCardData = {
  key: DashIconName
  label: string
  value: string | number
  caption: string
  href: string
  trend?: string | null
  alert?: string | null
}

// Reuse statsCards so the count-up animation still applies.
const kpiCards = computed<KpiCardData[]>(() => {
  const km = currentLang.value === 'km'
  const base: Record<string, any> = Object.fromEntries(statsCards.value.map(c => [c.type, c]))
  const daily = props.studyTimeBreakdown?.dailyAverage
  const dailyCaption = !daily || /^0\s*h/.test(daily)
    ? (km ? 'មិនទាន់មានម៉ោងសិក្សា' : 'No study time yet')
    : daily.startsWith('<')
      ? (km ? 'មធ្យមតិចជាង 1m / ថ្ងៃ' : 'Avg under 1m / day')
      : (km ? `មធ្យម ${daily.replace(/\/\s*day\b/, '/ ថ្ងៃ')}` : `Avg ${daily}`)
  const share = (pct: number) => (km ? `${pct}% នៃវគ្គដែលបានចុះឈ្មោះ` : `${pct}% of enrolled courses`)
  return [
    { key: 'enrolled', label: base.enrolled.title, value: base.enrolled.value,
      caption: km ? 'វគ្គដែលបានចុះឈ្មោះ' : 'All enrolled courses', href: base.enrolled.href },
    { key: 'in_progress', label: base.in_progress.title, value: base.in_progress.value,
      caption: share(statShare.value.in_progress), href: base.in_progress.href },
    { key: 'completed', label: base.completed.title, value: base.completed.value,
      caption: share(statShare.value.completed), href: base.completed.href },
    { key: 'study_time', label: base.study_time.title, value: base.study_time.value, trend: shortTrend(props.studyTimeBreakdown?.trend),
      caption: dailyCaption, href: base.study_time.href },
  ]
})
</script>

<template>
  <StudentLayout
    :title="currentLang === 'km' ? 'ផ្ទាំងគ្រប់គ្រង' : 'Dashboard'"
    :breadcrumbs="[
      { label: currentLang === 'km' ? 'ផ្ទាំងដើម' : 'Dashboard' },
      { label: currentLang === 'km' ? 'ផ្ទាំងគ្រប់គ្រងសិស្ស' : 'Student Dashboard' }
    ]"
  >
    <!-- Bottom room for the floating AI button comes from the layout's own padding (pb-24). -->
    <div class="student-dashboard w-full min-w-0 space-y-3 sm:space-y-4 pb-2 notranslate" translate="no">

      <!-- HEADER: student, term, notices, refresh -->
      <WelcomeBanner
        :student-name="currentLang === 'km' ? (props.studentProfile?.name_kh || user?.name_kh || props.studentProfile?.name || user?.name || '') : (props.studentProfile?.name || user?.name || '')"
        :avatar-url="props.studentProfile?.avatar || props.studentProfile?.avatar_url || user?.avatar_url || user?.avatar"
        :student-id="props.studentProfile?.student_id || user?.student_code || ('SPI-' + String(user?.id).padStart(5, '0'))"
        :major="props.studentProfile?.major || user?.major?.name_kh || user?.major?.name || ''"
        :major-en="props.studentProfile?.major_en || user?.major?.name || ''"
        :personalized-greeting="currentLang === 'km' ? props.studentProfile?.greeting_kh : props.studentProfile?.greeting_en"
        :academic-term="props.academicTerm?.en || ''"
        :academic-term-km="props.academicTerm?.km || ''"
        :unread-announcements-count="props.unreadAnnouncementsCount ?? 0"
        :current-lang="currentLang"
        :is-loading="loading && loadingStep === 'skeleton'"
        :has-studied-before="hasStudiedBefore"
        :goals-done="goalsProgress.done"
        :goals-total="goalsProgress.total"
      >
        <template #actions>
          <button
            @click="refreshDashboard"
            :disabled="isRefreshing"
            type="button"
            class="shrink-0 inline-flex items-center justify-center gap-2 h-10 w-10 sm:w-auto sm:px-3.5 rounded-full border text-[13px] font-semibold active:scale-[0.97] transition-colors cursor-pointer disabled:opacity-70 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#7045F5]"
            :class="justSynced
              ? 'bg-emerald-50 dark:bg-emerald-500/10 border-emerald-200 dark:border-emerald-500/30 text-emerald-700 dark:text-emerald-300'
              : 'bg-white dark:bg-student-panel border-slate-200 dark:border-white/10 hover:bg-slate-50 dark:hover:bg-student-raised text-slate-700 dark:text-slate-200 shadow-[0_1px_2px_rgba(15,23,42,0.05)] dark:shadow-none'"
            :title="currentLang === 'km' ? 'ផ្ទុកទិន្នន័យថ្មីពី Database' : 'Refresh live data'"
            :aria-label="currentLang === 'km' ? 'ផ្ទុកឡើងវិញ' : 'Refresh'"
          >
            <Check v-if="justSynced && !isRefreshing" class="w-4 h-4" />
            <RefreshCw v-else class="w-4 h-4" :class="{ 'animate-spin': isRefreshing }" />
            <span class="hidden sm:inline">{{
              isRefreshing
                ? (currentLang === 'km' ? 'កំពុងផ្ទុក...' : 'Syncing...')
                : justSynced
                  ? (currentLang === 'km' ? 'បានធ្វើបច្ចុប្បន្នភាព' : 'Synced')
                  : (currentLang === 'km' ? 'ផ្ទុកឡើងវិញ' : 'Refresh')
            }}</span>
          </button>
        </template>
      </WelcomeBanner>

      <p v-if="dashboardUnavailable" role="alert" class="rounded-2xl border border-amber-400/40 bg-amber-50 p-5 text-amber-900 dark:bg-amber-400/10 dark:text-amber-100">
        {{ currentLang === 'km' ? 'មិនអាចទាញទិន្នន័យសិក្សាបានទេ។ សូមចុច «ផ្ទុកឡើងវិញ»។' : 'Your learning data could not be loaded. Please select Refresh.' }}
      </p>
      <template v-else>
      <!-- ROW 1: continue learning + today's goals -->
      <div class="grid grid-cols-1 xl:grid-cols-3 gap-3 sm:gap-4">
        <!-- The one loud element of the page: the course photo runs to the card edge, on the menu's navy. -->
        <section
          v-if="continueCourseData"
          class="xl:col-span-2 min-w-0 flex flex-col sm:flex-row overflow-hidden rounded-3xl bg-[#132247] dark:bg-[#1b2f60] text-white"
          :aria-label="heroHeading"
        >
          <Link
            :href="continueCourseData.href"
            :aria-label="currentLang === 'km' ? (continueCourseData.title_kh || continueCourseData.title) : continueCourseData.title"
            prefetch cache-for="30s"
            class="group relative block shrink-0 w-full aspect-[16/9] sm:aspect-auto sm:w-[42%] sm:min-h-[20rem] overflow-hidden bg-[#22355f] focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-white"
          >
            <img
              :src="continueCourseData.thumbnail || DEFAULT_COURSE_THUMB"
              alt=""
              fetchpriority="high"
              decoding="async"
              @error="handleCourseImgError"
              class="nav-motion absolute inset-0 w-full h-full object-cover transition-transform duration-500 ease-out group-hover:scale-[1.03] motion-reduce:transform-none"
            />
            <span class="absolute left-4 bottom-4 sm:left-5 sm:bottom-5 w-12 h-12 rounded-full bg-white text-[#132247] flex items-center justify-center">
              <Play class="w-5 h-5 fill-current ml-0.5" aria-hidden="true" />
            </span>
          </Link>

          <div class="flex-1 min-w-0 flex flex-col p-5 sm:p-7">
            <div class="flex items-center justify-between gap-3">
              <h2 class="hero-heading text-sm font-medium leading-relaxed">{{ heroHeading }}</h2>
              <Link href="/student/my-courses/current" class="nav-motion shrink-0 text-[13px] font-medium text-[#c3d0ee] hover:text-white underline-offset-4 hover:underline transition-colors duration-200 rounded py-1.5 -my-1.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                {{ currentLang === 'km' ? 'មើលទាំងអស់' : 'View all' }}
              </Link>
            </div>

            <h3 class="mt-2 text-2xl sm:text-[28px] font-bold leading-[1.5] sm:leading-[1.45] line-clamp-3">
              {{ currentLang === 'km' ? (continueCourseData.title_kh || continueCourseData.title) : continueCourseData.title }}
            </h3>
            <p class="mt-1 text-sm leading-relaxed text-[#c3d0ee]">
              {{ currentLang === 'km' ? 'បង្រៀនដោយ ' : 'Taught by ' }}{{ currentLang === 'km' ? (continueCourseData.teacher_kh || continueCourseData.teacher) : continueCourseData.teacher }}
            </p>

            <div class="mt-auto pt-6">
              <!-- One segment per lesson, so the bar shows how many are left, not only a percentage. -->
              <div class="flex gap-1.5" aria-hidden="true">
                <template v-if="heroSegments.length">
                  <span v-for="(done, i) in heroSegments" :key="i" class="h-2 flex-1 rounded-full" :class="done ? 'bg-[#68dfc0]' : 'bg-white/20'"></span>
                </template>
                <span v-else class="h-2 flex-1 rounded-full bg-white/20 overflow-hidden">
                  <span class="block h-full rounded-full bg-[#68dfc0]" :style="{ width: continueCourseData.progress + '%' }"></span>
                </span>
              </div>
              <p class="mt-2.5 flex items-center justify-between gap-3 text-[13px] leading-relaxed text-[#c3d0ee]">
                <span>{{ currentLang === 'km'
                  ? `រៀនចប់ ${continueCourseData.lessons_done || 0} ក្នុង ${continueCourseData.lessons_total || 0} មេរៀន`
                  : `${continueCourseData.lessons_done || 0} of ${continueCourseData.lessons_total || 0} lessons done` }}</span>
                <span class="font-inter font-semibold tabular-nums text-white">{{ continueCourseData.progress }}%</span>
              </p>

              <div class="mt-5 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div class="min-w-0">
                  <p class="text-[13px] leading-relaxed text-[#c3d0ee]">
                    {{ continueCourseData.progress === 100 ? (currentLang === 'km' ? 'មេរៀនចុងក្រោយ' : 'Last lesson') : (currentLang === 'km' ? 'មេរៀនបន្ទាប់' : 'Up next') }}<template v-if="heroDuration">{{ currentLang === 'km' ? ` រយៈពេល ${heroDuration}` : `, ${heroDuration}` }}</template>
                  </p>
                  <p class="text-[15px] font-semibold leading-relaxed line-clamp-2">
                    {{ currentLang === 'km' ? (continueCourseData.lastLesson_kh || continueCourseData.lastLesson) : continueCourseData.lastLesson }}
                  </p>
                </div>
                <Link :href="continueCourseData.href" class="nav-motion shrink-0 inline-flex items-center justify-center h-12 px-7 w-full sm:w-auto rounded-full bg-white hover:bg-[#dfe7fb] active:bg-[#c9d6f7] text-[#132247] text-[15px] font-bold transition-colors duration-200 whitespace-nowrap focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                  {{ heroAction }}
                </Link>
              </div>
            </div>
          </div>
        </section>
        <DashCard
          v-else
          class="xl:col-span-2"
          dash-icon="in_progress"
          :title="currentLang === 'km' ? 'ចាប់ផ្ដើមរៀន' : 'Start learning'"
        >
          <div class="flex-1 flex flex-col items-center justify-center text-center py-8">
            <span class="w-12 h-12 rounded-xl bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300 flex items-center justify-center">
              <BookOpen class="w-5 h-5" />
            </span>
            <p class="mt-3 text-sm font-semibold text-slate-800 dark:text-slate-200">
              {{ currentLang === 'km' ? 'មិនទាន់មានវគ្គសិក្សាកំពុងរៀននៅឡើយទេ។' : 'No active courses in progress yet.' }}
            </p>
            <Link href="/student/browse" prefetch cache-for="30s" class="mt-3 inline-flex items-center gap-1.5 h-9 px-4 rounded-full bg-[#7045F5] hover:bg-[#5b32e6] text-white text-xs font-semibold transition-colors">
              {{ currentLang === 'km' ? 'ស្វែងរកវគ្គសិក្សា' : 'Browse courses' }}
              <ArrowRight class="w-3.5 h-3.5" />
            </Link>
          </div>
        </DashCard>

        <TodaysGoalWidget
          @progress="onGoalsProgress"
          :initial-goals="props.todayGoals"
          :user-id="user?.id"
          :current-lang="currentLang"
          :is-loading="loading && loadingStep === 'skeleton'"
        />
      </div>

      <!-- ROW 2: learning summary -->
      <section :aria-busy="loading" :aria-label="currentLang === 'km' ? 'ស្ថិតិសិក្សា' : 'Learning statistics'" class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
        <template v-if="loading && loadingStep === 'skeleton'">
          <div v-for="n in 4" :key="n" class="h-[116px] sm:h-[124px] rounded-2xl border border-slate-200/70 dark:border-white/[0.06] bg-slate-200/70 dark:bg-white/5 animate-pulse"></div>
        </template>
        <template v-else>
          <KpiCard
            v-for="card in kpiCards"
            :key="card.key"
            :name="card.key"
            :label="card.label"
            :value="card.value"
            :caption="card.caption"
            :href="card.href"
            :trend="card.trend"
            :alert="card.alert"
            :prefetch="canPrefetch(card.href)"
          />
        </template>
      </section>

      <Link
        v-if="props.skillPractice?.total"
        :href="props.skillPractice?.href || '/student/skill-practice'"
        class="group flex flex-col gap-4 rounded-2xl border border-[#e3e9f5] bg-white p-4 transition-colors hover:border-violet-400 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#7045F5] sm:flex-row sm:items-center sm:gap-6 sm:px-6 sm:py-5 dark:border-[#a3c1ff24] dark:bg-student-panel dark:hover:border-violet-400/60 dark:focus-visible:outline-violet-300"
      >
        <div class="flex min-w-0 flex-1 items-center gap-4">
          <span aria-hidden="true" class="grid size-12 shrink-0 place-items-center rounded-2xl bg-[#6a3df0] text-white">
            <NotebookPen class="size-6" :stroke-width="1.8" />
          </span>
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1">
              <h2 class="text-base font-bold leading-7 text-slate-900 sm:text-lg dark:text-white">{{ currentLang === 'km' ? 'អនុវត្តជំនាញ' : 'Skill practice' }}</h2>
              <span class="rounded-full bg-violet-100 px-2.5 py-1 text-xs font-semibold text-violet-800 dark:bg-violet-400/15 dark:text-violet-200">{{ props.skillPractice?.majorCode || 'IT' }}</span>
              <span v-if="props.skillPractice?.newCount" class="text-xs font-semibold text-teal-700 dark:text-teal-300">{{ currentLang === 'km' ? 'លំហាត់ថ្មី ' + props.skillPractice.newCount : props.skillPractice.newCount + ' new' }}</span>
              <span v-else-if="props.skillPractice?.streak" class="text-xs font-semibold text-amber-700 dark:text-amber-300">{{ currentLang === 'km' ? props.skillPractice.streak + ' ថ្ងៃជាប់គ្នា' : props.skillPractice.streak + '-day streak' }}</span>
            </div>
            <p class="mt-1 text-sm leading-6 text-slate-600 dark:text-slate-300">
              {{ currentLang === 'km' ? (props.skillPractice?.majorNameKh || props.skillPractice?.majorName || 'ព័ត៌មានវិទ្យា') : (props.skillPractice?.majorNameEn || 'Information Technology') }}
            </p>
          </div>
        </div>
        <div v-if="props.skillPractice?.total" class="sm:w-40 lg:w-52">
          <div class="mb-2 flex justify-between gap-2 text-xs font-semibold leading-5 text-slate-600 dark:text-slate-200">
            <span>{{ currentLang === 'km' ? 'បានបញ្ចប់' : 'Completed' }}</span>
            <span class="tabular-nums text-violet-700 dark:text-violet-300">{{ props.skillPractice.total - props.skillPractice.remaining }} / {{ props.skillPractice.total }}</span>
          </div>
          <div class="h-1.5 overflow-hidden rounded-full bg-violet-100 dark:bg-white/15">
            <div class="h-full rounded-full bg-violet-600 dark:bg-violet-400" :style="{ width: (1 - props.skillPractice.remaining / props.skillPractice.total) * 100 + '%' }"></div>
          </div>
        </div>
        <span class="inline-flex h-11 shrink-0 items-center justify-center gap-2 rounded-full bg-[#7045F5] px-5 text-sm font-semibold text-white transition-colors group-hover:bg-[#5b32e6]">
          {{ practiceAction }}
          <ArrowRight class="size-4 motion-safe:transition-transform motion-safe:group-hover:translate-x-1" />
        </span>
      </Link>

      <!-- ROW 3: course progress + study time -->
      <div class="grid grid-cols-1 xl:grid-cols-3 gap-3 sm:gap-4">
        <DashCard
          v-if="courseProgressList.length"
          dash-icon="enrolled"
          :title="currentLang === 'km' ? 'វឌ្ឍនភាពវគ្គសិក្សា' : 'Course progress'"
          href="/student/my-courses/enrolled"
          :href-label="currentLang === 'km' ? `ទាំង ${totalCoursesCount} វគ្គ` : `All ${totalCoursesCount}`"
        >
          <ul class="flex-1 flex flex-col justify-between gap-4">
            <li v-for="course in courseProgressList" :key="course.id">
              <Link :href="course.continue_url || course.href" class="group flex items-center gap-3.5 rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#7045F5]">
                <img :src="course.thumbnail || DEFAULT_COURSE_THUMB" alt="" loading="lazy" decoding="async" @error="handleCourseImgError" class="w-14 h-14 rounded-xl object-cover shrink-0 bg-slate-100 dark:bg-white/10" />
                <span class="flex-1 min-w-0 block">
                <span class="flex items-baseline justify-between gap-3">
                  <span class="nav-motion min-w-0 text-sm font-medium leading-relaxed text-slate-800 dark:text-slate-100 truncate group-hover:text-[#6a3df0] dark:group-hover:text-[#b9a5ff] transition-colors duration-200">
                    {{ currentLang === 'km' ? (course.title_kh || course.title) : course.title }}
                  </span>
                  <span class="text-sm font-semibold font-inter tabular-nums shrink-0 text-slate-900 dark:text-white">{{ course.progress }}%</span>
                </span>
                <span class="mt-1.5 block h-1.5 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden" aria-hidden="true">
                  <span class="nav-motion block h-full rounded-full transition-[width] duration-500" :class="course.progress === 100 ? 'bg-emerald-600 dark:bg-[#61bd97]' : 'bg-[#6a3df0] dark:bg-[#a196f1]'" :style="{ width: course.progress + '%' }"></span>
                </span>
                <span class="mt-1 block text-[12.5px] leading-relaxed text-slate-500 dark:text-slate-400">
                  {{ course.status === 'not_started'
                    ? (currentLang === 'km' ? `មិនទាន់ចាប់ផ្ដើម មាន ${course.lessons_total ?? 0} មេរៀន` : `Not started, ${course.lessons_total ?? 0} lessons`)
                    : course.progress === 100
                    ? (currentLang === 'km' ? `រៀនចប់ទាំង ${course.lessons_total ?? 0} មេរៀន` : `All ${course.lessons_total ?? 0} lessons done`)
                    : (currentLang === 'km' ? `រៀនចប់ ${course.lessons_done ?? 0} ក្នុង ${course.lessons_total ?? 0} មេរៀន` : `${course.lessons_done ?? 0} of ${course.lessons_total ?? 0} lessons done`) }}
                </span>
                </span>
              </Link>
            </li>
          </ul>
          <p class="mt-5 pt-4 flex items-baseline justify-between border-t border-slate-200 dark:border-white/10 text-sm text-slate-600 dark:text-slate-300">
            {{ currentLang === 'km' ? 'មធ្យមគ្រប់វគ្គ' : 'Average of all courses' }}
            <span class="font-semibold font-inter tabular-nums text-slate-900 dark:text-white">{{ avgCourseProgress }}%</span>
          </p>
        </DashCard>

        <StudyTimePanel :class="courseProgressList.length ? 'xl:col-span-2' : 'xl:col-span-3'" :breakdown="props.studyTimeBreakdown" :lang="currentLang" />
      </div>

      <!-- ROW 4: recent activity and upcoming events -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">
        <DashCard
          dash-icon="recent"
          :title="currentLang === 'km' ? 'សកម្មភាពថ្មីៗ' : 'Recent activity'"
          href="/student/progress/learning-time"
          :href-label="currentLang === 'km' ? 'មើលទាំងអស់' : 'View all'"
          body-class="pt-2"
        >
          <ul v-if="allRecentActivities.length" class="divide-y divide-slate-100 dark:divide-white/[0.07]">
            <li v-for="act in allRecentActivities.slice(0, 5)" :key="act.id">
              <Link :href="act.href" class="group flex items-start gap-3 py-3 rounded-md focus-visible:outline-2 focus-visible:outline-[#7045F5]">
                <DashIcon :name="activityIcon(act.type)" class="w-5 h-5 mt-0.5 shrink-0" />
                <span class="flex-1 min-w-0">
                  <span class="nav-motion block text-sm font-medium leading-relaxed text-slate-800 dark:text-slate-100 truncate group-hover:text-[#6a3df0] dark:group-hover:text-[#b9a5ff] transition-colors duration-200">{{ act.cleanTitle }}</span>
                  <span class="block text-[12.5px] leading-relaxed text-slate-500 dark:text-slate-400 truncate">{{ currentLang === 'km' ? (act.course_km || act.course) : act.course }}</span>
                </span>
                <span class="shrink-0 text-right">
                  <span
                    class="block text-sm font-semibold leading-relaxed"
                    :class="act.type === 'lesson' && act.progress >= 100 ? 'text-emerald-700 dark:text-[#82d9b4]' : 'text-slate-900 dark:text-white'"
                  >
                    <template v-if="act.type === 'quiz'">{{ act.score || (act.progress + '%') }}</template>
                    <template v-else-if="act.type === 'assignment'">{{ currentLang === 'km' ? (act.status_km || 'បានប្រគល់') : (act.status || 'Submitted') }}</template>
                    <template v-else-if="act.progress >= 100">{{ currentLang === 'km' ? 'រៀនចប់' : 'Done' }}</template>
                    <template v-else>{{ act.progress }}%</template>
                  </span>
                  <span class="block text-[12.5px] leading-relaxed text-slate-500 dark:text-slate-400">{{ currentLang === 'km' ? (act.time_km || act.time) : act.time }}</span>
                </span>
              </Link>
            </li>
          </ul>
          <p v-else class="flex-1 flex items-center justify-center text-center text-sm text-slate-500 dark:text-slate-400 py-12">
            {{ currentLang === 'km' ? 'មិនទាន់មានសកម្មភាពថ្មីៗនៅឡើយទេ។' : 'No recent learning activity yet.' }}
          </p>
        </DashCard>

        <DashCard
          dash-icon="upcoming"
          :title="currentLang === 'km' ? 'កាលកំណត់ និងថ្នាក់រៀនខាងមុខ' : 'Upcoming deadlines and classes'"
          href="/student/calendar"
          :href-label="currentLang === 'km' ? 'បើកប្រតិទិន' : 'Open calendar'"
          body-class="pt-2"
        >
          <ul v-if="upcomingEvents.length" class="divide-y divide-slate-100 dark:divide-white/[0.07]">
            <li v-for="item in upcomingEvents.slice(0, 5)" :key="item.id">
              <Link :href="item.href" class="group flex items-start gap-3.5 py-3 rounded-md focus-visible:outline-2 focus-visible:outline-[#7045F5]">
                <span
                  class="w-12 h-12 rounded-[10px] shrink-0 flex flex-col items-center justify-center bg-slate-100 dark:bg-white/[0.07]"
                  :class="item.status === 'urgent' ? 'text-rose-700 dark:text-rose-300' : item.status === 'due_soon' ? 'text-amber-700 dark:text-amber-300' : 'text-slate-800 dark:text-slate-100'"
                >
                  <template v-if="eventDay(item.date)">
                    <span class="text-lg font-semibold font-inter leading-none tabular-nums">{{ eventDay(item.date)?.day }}</span>
                    <span class="mt-1 text-[11.5px] leading-none">{{ eventDay(item.date)?.month }}</span>
                  </template>
                  <DashIcon v-else name="quiz" class="w-6 h-6" />
                </span>
                <span class="flex-1 min-w-0">
                  <span class="nav-motion block text-sm font-medium leading-normal text-slate-800 dark:text-slate-100 line-clamp-2 group-hover:text-[#6a3df0] dark:group-hover:text-[#b9a5ff] transition-colors duration-200">
                    {{ currentLang === 'km' ? (item.title_km || item.title) : item.title }}
                  </span>
                  <span class="mt-0.5 block text-[12.5px] leading-relaxed text-slate-600 dark:text-slate-300">{{ eventMeta(item).when }}</span>
                  <span class="block text-[12.5px] leading-relaxed text-slate-500 dark:text-slate-400 truncate">{{ eventMeta(item).course }}</span>
                </span>
              </Link>
            </li>
          </ul>
          <p v-else class="flex-1 flex items-center justify-center text-center text-sm text-slate-500 dark:text-slate-400 py-12">
            {{ currentLang === 'km' ? 'មិនទាន់មានកាលកំណត់ ឬថ្នាក់រៀនខាងមុខទេ។' : 'No upcoming deadlines or classes.' }}
          </p>
        </DashCard>

      </div>
      </template>
    </div>
  </StudentLayout>
</template>

<style scoped>
/* !important: the light palette in app.css paints every dashboard h2 dark. */
.hero-heading { color: #c3d0ee !important; }
@media (prefers-reduced-motion: reduce) {
  .student-dashboard :deep(*:not(.nav-motion)) {
    transition-duration: 0.01ms !important;
    animation-duration: 0.01ms !important;
    animation-iteration-count: 1 !important;
  }
}
</style>
