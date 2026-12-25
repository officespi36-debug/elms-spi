<script setup lang="ts">
import { ref, computed, onMounted, onBeforeUnmount, watch } from 'vue'
import { Link, usePage, router } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import TodaysGoalWidget from '@/Components/Student/TodaysGoalWidget.vue'
import DashSection from '@/Components/Student/DashSection.vue'
import DashIcon from '@/Components/Student/DashIcon.vue'
import StudyTimePanel from '@/Components/Student/StudyTimePanel.vue'
import type { DashIconName } from '@/Components/Student/dashIcons'
import { i18n } from '@/Services/i18n'
import {
  Play,
  BookOpen,
  CodeXml,
  Languages,
  Palmtree,
  Sprout,
  HeartHandshake,
  Database,
  Palette,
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

// Course Filter
const coursesToDisplay = computed(() => {
  return props.dbCourses && props.dbCourses.length > 0 ? props.dbCourses : []
})

const totalCoursesCount = computed(() => coursesToDisplay.value.length)

// Courses for the progress card: in-progress first, then by progress.
const STATUS_RANK: Record<string, number> = { in_progress: 0, not_started: 1, completed: 2, no_content: 3 }
// The course under "Continue learning" is already on screen, so the row shows the others.
const courseProgressList = computed(() =>
  coursesToDisplay.value
    .filter((c) => c.id !== continueCourseData.value?.id)
    .sort((a, b) => (STATUS_RANK[a.status] ?? 4) - (STATUS_RANK[b.status] ?? 4) || (Number(b.progress) || 0) - (Number(a.progress) || 0))
    .slice(0, 4)
)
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
  const dailyCaption = !daily
    ? (km ? 'ម៉ោងបានកត់ត្រា' : 'Time recorded')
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

const km = computed(() => currentLang.value === 'km')
const studentName = computed(() => {
  const p = props.studentProfile
  const u: any = user.value
  return (km.value ? p?.name_kh || u?.name_kh || p?.name || u?.name : p?.name || u?.name) || (km.value ? 'និស្សិត' : 'Student')
})
const studentCode = computed(() => {
  const u: any = user.value
  return props.studentProfile?.student_id || u?.student_code || 'SPI-' + String(u?.id).padStart(5, '0')
})
const majorName = computed(() => {
  const p = props.studentProfile
  const m: any = (user.value as any)?.major
  return km.value ? p?.major || m?.name_kh || m?.name || '' : p?.major_en || m?.name || p?.major || ''
})
// The server sends "Good evening • Welcome to ..."; the heading needs only the first part.
const greeting = computed(() => {
  const text = km.value ? props.studentProfile?.greeting_kh : props.studentProfile?.greeting_en
  return text?.split('•')[0].trim().replace('Good night', 'Good evening').replace(/[,!]+$/, '') || (km.value ? 'សួស្តី' : 'Hello')
})
const COURSE_ICONS: Record<string, any> = {
  code: CodeXml,
  english: Languages,
  tourism: Palmtree,
  agriculture: Sprout,
  social_work: HeartHandshake,
  db: Database,
  design: Palette,
}
const latinDigits = (text: string) => text.replace(/[\u17E0-\u17E9]/g, (d) => String(d.charCodeAt(0) - 0x17e0))

const nextDeadline = computed(() => {
  for (const item of upcomingEvents.value) {
    const day = eventDay(item.date)
    if (day) return { item, day }
  }
  return null
})

const continueTitle = computed(() => {
  const c = continueCourseData.value
  return (km.value ? c?.title_kh || c?.title : c?.title) || ''
})
// Up to ten lessons get a step each; longer courses fall back to a plain bar.
const lessonSteps = computed(() => {
  const total = Number(continueCourseData.value?.lessons_total) || 0
  const done = Number(continueCourseData.value?.lessons_done) || 0
  if (total < 2 || total > 10) return []
  return Array.from({ length: total }, (_, i) => ({
    n: i + 1,
    height: Math.round(38 + (62 * i) / (total - 1)),
    state: i < done ? 'done' : i === done ? 'next' : 'todo',
  }))
})

// "47h 37m" -> numbers and units, so the units can be drawn smaller.
const valueParts = (value: string | number) => {
  const found = [...String(value).matchAll(/(\d+(?:[.,]\d+)?)\s*([^\d\s]*)/g)]
  return found.length ? found.map((m) => ({ n: m[1], u: m[2] })) : [{ n: String(value), u: '' }]
}
</script>

<template>
  <StudentLayout
    :title="km ? 'ផ្ទាំងគ្រប់គ្រង' : 'Dashboard'"
    :breadcrumbs="[
      { label: km ? 'ផ្ទាំងដើម' : 'Dashboard' },
      { label: km ? 'ផ្ទាំងគ្រប់គ្រងសិស្ស' : 'Student Dashboard' }
    ]"
  >
    <!-- Bottom room for the floating AI button comes from the layout's own padding (pb-24). -->
    <div class="student-dashboard mx-auto w-full min-w-0 max-w-[1440px] pb-2 notranslate" translate="no">

      <!-- GREETING -->
      <header class="flex flex-col items-center gap-7 pb-10 pt-6 text-center sm:pb-14 sm:pt-12">
        <div class="flex min-w-0 flex-col items-center">
          <p class="flex flex-wrap items-center justify-center gap-x-3 text-sm leading-relaxed text-(color:--d-muted)">
            <span class="tabular-nums">{{ studentCode }}</span>
            <span v-if="majorName" class="border-l border-(color:--d-line-strong) pl-3">{{ majorName }}</span>
          </p>
          <h1 class="mt-3 text-[34px] font-light leading-[1.4] text-(color:--d-ink) sm:text-5xl sm:leading-[1.35] xl:text-[60px]">
            {{ greeting }} <span class="text-(color:--d-accent)">{{ studentName }}</span>
          </h1>
          <p v-if="nextDeadline" class="mt-3 max-w-2xl text-[15px] leading-relaxed text-(color:--d-muted)">
            {{ km ? 'កាលកំណត់ជិតបំផុត ថ្ងៃទី' : 'Next up on' }}
            {{ km ? `${nextDeadline.day.day} ${nextDeadline.day.month}` : `${nextDeadline.day.month} ${nextDeadline.day.day}` }}<Link :href="nextDeadline.item.href" class="nav-motion ml-3 border-b border-(color:--d-line-strong) pb-0.5 text-(color:--d-ink) transition-colors hover:border-(color:--d-accent)">{{ km ? (nextDeadline.item.title_km || nextDeadline.item.title) : nextDeadline.item.title }}</Link>
          </p>
        </div>
        <div class="flex min-w-0 flex-wrap items-center justify-center gap-2.5">
          <Link
            v-if="props.academicTerm?.en || props.academicTerm?.km"
            href="/student/calendar/academic-events"
            prefetch="hover"
            cache-for="3m"
            class="dash-outline h-11 min-w-0 px-5 text-[13px]"
            :title="km ? 'មើលប្រតិទិនឆ្នាំសិក្សា និងឆមាស' : 'View academic calendar'"
          ><span class="truncate">{{ km ? latinDigits(props.academicTerm.km || props.academicTerm.en) : (props.academicTerm.en || props.academicTerm.km) }}</span></Link>
          <Link
            v-if="(props.unreadAnnouncementsCount ?? 0) > 0"
            href="/student/notifications/announcements"
            class="dash-outline h-11 px-5 text-[13px]"
          >{{ km ? `សេចក្តីប្រកាសថ្មី ${props.unreadAnnouncementsCount}` : `${props.unreadAnnouncementsCount} new notices` }}</Link>
          <button type="button" :disabled="isRefreshing" class="dash-outline h-11 px-5 text-[13px]" @click="refreshDashboard">
            <Check v-if="justSynced && !isRefreshing" class="size-4" aria-hidden="true" />
            <RefreshCw v-else class="size-4" :class="{ 'animate-spin': isRefreshing }" aria-hidden="true" />
            <span aria-live="polite">{{
              isRefreshing
                ? (km ? 'កំពុងផ្ទុក...' : 'Syncing...')
                : justSynced
                  ? (km ? 'បានធ្វើបច្ចុប្បន្នភាព' : 'Synced')
                  : (km ? 'ផ្ទុកឡើងវិញ' : 'Refresh')
            }}</span>
          </button>
        </div>
      </header>

      <p v-if="dashboardUnavailable" role="alert" class="rounded-[14px] border border-amber-400/40 bg-amber-50 p-5 text-amber-900 dark:bg-amber-400/10 dark:text-amber-100">
        {{ km ? 'មិនអាចទាញទិន្នន័យសិក្សាបានទេ។ សូមចុច «ផ្ទុកឡើងវិញ»។' : 'Your learning data could not be loaded. Please select Refresh.' }}
      </p>
      <div v-else class="space-y-5 sm:space-y-6">

        <!-- CONTINUE LEARNING + TODAY'S GOALS -->
        <div class="grid grid-cols-1 gap-5 sm:gap-6 xl:grid-cols-3">
          <section class="flex min-w-0 flex-col overflow-hidden rounded-[14px] border border-(color:--d-line) bg-(--d-panel) md:flex-row xl:col-span-2" :aria-label="km ? 'បន្តការសិក្សា' : 'Continue learning'">
            <template v-if="continueCourseData">
              <Link
                :href="continueCourseData.href"
                :aria-label="continueTitle"
                prefetch cache-for="30s"
                class="shot shot-side group relative block aspect-video shrink-0 overflow-hidden bg-(--d-raised) md:aspect-auto md:min-h-[25rem] md:w-[46%]"
              >
                <img
                  :src="continueCourseData.thumbnail || DEFAULT_COURSE_THUMB"
                  alt=""
                  fetchpriority="high"
                  decoding="async"
                  class="nav-motion absolute inset-0 size-full object-cover transition-[filter] duration-300 ease-out"
                  @error="handleCourseImgError"
                />
                <span class="absolute bottom-5 left-5 z-[2] grid size-14 place-items-center rounded-full bg-(--d-accent-fill) text-(color:--d-on-accent)">
                  <Play class="ml-0.5 size-5 fill-current" aria-hidden="true" />
                </span>
              </Link>

              <div class="flex min-w-0 flex-1 flex-col p-5 sm:p-7">
                <p class="flex items-center justify-between gap-3 text-[13px] leading-relaxed text-(color:--d-muted)">
                  <span>{{ km ? 'បន្តការសិក្សា' : 'Continue learning' }}</span>
                  <span>{{ km ? (continueCourseData.last_accessed_km || continueCourseData.last_accessed) : continueCourseData.last_accessed }}</span>
                </p>
                <h2 class="mt-3 text-2xl font-normal leading-[1.5] text-(color:--d-ink) sm:text-[28px] line-clamp-3">{{ continueTitle }}</h2>
                <p class="mt-1 text-sm leading-relaxed text-(color:--d-muted)">{{ km ? (continueCourseData.teacher_kh || continueCourseData.teacher) : continueCourseData.teacher }}</p>

                <!-- One rising step per lesson, filled as lessons are finished. -->
                <div class="mt-auto pt-7">
                  <div v-if="lessonSteps.length" class="flex h-24 items-end gap-1.5" aria-hidden="true">
                    <span
                      v-for="step in lessonSteps"
                      :key="step.n"
                      class="flex min-w-0 flex-1 items-start justify-center rounded-md border pt-1.5 text-[13px] tabular-nums"
                      :class="step.state === 'done'
                        ? 'border-transparent bg-(--d-accent-fill) font-medium text-(color:--d-on-accent)'
                        : step.state === 'next'
                          ? 'border-(color:--d-accent) text-(color:--d-accent)'
                          : 'border-transparent bg-(--d-raised) text-(color:--d-muted)'"
                      :style="{ height: step.height + '%' }"
                    >{{ step.n }}</span>
                  </div>
                  <div v-else class="h-1.5 overflow-hidden rounded-full bg-(--d-raised)" aria-hidden="true">
                    <div class="h-full bg-(--d-accent-fill)" :style="{ width: continueCourseData.progress + '%' }"></div>
                  </div>
                  <p class="mt-3 flex items-baseline justify-between gap-3 text-[13px] leading-relaxed text-(color:--d-muted)">
                    <span>{{ km
                      ? `រៀនចប់ ${continueCourseData.lessons_done || 0} ក្នុង ${continueCourseData.lessons_total || 0} មេរៀន`
                      : `${continueCourseData.lessons_done || 0} of ${continueCourseData.lessons_total || 0} lessons done` }}</span>
                    <span class="text-base tabular-nums text-(color:--d-ink)">{{ continueCourseData.progress }}%</span>
                  </p>
                </div>

                <div class="mt-5 flex flex-wrap items-center justify-between gap-4 border-t border-(color:--d-line) pt-5">
                  <div class="min-w-0 flex-1 basis-44">
                    <p class="text-[13px] leading-relaxed text-(color:--d-muted)">
                      {{ continueCourseData.progress === 100 ? (km ? 'មេរៀនចុងក្រោយ' : 'Last lesson') : (km ? 'មេរៀនបន្ទាប់' : 'Up next') }}<template v-if="continueCourseData.timeLeft && continueCourseData.timeLeft !== 'Completed'"> ({{ continueCourseData.timeLeft }})</template>
                    </p>
                    <p class="text-[15px] leading-relaxed text-(color:--d-ink) line-clamp-2">{{ km ? (continueCourseData.lastLesson_kh || continueCourseData.lastLesson) : continueCourseData.lastLesson }}</p>
                  </div>
                  <Link :href="continueCourseData.href" class="dash-solid h-12 w-full px-7 text-[15px] sm:w-auto">
                    {{ continueCourseData.progress === 100 ? (km ? 'ពិនិត្យវគ្គឡើងវិញ' : 'Review course') : (km ? 'រៀនបន្ត' : 'Continue') }}
                  </Link>
                </div>
              </div>
            </template>
            <div v-else class="flex flex-1 flex-col items-start justify-center gap-6 p-7 sm:p-10">
              <h2 class="max-w-md text-2xl font-light leading-[1.5] text-(color:--d-ink) sm:text-[28px]">{{ km ? 'មិនទាន់មានវគ្គសិក្សាកំពុងរៀននៅឡើយទេ។' : 'No active courses in progress yet.' }}</h2>
              <Link href="/student/browse" prefetch cache-for="30s" class="dash-solid h-12 px-7 text-[15px]">{{ km ? 'ស្វែងរកវគ្គសិក្សា' : 'Browse courses' }}</Link>
            </div>
          </section>

          <TodaysGoalWidget
            :initial-goals="props.todayGoals"
            :user-id="user?.id"
            :current-lang="currentLang"
            :is-loading="loading && loadingStep === 'skeleton'"
          />
        </div>

        <!-- NUMBERS: one ruled strip -->
        <section
          :aria-busy="loading"
          :aria-label="km ? 'ស្ថិតិសិក្សា' : 'Learning statistics'"
          class="grid grid-cols-2 gap-px overflow-hidden rounded-[14px] border border-(color:--d-line) bg-(--d-line-solid) lg:grid-cols-4"
        >
          <Link
            v-for="card in kpiCards"
            :key="card.key"
            :href="card.href"
            :prefetch="canPrefetch(card.href)"
            cache-for="3m"
            class="nav-motion group min-w-0 bg-(--d-panel) p-5 transition-colors hover:bg-(--d-raised) focus-visible:-outline-offset-2 sm:p-7"
          >
            <p class="text-[13px] leading-relaxed text-(color:--d-muted)">{{ card.label }}</p>
            <p class="mt-2 flex items-baseline gap-2 whitespace-nowrap text-4xl font-light leading-tight tabular-nums text-(color:--d-ink) sm:text-5xl">
              <span v-if="loading && loadingStep === 'skeleton'" class="text-(color:--d-muted)">–</span>
              <template v-else>
                <span v-for="(part, i) in valueParts(card.value)" :key="i">{{ part.n }}<span v-if="part.u" class="ml-0.5 text-lg text-(color:--d-muted) sm:text-xl">{{ part.u }}</span></span>
              </template>
            </p>
            <p class="mt-2 text-[13px] leading-relaxed text-(color:--d-muted)">{{ card.caption }}</p>
          </Link>
        </section>

        <!-- OTHER COURSES -->
        <section v-if="courseProgressList.length" class="py-14 sm:py-20">
          <header class="text-center">
            <p class="text-sm leading-relaxed text-(color:--d-muted)">{{ km ? `វគ្គសិក្សារបស់អ្នក រៀនបានមធ្យម ${avgCourseProgress}%` : `Your courses, ${avgCourseProgress}% done on average` }}</p>
            <h2 class="mt-3 text-[30px] font-light leading-[1.45] text-(color:--d-ink) sm:text-5xl sm:leading-[1.35]">
              <template v-if="km">រៀនបន្តឲ្យដល់ <span class="text-(color:--d-accent)">គោលដៅ</span></template>
              <template v-else>Keep going to <span class="text-(color:--d-accent)">the finish</span></template>
            </h2>
          </header>

          <ul class="course-row relative mt-9 sm:mt-12 flex snap-x gap-4 overflow-x-auto pb-2 sm:grid sm:grid-cols-2 sm:gap-5 sm:overflow-visible sm:pb-0 xl:grid-cols-4">
            <li v-for="course in courseProgressList" :key="course.id" class="nav-motion w-[78%] shrink-0 snap-start transition-opacity duration-200 sm:w-auto">
              <Link :href="course.continue_url || course.href" class="nav-motion flex h-full flex-col overflow-hidden rounded-[14px] border border-(color:--d-line) bg-(--d-panel) transition-colors duration-200 hover:border-(color:--d-accent)">
                <span class="shot relative block aspect-video overflow-hidden bg-(--d-raised)">
                  <img :src="course.thumbnail || DEFAULT_COURSE_THUMB" alt="" loading="lazy" decoding="async" class="nav-motion size-full object-cover transition-[filter] duration-300" @error="handleCourseImgError" />
                </span>
                <span class="relative z-[2] flex flex-1 flex-col px-5 pb-5 sm:px-6">
                  <span class="course-mark nav-motion -mt-8 grid size-14 place-items-center rounded-[14px] border border-(color:--d-line-strong) bg-(--d-canvas) text-(color:--d-ink) transition-colors duration-200">
                    <component :is="COURSE_ICONS[course.iconType || ''] || BookOpen" class="size-6" :stroke-width="1.6" aria-hidden="true" />
                  </span>
                  <span class="mt-5 text-lg font-medium leading-[1.65] text-(color:--d-ink) line-clamp-2">{{ km ? (course.title_kh || course.title) : course.title }}</span>
                  <span class="mb-6 mt-1 text-sm leading-relaxed text-(color:--d-muted) line-clamp-1">{{ km ? (course.major_kh || course.major_name) : course.major_name }}</span>
                  <span class="mt-auto flex items-baseline justify-between gap-3 border-t border-(color:--d-line) pt-4 text-[13px] leading-relaxed text-(color:--d-muted)">
                    <span class="min-w-0 truncate">{{ km ? `${course.lessons_done ?? 0}/${course.lessons_total ?? 0} មេរៀន` : `${course.lessons_done ?? 0}/${course.lessons_total ?? 0} lessons` }} · {{ km ? (course.teacher_kh || course.teacher) : course.teacher }}</span>
                    <span class="shrink-0 font-semibold" :class="course.progress === 100 ? 'text-(color:--d-done)' : 'text-(color:--d-ink)'">{{ course.progress === 100 ? (km ? 'រៀនចប់' : 'Completed') : `${course.progress}%` }}</span>
                  </span>
                </span>
              </Link>
            </li>
          </ul>
          <div class="mt-9 text-center">
            <Link href="/student/my-courses/enrolled" prefetch cache-for="30s" class="dash-outline h-12 px-7 text-[15px]">{{ km ? `មើលទាំង ${totalCoursesCount} វគ្គ` : `View all ${totalCoursesCount}` }}</Link>
          </div>
        </section>

        <!-- SKILL PRACTICE -->
        <section v-if="props.skillPractice?.total" class="flex flex-col gap-6 rounded-[14px] border border-(color:--d-line) bg-(--d-panel) p-5 sm:p-7 lg:flex-row lg:items-center lg:gap-10">
          <div class="min-w-0 flex-1">
            <h2 class="text-xl font-normal leading-normal text-(color:--d-ink) sm:text-2xl">{{ km ? 'អនុវត្តជំនាញ' : 'Skill practice' }}</h2>
            <p class="mt-1 text-sm leading-relaxed text-(color:--d-muted)">
              {{ km ? (props.skillPractice?.majorNameKh || props.skillPractice?.majorName || 'ព័ត៌មានវិទ្យា') : (props.skillPractice?.majorNameEn || 'Information Technology') }}<template v-if="props.skillPractice?.newCount">{{ km ? ` មានលំហាត់ថ្មី ${props.skillPractice.newCount}` : `, ${props.skillPractice.newCount} new` }}</template><template v-else-if="props.skillPractice?.streak">{{ km ? ` ${props.skillPractice.streak} ថ្ងៃជាប់គ្នា` : `, ${props.skillPractice.streak}-day streak` }}</template>
            </p>
          </div>
          <div class="lg:w-64">
            <p class="mb-2 flex justify-between gap-2 text-[13px] text-(color:--d-muted)">
              <span>{{ km ? 'បានបញ្ចប់' : 'Completed' }}</span>
              <span class="tabular-nums text-(color:--d-ink)">{{ props.skillPractice.total - props.skillPractice.remaining }} / {{ props.skillPractice.total }}</span>
            </p>
            <div class="h-1.5 overflow-hidden rounded-full bg-(--d-raised)" aria-hidden="true">
              <div class="h-full bg-(--d-accent-fill)" :style="{ width: (1 - props.skillPractice.remaining / props.skillPractice.total) * 100 + '%' }"></div>
            </div>
          </div>
          <Link :href="props.skillPractice?.href || '/student/skill-practice'" class="dash-outline h-11 px-6 text-sm">{{ practiceAction }}</Link>
        </section>

        <!-- RECENT ACTIVITY + DEADLINES -->
        <div class="grid grid-cols-1 gap-5 sm:gap-6 xl:grid-cols-3">
          <DashSection class="xl:col-span-2" :title="km ? 'សកម្មភាពថ្មីៗ' : 'Recent activity'" href="/student/progress/learning-time" :href-label="km ? 'មើលទាំងអស់' : 'View all'">
            <ul v-if="allRecentActivities.length" class="divide-y divide-(--d-line)">
              <li v-for="act in allRecentActivities.slice(0, 5)" :key="act.id">
                <Link :href="act.href" class="group grid grid-cols-[minmax(0,1fr)_auto] items-baseline gap-x-5 rounded-md py-4 md:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)_6rem_6.5rem]">
                  <span class="nav-motion truncate text-[15px] leading-relaxed text-(color:--d-ink) transition-colors group-hover:text-(color:--d-accent)">{{ act.cleanTitle }}</span>
                  <span class="order-3 truncate text-[13px] leading-relaxed text-(color:--d-muted) md:order-none">{{ km ? (act.course_km || act.course) : act.course }}</span>
                  <span class="text-right text-sm leading-relaxed" :class="act.type === 'lesson' && act.progress >= 100 ? 'text-(color:--d-done)' : 'text-(color:--d-ink)'">
                    <template v-if="act.type === 'quiz'">{{ act.score || (act.progress + '%') }}</template>
                    <template v-else-if="act.type === 'assignment'">{{ km ? (act.status_km || 'បានប្រគល់') : (act.status || 'Submitted') }}</template>
                    <template v-else-if="act.progress >= 100">{{ km ? 'រៀនចប់' : 'Done' }}</template>
                    <template v-else>{{ act.progress }}%</template>
                  </span>
                  <span class="order-4 text-right text-[13px] leading-relaxed text-(color:--d-muted) md:order-none">{{ km ? (act.time_km || act.time) : act.time }}</span>
                </Link>
              </li>
            </ul>
            <p v-else class="py-8 text-[15px] leading-relaxed text-(color:--d-muted)">{{ km ? 'មិនទាន់មានសកម្មភាពថ្មីៗនៅឡើយទេ។' : 'No recent learning activity yet.' }}</p>
          </DashSection>

          <DashSection :title="km ? 'កាលកំណត់ខាងមុខ' : 'Coming up'" href="/student/calendar" :href-label="km ? 'ប្រតិទិន' : 'Calendar'">
            <ul v-if="upcomingEvents.length" class="divide-y divide-(--d-line)">
              <li v-for="item in upcomingEvents.slice(0, 4)" :key="item.id">
                <Link :href="item.href" class="group flex items-start gap-5 rounded-md py-4">
                  <span class="w-11 shrink-0 text-center" :class="item.status === 'urgent' || item.status === 'due_soon' ? 'text-(color:--d-accent)' : 'text-(color:--d-ink)'">
                    <template v-if="eventDay(item.date)">
                      <span class="block text-3xl font-light leading-none tabular-nums">{{ eventDay(item.date)?.day }}</span>
                      <span class="mt-2 block text-sm leading-normal">{{ eventDay(item.date)?.month }}</span>
                    </template>
                    <DashIcon v-else name="quiz" surface="nav" class="mx-auto size-6" />
                  </span>
                  <span class="min-w-0 flex-1">
                    <span class="nav-motion block text-[15px] leading-relaxed text-(color:--d-ink) line-clamp-2 transition-colors group-hover:text-(color:--d-accent)">{{ km ? (item.title_km || item.title) : item.title }}</span>
                    <span class="mt-0.5 block text-[13px] leading-relaxed text-(color:--d-muted)">{{ eventMeta(item).when }}</span>
                    <span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ eventMeta(item).course }}</span>
                  </span>
                </Link>
              </li>
            </ul>
            <p v-else class="flex flex-1 items-center py-10 text-[15px] leading-relaxed text-(color:--d-muted)">{{ km ? 'មិនទាន់មានកាលកំណត់ ឬថ្នាក់រៀនខាងមុខទេ។' : 'No upcoming deadlines or classes.' }}</p>
          </DashSection>
        </div>

        <StudyTimePanel :breakdown="props.studyTimeBreakdown" :lang="currentLang" />
      </div>
    </div>
  </StudentLayout>
</template>

<style scoped>
/* The course under the pointer (or keyboard focus) stays bright, its neighbours step back. */
@media (hover: hover) {
  .course-row:has(a:is(:hover, :focus-visible)) li:not(:has(a:is(:hover, :focus-visible))) { opacity: .5; }
}
@media (prefers-reduced-motion: reduce) {
  .student-dashboard :deep(*:not(.nav-motion)) {
    transition-duration: 0.01ms !important;
    animation-duration: 0.01ms !important;
    animation-iteration-count: 1 !important;
  }
}
</style>
