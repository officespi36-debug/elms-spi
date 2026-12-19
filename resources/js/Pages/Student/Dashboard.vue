<script setup lang="ts">
import { ref, computed, onMounted, onBeforeUnmount, watch, nextTick } from 'vue'
import { Link, usePage, router } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import TodaysGoalWidget from '@/Components/Student/TodaysGoalWidget.vue'
import WelcomeBanner from '@/Components/Student/WelcomeBanner.vue'
import DashCard from '@/Components/Student/DashCard.vue'
import KpiCard from '@/Components/Student/KpiCard.vue'
import DashIcon from '@/Components/Student/DashIcon.vue'
import StudyTimePanel from '@/Components/Student/StudyTimePanel.vue'
import type { DashIconName } from '@/Components/Student/dashIcons'
import MessengerPillInput from '@/Components/Common/MessengerPillInput.vue'
import { i18n } from '@/Services/i18n'
import {
  Play,
  BookOpen,
  Clock,
  ArrowRight,
  Target,
  Loader2,
  Lightbulb,
  PenLine,
  RefreshCw,
  Check,
  RotateCcw,
} from 'lucide-vue-next'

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
    onSuccess: () => {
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
      subtitle: currentLang.value === 'km' ? 'សកម្មក្នុងឆមាសនេះ' : 'Active this term',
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
      title: currentLang.value === 'km' ? 'ម៉ោងសិក្សាសរុប' : 'Total Study Time',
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

const inProgressCoursesCount = computed(() => {
  return coursesToDisplay.value.filter(c => c.status === 'in_progress' || c.status === 'not_started').length
})

const completedCoursesCount = computed(() => {
  return coursesToDisplay.value.filter(c => c.status === 'completed').length
})

const totalCoursesCount = computed(() => coursesToDisplay.value.length)

// Courses for the progress card: in-progress first, then by progress.
const STATUS_RANK: Record<string, number> = { in_progress: 0, not_started: 1, completed: 2, no_content: 3 }
const courseProgressList = computed(() => {
  return [...coursesToDisplay.value]
    .sort((a, b) => (STATUS_RANK[a.status] ?? 4) - (STATUS_RANK[b.status] ?? 4) || (Number(b.progress) || 0) - (Number(a.progress) || 0))
    .slice(0, 5)
})
const avgCourseProgress = computed(() => {
  const list = coursesToDisplay.value
  if (!list.length) return 0
  return Math.round(list.reduce((sum, c) => sum + (Number(c.progress) || 0), 0) / list.length)
})

// AI Study Assistant (inline chat). Replies come only from the real tutor endpoint; when it fails
// the student sees an error with a retry button, never a made-up answer.
type AiChatMessage = { role: 'ai' | 'user' | 'error'; text: string; html?: string; retry?: string }
const isAiChatExpanded = ref(false)
const aiPromptInput = ref('')
const isAiTyping = ref(false)
const aiChatStreamRef = ref<HTMLElement | null>(null)
const aiMessages = ref<AiChatMessage[]>([])

// Greeting follows the current language, so switching km/en updates it.
const aiGreeting = computed(() => {
  const km = currentLang.value === 'km'
  const name = km
    ? (props.studentProfile?.name_kh || props.studentProfile?.name || user.value?.name || 'សិស្ស')
    : (props.studentProfile?.name || user.value?.name || 'Student')
  const course = continueCourseData.value
  const courseTitle = course ? (km ? (course.title_kh || course.title) : course.title) : ''
  if (courseTitle) {
    return km
      ? `សួស្តី ${name}! ខ្ញុំជា AI Tutor របស់អ្នក។ សួរខ្ញុំអំពីវគ្គ «${courseTitle}» ឬសុំឱ្យខ្ញុំរៀបចំផែនការរៀនថ្ងៃនេះ។`
      : `Hi ${name}! I'm your AI Tutor. Ask me about "${courseTitle}" or for a study plan for today.`
  }
  return km
    ? `សួស្តី ${name}! ខ្ញុំជា AI Tutor របស់អ្នក។ តើអ្នកចង់ឱ្យខ្ញុំជួយពន្យល់ ឬរៀបចំផែនការរៀនអ្វីថ្ងៃនេះ?`
    : `Hi ${name}! I'm your AI Tutor. What would you like me to explain or plan for today?`
})

// Quick prompts name the real course/lesson, so "this lesson" means something to the tutor.
const aiQuickPrompts = computed(() => {
  const km = currentLang.value === 'km'
  const c = continueCourseData.value
  const lesson = c && c.progress < 100 ? (km ? (c.lastLesson_kh || c.lastLesson) : c.lastLesson) : ''
  const course = c ? (km ? (c.title_kh || c.title) : c.title) : ''
  return [
    {
      key: 'explain',
      icon: Lightbulb,
      iconClass: 'text-amber-500',
      label: km ? 'ពន្យល់មេរៀននេះ' : 'Explain lesson',
      prompt: lesson
        ? (km ? `សូមពន្យល់មេរៀន «${lesson}» ឱ្យងាយយល់` : `Explain the lesson "${lesson}" in simple terms`)
        : (km ? `សូមពន្យល់ចំណុចសំខាន់ៗនៃវគ្គ «${course || 'នេះ'}»` : `Explain the key ideas of ${course ? `"${course}"` : 'my course'}`),
    },
    {
      key: 'example',
      icon: PenLine,
      iconClass: 'text-[#7045F5]',
      label: km ? 'ផ្តល់ឧទាហរណ៍' : 'Give example',
      prompt: lesson
        ? (km ? `សូមផ្តល់ឧទាហរណ៍ជាក់ស្តែងសម្រាប់មេរៀន «${lesson}»` : `Give me a practical example for "${lesson}"`)
        : (km ? 'សូមផ្តល់ឧទាហរណ៍ជាក់ស្តែងមួយ' : 'Give me a practical example'),
    },
    {
      key: 'plan',
      icon: Target,
      iconClass: 'text-emerald-500',
      label: km ? 'ផែនការរៀនថ្ងៃនេះ' : 'Study plan',
      prompt: km
        ? `សូមរៀបចំផែនការរៀនសម្រាប់ថ្ងៃនេះ${course ? ` សម្រាប់វគ្គ «${course}»` : ''}`
        : `Make me a short study plan for today${course ? ` for "${course}"` : ''}`,
    },
  ]
})

const scrollAiChatToBottom = async () => {
  await nextTick()
  if (aiChatStreamRef.value) {
    aiChatStreamRef.value.scrollTop = aiChatStreamRef.value.scrollHeight
  }
}

const handleSendAiPrompt = async (promptText: string) => {
  const text = promptText.trim()
  if (text.length < 2 || isAiTyping.value) return
  const isKm = currentLang.value === 'km'

  // Earlier successful turns go along as history (errors are left out).
  const history = aiMessages.value
    .filter(m => m.role === 'user' || m.role === 'ai')
    .slice(-10)
    .map(m => ({ role: m.role === 'ai' ? 'assistant' : 'user', body: m.text.slice(0, 4000) }))

  aiMessages.value = aiMessages.value.filter(m => m.role !== 'error')
  aiMessages.value.push({ role: 'user', text })
  isAiTyping.value = true
  isAiChatExpanded.value = true
  scrollAiChatToBottom()

  const c = continueCourseData.value
  let errorText = isKm
    ? 'AI Tutor មិនអាចឆ្លើយតបបានទេនៅពេលនេះ។ សូមព្យាយាមម្ដងទៀត។'
    : 'The AI Tutor could not answer right now. Please try again.'

  try {
    const csrfToken = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || ''
    const response = await fetch('/student/api/ai-tutor/chat', {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: JSON.stringify({
        message: text.slice(0, 2000),
        context_course: c?.title?.slice(0, 255) || null,
        major: (c?.major_name || c?.chapter || '').slice(0, 100) || null,
        lesson: c && c.progress < 100 ? (c.lastLesson || '').slice(0, 255) || null : null,
        progress: c ? Math.max(0, Math.min(100, Math.round(Number(c.progress) || 0))) : null,
        history,
      }),
    })

    const data = await response.json().catch(() => null)
    if (response.ok && data?.reply) {
      aiMessages.value.push({ role: 'ai', text: String(data.reply), html: typeof data.html === 'string' ? data.html : undefined })
      return
    }
    if (response.status === 419 || response.status === 401) {
      errorText = isKm
        ? 'សម័យចូលប្រើបានផុតកំណត់។ សូមផ្ទុកទំព័រឡើងវិញ ហើយព្យាយាមម្ដងទៀត។'
        : 'Your session has expired. Please reload the page and try again.'
    } else if (response.status === 429) {
      errorText = isKm
        ? 'អ្នកបានសួរច្រើនពេកក្នុងពេលខ្លី។ សូមរង់ចាំបន្តិច ហើយព្យាយាមម្ដងទៀត។'
        : 'Too many questions in a short time. Please wait a moment and try again.'
    } else if (response.status === 503 && isKm && data?.message) {
      errorText = String(data.message)
    }
  } catch (err) {
    console.warn('AI Tutor request failed:', err)
    errorText = isKm
      ? 'មិនអាចភ្ជាប់ទៅ AI Tutor បានទេ។ សូមពិនិត្យអ៊ីនធឺណិត ហើយព្យាយាមម្ដងទៀត។'
      : 'Could not reach the AI Tutor. Check your connection and try again.'
  } finally {
    isAiTyping.value = false
  }

  // Failed: take the question back out of history and offer a retry.
  const last = aiMessages.value[aiMessages.value.length - 1]
  if (last?.role === 'user' && last.text === text) aiMessages.value.pop()
  aiMessages.value.push({ role: 'error', text: errorText, retry: text })
  scrollAiChatToBottom()
}

watch(aiMessages, () => scrollAiChatToBottom(), { deep: true })

const toggleAiTutor = () => {
  isAiChatExpanded.value = !isAiChatExpanded.value
}

const sendUserCustomAi = () => {
  const text = aiPromptInput.value.trim()
  if (text.length < 2 || isAiTyping.value) return
  aiPromptInput.value = ''
  handleSendAiPrompt(text)
}

const resetAiChat = () => {
  aiMessages.value = []
}

// Recent Activities Filter & Formatting
const allRecentActivities = computed(() => {
  if (!props.recentActivities || props.recentActivities.length === 0) {
    return []
  }
  return props.recentActivities.map((a) => {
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

// AI Learning Recommendations
const aiRecommendationsList = computed(() => {
  return props.aiRecommendations || []
})

// Three real next actions for the dashboard plan: continue an enrolled course,
// follow the first available AI recommendation, and open the nearest teacher task.
const firstPlanRecommendation = computed(() => aiRecommendationsList.value[0] || null)
const nextPlanExercise = computed(() =>
  upcomingEvents.value.find((event) => event.type === 'assignment' || event.type === 'quiz') || null
)
type KpiCardData = {
  key: DashIconName
  label: string
  value: string | number
  caption: string
  href: string
  trend?: string | null
  alert?: string | null
}

// Eight KPI cards. The first four reuse statsCards so the count-up animation still applies.
const kpiCards = computed<KpiCardData[]>(() => {
  const km = currentLang.value === 'km'
  const base: Record<string, any> = Object.fromEntries(statsCards.value.map(c => [c.type, c]))
  const s: any = liveStats.value || props.stats || {}
  const qp = props.quizPerformance
  const attempts = Number(qp?.attemptsCount) || 0
  const streakAch = props.achievements?.find(a => a.id === 'streak')
  const streakDays = typeof streakAch?.metric === 'number' ? streakAch.metric : 0
  const upcoming = upcomingEvents.value
  const urgent = upcoming.filter(e => e.status === 'urgent' || e.status === 'due_soon').length
  const certs = Number(s.certificatesCount) || 0
  const daily = props.studyTimeBreakdown?.dailyAverage
  const share = (pct: number) => (km ? `${pct}% នៃវគ្គដែលបានចុះឈ្មោះ` : `${pct}% of enrolled courses`)
  return [
    { key: 'enrolled', label: base.enrolled.title, value: base.enrolled.value,
      caption: km ? 'សកម្មក្នុងឆមាសនេះ' : 'Active this term', href: base.enrolled.href },
    { key: 'in_progress', label: base.in_progress.title, value: base.in_progress.value,
      caption: share(statShare.value.in_progress), href: base.in_progress.href },
    { key: 'completed', label: base.completed.title, value: base.completed.value,
      caption: share(statShare.value.completed), href: base.completed.href },
    { key: 'study_time', label: base.study_time.title, value: base.study_time.value, trend: shortTrend(props.studyTimeBreakdown?.trend),
      caption: daily ? (km ? `មធ្យម ${daily.replace(/\/\s*day\b/, '/ ថ្ងៃ')}` : `Avg ${daily}`) : (km ? 'ម៉ោងបានកត់ត្រា' : 'Time recorded'), href: base.study_time.href },
    { key: 'quiz', label: km ? 'ពិន្ទុមធ្យម Quiz' : 'Avg Quiz Score', value: qp?.averageScore || '—', trend: shortTrend(qp?.trend),
      caption: attempts > 0
        ? (km ? `ខ្ពស់បំផុត ${qp?.highestScore || '—'} ក្នុង ${attempts} ដង` : `Best ${qp?.highestScore || '—'} in ${attempts} ${attempts === 1 ? 'attempt' : 'attempts'}`)
        : (km ? 'មិនទាន់មានពិន្ទុ' : 'No attempts yet'),
      href: '/student/quizzes/scores' },
    { key: 'certificates', label: km ? 'វិញ្ញាបនបត្រ' : 'Certificates', value: String(certs),
      caption: certs > 0 ? (km ? 'វិញ្ញាបនបត្រផ្លូវការ SPI' : 'Verified SPI certificates') : (km ? 'បញ្ចប់វគ្គដើម្បីទទួល' : 'Finish a course to earn one'),
      href: '/student/certificates/my-certificates' },
    { key: 'streak', label: km ? 'សន្ទុះសិក្សា' : 'Learning Streak', value: km ? `${streakDays} ថ្ងៃ` : `${streakDays} ${streakDays === 1 ? 'day' : 'days'}`,
      caption: streakDays >= 7
        ? (km ? 'បានដល់គោលដៅ 7 ថ្ងៃជាប់គ្នា' : 'Reached the 7-day goal')
        : (km ? 'គោលដៅ 7 ថ្ងៃជាប់គ្នា' : 'Goal: 7 days in a row'),
      href: '/student/progress/achievements' },
    { key: 'upcoming', label: km ? 'កិច្ចការជិតដល់' : 'Upcoming', value: String(upcoming.length),
      alert: urgent ? (km ? `${urgent} បន្ទាន់` : `${urgent} urgent`) : null,
      caption: km ? 'Quiz និងកិច្ចការខាងមុខ' : 'Quizzes & assignments', href: '/student/calendar' },
  ]
})

// Shortcut list for the Quick Actions card.
const quickActionsList = computed(() => {
  const km = currentLang.value === 'km'
  return [
    { href: continueCourseData.value?.href || '/student/my-courses/current', icon: 'in_progress' as DashIconName, label: km ? 'បន្តមេរៀន' : 'Resume lesson' },
    { href: '/student/browse', icon: 'enrolled' as DashIconName, label: km ? 'ស្វែងរកវគ្គសិក្សា' : 'Browse courses' },
    { href: '/student/quizzes/practice', icon: 'quiz' as DashIconName, label: km ? 'អនុវត្ត Quiz' : 'Practice quiz' },
    { href: '/student/content', icon: 'materials' as DashIconName, label: km ? 'ឯកសារមេរៀន' : 'Learning materials' },
    { href: '/student/ai-tutor/chat', icon: 'tutor' as DashIconName, label: 'AI Tutor 24/7' },
    { href: '/student/certificates/my-certificates', icon: 'certificates' as DashIconName, label: km ? 'វិញ្ញាបនបត្ររបស់ខ្ញុំ' : 'My certificates' },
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
    <div class="student-dashboard w-full min-w-0 space-y-4 sm:space-y-5 2xl:space-y-6 pb-2 notranslate" translate="no">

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
            class="shrink-0 inline-flex items-center justify-center gap-2 h-10 w-10 sm:w-auto sm:px-3.5 rounded-xl border text-[13px] font-semibold active:scale-[0.97] transition-colors cursor-pointer disabled:opacity-70 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#7045F5]"
            :class="justSynced
              ? 'bg-emerald-50 dark:bg-emerald-500/10 border-emerald-200 dark:border-emerald-500/30 text-emerald-700 dark:text-emerald-300'
              : 'bg-white dark:bg-[#1e293b] border-slate-200 dark:border-white/10 hover:bg-slate-50 dark:hover:bg-[#263449] text-slate-700 dark:text-slate-200 shadow-[0_1px_2px_rgba(15,23,42,0.05)] dark:shadow-none'"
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

      <!-- A visible learning plan connects the student's next lesson, AI guidance, and teacher work. -->
      <section
        aria-labelledby="dashboard-learning-plan-title"
        class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-[0_1px_3px_rgba(15,23,42,0.05)] dark:border-white/[0.08] dark:bg-[#1e293b] dark:shadow-none sm:p-5"
      >
        <div class="flex items-start gap-3">
          <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-[#7045F5] dark:bg-violet-500/10 dark:text-violet-300">
            <Target class="h-5 w-5" aria-hidden="true" />
          </span>
          <div class="min-w-0">
            <h2 id="dashboard-learning-plan-title" class="text-base font-bold text-slate-900 dark:text-white sm:text-lg">
              {{ currentLang === 'km' ? 'ផែនការរៀនបន្ទាប់' : 'Your next learning plan' }}
            </h2>
            <p class="mt-0.5 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
              {{ currentLang === 'km'
                ? 'បន្តមេរៀន ទទួលការណែនាំពី AI ហើយធ្វើលំហាត់ដែលគ្រូបានដាក់។'
                : 'Continue a lesson, follow AI guidance, and complete your teacher-assigned work.' }}
            </p>
          </div>
        </div>

        <ol class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-3">
          <li class="flex min-w-0 flex-col rounded-xl border border-slate-200/80 bg-slate-50/70 p-3.5 dark:border-white/[0.07] dark:bg-white/[0.035]">
            <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
              <span class="flex h-6 w-6 items-center justify-center rounded-full bg-[#7045F5]/10 text-[#7045F5] dark:text-violet-300">1</span>
              {{ currentLang === 'km' ? 'បន្តការរៀន' : 'Continue learning' }}
            </div>
            <p class="mt-3 line-clamp-2 text-sm font-semibold text-slate-900 dark:text-white">
              {{ continueCourseData
                ? (currentLang === 'km' ? (continueCourseData.title_kh || continueCourseData.title) : continueCourseData.title)
                : (currentLang === 'km' ? 'ជ្រើសរើសវគ្គសិក្សា' : 'Choose a course to start') }}
            </p>
            <p class="mt-1 min-h-10 text-xs leading-relaxed text-slate-600 dark:text-slate-400">
              {{ continueCourseData
                ? `${currentLang === 'km' ? 'មេរៀនបន្ទាប់៖ ' : 'Next lesson: '}${currentLang === 'km' ? (continueCourseData.lastLesson_kh || continueCourseData.lastLesson) : continueCourseData.lastLesson}`
                : (currentLang === 'km' ? 'ស្វែងរកវគ្គដែលត្រូវនឹងជំនាញរបស់អ្នក។' : 'Browse courses in your study area.') }}
            </p>
            <Link
              :href="continueCourseData?.href || '/student/browse'"
              class="mt-3 inline-flex min-h-9 items-center gap-1.5 self-start rounded-lg px-2 text-xs font-semibold text-[#7045F5] transition-colors hover:bg-[#7045F5]/[0.08] focus-visible:outline-2 focus-visible:outline-[#7045F5] dark:text-violet-300"
            >
              {{ continueCourseData
                ? (continueCourseData.progress === 100 ? (currentLang === 'km' ? 'ពិនិត្យវគ្គ' : 'Review course') : (currentLang === 'km' ? 'រៀនបន្ត' : 'Continue lesson'))
                : (currentLang === 'km' ? 'រកវគ្គសិក្សា' : 'Browse courses') }}
              <ArrowRight class="h-3.5 w-3.5" aria-hidden="true" />
            </Link>
          </li>

          <li class="flex min-w-0 flex-col rounded-xl border border-slate-200/80 bg-slate-50/70 p-3.5 dark:border-white/[0.07] dark:bg-white/[0.035]">
            <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
              <span class="flex h-6 w-6 items-center justify-center rounded-full bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-300">2</span>
              {{ currentLang === 'km' ? 'ការណែនាំពី AI' : 'AI recommendation' }}
            </div>
            <p class="mt-3 line-clamp-2 text-sm font-semibold text-slate-900 dark:text-white">
              {{ firstPlanRecommendation
                ? (currentLang === 'km' ? (firstPlanRecommendation.title_km || firstPlanRecommendation.title) : firstPlanRecommendation.title)
                : (currentLang === 'km' ? 'រកមើលជំហានសិក្សាបន្ទាប់' : 'Find your next study step') }}
            </p>
            <p class="mt-1 min-h-10 line-clamp-2 text-xs leading-relaxed text-slate-600 dark:text-slate-400">
              {{ firstPlanRecommendation
                ? (currentLang === 'km' ? (firstPlanRecommendation.desc_km || firstPlanRecommendation.desc) : firstPlanRecommendation.desc)
                : (currentLang === 'km' ? 'មើលការណែនាំតាមវឌ្ឍនភាព និងចំណុចដែលអ្នកត្រូវពង្រឹង។' : 'Get guidance based on your progress and topics to strengthen.') }}
            </p>
            <Link
              :href="firstPlanRecommendation?.actionHref || '/student/ai-path/recommended'"
              class="mt-3 inline-flex min-h-9 items-center gap-1.5 self-start rounded-lg px-2 text-xs font-semibold text-[#7045F5] transition-colors hover:bg-[#7045F5]/[0.08] focus-visible:outline-2 focus-visible:outline-[#7045F5] dark:text-violet-300"
            >
              {{ firstPlanRecommendation
                ? (currentLang === 'km' ? (firstPlanRecommendation.actionLabel_km || firstPlanRecommendation.actionLabel) : firstPlanRecommendation.actionLabel)
                : (currentLang === 'km' ? 'មើលការណែនាំ AI' : 'View AI guidance') }}
              <ArrowRight class="h-3.5 w-3.5" aria-hidden="true" />
            </Link>
          </li>

          <li class="flex min-w-0 flex-col rounded-xl border border-slate-200/80 bg-slate-50/70 p-3.5 dark:border-white/[0.07] dark:bg-white/[0.035]">
            <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
              <span class="flex h-6 w-6 items-center justify-center rounded-full bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">3</span>
              {{ currentLang === 'km' ? 'លំហាត់ពីគ្រូ' : 'Teacher-assigned work' }}
            </div>
            <p class="mt-3 line-clamp-2 text-sm font-semibold text-slate-900 dark:text-white">
              {{ nextPlanExercise
                ? (currentLang === 'km' ? (nextPlanExercise.title_km || nextPlanExercise.title) : nextPlanExercise.title)
                : (currentLang === 'km' ? 'ពិនិត្យលំហាត់របស់អ្នក' : 'Check your assigned work') }}
            </p>
            <p class="mt-1 min-h-10 text-xs leading-relaxed text-slate-600 dark:text-slate-400">
              {{ nextPlanExercise
                ? `${currentLang === 'km' ? (nextPlanExercise.course_km || nextPlanExercise.course) : nextPlanExercise.course} · ${eventMeta(nextPlanExercise).when}`
                : (currentLang === 'km' ? 'មើលលំហាត់ និង Quiz ដែលគ្រូបានដាក់។' : 'See assignments and quizzes set by your teachers.') }}
            </p>
            <Link
              :href="nextPlanExercise?.href || '/student/quizzes/assignments'"
              class="mt-3 inline-flex min-h-9 items-center gap-1.5 self-start rounded-lg px-2 text-xs font-semibold text-[#7045F5] transition-colors hover:bg-[#7045F5]/[0.08] focus-visible:outline-2 focus-visible:outline-[#7045F5] dark:text-violet-300"
            >
              {{ nextPlanExercise
                ? (currentLang === 'km' ? 'បើកលំហាត់' : 'Open exercise')
                : (currentLang === 'km' ? 'មើលលំហាត់ទាំងអស់' : 'View all assignments') }}
              <ArrowRight class="h-3.5 w-3.5" aria-hidden="true" />
            </Link>
          </li>
        </ol>
      </section>

      <!-- ROW 1: eight flat-colour KPI cards -->
      <section :aria-busy="loading" :aria-label="currentLang === 'km' ? 'ស្ថិតិសិក្សា' : 'Learning statistics'" class="grid grid-cols-2 md:grid-cols-4 gap-2.5 sm:gap-3 xl:gap-4">
        <template v-if="loading && loadingStep === 'skeleton'">
          <div v-for="n in 8" :key="n" class="h-[116px] sm:h-[124px] rounded-2xl border border-slate-200/70 dark:border-white/[0.06] bg-slate-200/70 dark:bg-white/5 animate-pulse"></div>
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

      <!-- ROW 2: continue learning + today's goals -->
      <div class="grid grid-cols-1 xl:grid-cols-3 gap-3 sm:gap-4">
        <DashCard
          class="xl:col-span-2"
          dash-icon="in_progress"
          :title="currentLang === 'km' ? 'បន្តការសិក្សា' : 'Continue learning'"
          href="/student/my-courses/current"
          :href-label="currentLang === 'km' ? 'មើលទាំងអស់' : 'View all'"
        >
          <div v-if="continueCourseData" class="flex-1 flex flex-col sm:flex-row gap-5 sm:gap-6">
            <Link
              :href="continueCourseData.href"
              :aria-label="currentLang === 'km' ? (continueCourseData.title_kh || continueCourseData.title) : continueCourseData.title"
              class="group relative block w-full sm:w-[17.5rem] aspect-[16/10] sm:aspect-auto sm:min-h-[15rem] rounded-xl overflow-hidden shrink-0 bg-slate-200 dark:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#7045F5]"
            >
              <img
                :src="continueCourseData.thumbnail || DEFAULT_COURSE_THUMB"
                alt=""
                fetchpriority="high"
                decoding="async"
                @error="handleCourseImgError"
                class="nav-motion absolute inset-0 w-full h-full object-cover transition-transform duration-500 ease-out group-hover:scale-[1.03] motion-reduce:transform-none"
              />
              <span class="nav-motion absolute left-3 bottom-3 w-11 h-11 rounded-full bg-white text-[#6a3df0] group-hover:bg-[#6a3df0] group-hover:text-white transition-colors duration-200 flex items-center justify-center shadow-[0_1px_4px_rgba(15,23,42,0.3)]">
                <Play class="w-[18px] h-[18px] fill-current ml-0.5" aria-hidden="true" />
              </span>
            </Link>

            <div class="flex-1 min-w-0 flex flex-col">
              <h4 class="text-xl font-bold text-slate-900 dark:text-white leading-[1.5] line-clamp-2">
                <Link :href="continueCourseData.href" class="nav-motion hover:text-[#6a3df0] dark:hover:text-[#b9a5ff] transition-colors duration-200">
                  {{ currentLang === 'km' ? (continueCourseData.title_kh || continueCourseData.title) : continueCourseData.title }}
                </Link>
              </h4>
              <p class="mt-1 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                {{ currentLang === 'km' ? 'បង្រៀនដោយ ' : 'Taught by ' }}{{ currentLang === 'km' ? (continueCourseData.teacher_kh || continueCourseData.teacher) : continueCourseData.teacher }}
              </p>

              <div class="mt-5 pt-4 border-t border-slate-200 dark:border-white/10 flex items-end justify-between gap-4">
                <div class="min-w-0">
                  <p class="text-[13px] leading-relaxed text-slate-500 dark:text-slate-400">
                    {{ continueCourseData.progress === 100 ? (currentLang === 'km' ? 'មេរៀនចុងក្រោយ' : 'Last lesson') : (currentLang === 'km' ? 'មេរៀនបន្ទាប់' : 'Up next') }}
                  </p>
                  <p class="text-[15px] font-semibold leading-relaxed text-slate-900 dark:text-slate-100 truncate">
                    {{ currentLang === 'km' ? (continueCourseData.lastLesson_kh || continueCourseData.lastLesson) : continueCourseData.lastLesson }}
                  </p>
                </div>
                <span v-if="continueCourseData.timeLeft && continueCourseData.timeLeft !== 'Completed'" class="inline-flex items-center gap-1.5 pb-0.5 text-sm text-slate-600 dark:text-slate-300 font-inter tabular-nums shrink-0">
                  <Clock class="w-4 h-4 text-slate-400" aria-hidden="true" />
                  {{ continueCourseData.timeLeft }}
                </span>
              </div>

              <div class="mt-4">
                <div class="h-2 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                  <div class="nav-motion h-full rounded-full transition-[width] duration-500" :class="continueCourseData.progress === 100 ? 'bg-emerald-600 dark:bg-[#61bd97]' : 'bg-[#6a3df0] dark:bg-[#a196f1]'" :style="{ width: continueCourseData.progress + '%' }"></div>
                </div>
                <p class="mt-2 flex items-center justify-between text-[13px] leading-relaxed text-slate-600 dark:text-slate-300">
                  <span>{{ currentLang === 'km'
                    ? `រៀនចប់ ${continueCourseData.lessons_done || 0} ក្នុង ${continueCourseData.lessons_total || 0} មេរៀន`
                    : `${continueCourseData.lessons_done || 0} of ${continueCourseData.lessons_total || 0} lessons done` }}</span>
                  <span class="font-inter font-semibold tabular-nums text-slate-900 dark:text-white">{{ continueCourseData.progress }}%</span>
                </p>
              </div>

              <div class="mt-auto pt-5 flex flex-wrap items-center justify-between gap-3">
                <span class="text-[13px] text-slate-500 dark:text-slate-400">
                  {{ currentLang === 'km' ? 'ចូលរៀនចុងក្រោយ ' : 'Last opened ' }}{{ currentLang === 'km' ? (continueCourseData.last_accessed_km || continueCourseData.last_accessed || 'ថ្មីៗនេះ') : (continueCourseData.last_accessed || 'recently') }}
                </span>
                <Link :href="continueCourseData.href" class="nav-motion inline-flex items-center justify-center h-11 px-6 w-full sm:w-auto rounded-[10px] bg-[#6a3df0] hover:bg-[#5a2fd8] active:bg-[#4c25bd] text-white text-sm font-semibold transition-colors duration-200 whitespace-nowrap focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#7045F5]">
                  {{ continueCourseData.progress === 100 ? (currentLang === 'km' ? 'ពិនិត្យវគ្គឡើងវិញ' : 'Review course') : (currentLang === 'km' ? 'រៀនបន្ត' : 'Continue') }}
                </Link>
              </div>
            </div>
          </div>
          <div v-else class="flex-1 flex flex-col items-center justify-center text-center py-8">
            <span class="w-12 h-12 rounded-xl bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300 flex items-center justify-center">
              <BookOpen class="w-5 h-5" />
            </span>
            <p class="mt-3 text-sm font-semibold text-slate-800 dark:text-slate-200">
              {{ currentLang === 'km' ? 'មិនទាន់មានវគ្គសិក្សាកំពុងរៀននៅឡើយទេ។' : 'No active courses in progress yet.' }}
            </p>
            <Link href="/student/browse" prefetch cache-for="30s" class="mt-3 inline-flex items-center gap-1.5 h-9 px-4 rounded-xl bg-[#7045F5] hover:bg-[#5b32e6] text-white text-xs font-semibold transition-colors">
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

      <!-- ROW 3: course progress + study time -->
      <div class="grid grid-cols-1 xl:grid-cols-3 gap-3 sm:gap-4">
        <DashCard
          dash-icon="enrolled"
          :title="currentLang === 'km' ? 'វឌ្ឍនភាពវគ្គសិក្សា' : 'Course progress'"
          href="/student/my-courses/enrolled"
          :href-label="currentLang === 'km' ? `ទាំង ${totalCoursesCount} វគ្គ` : `All ${totalCoursesCount}`"
        >
          <ul v-if="courseProgressList.length" class="flex-1 flex flex-col justify-between gap-4">
            <li v-for="course in courseProgressList" :key="course.id">
              <Link :href="course.continue_url || course.href" class="group block rounded-md focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#7045F5]">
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
                  {{ course.progress === 100
                    ? (currentLang === 'km' ? `រៀនចប់ទាំង ${course.lessons_total ?? 0} មេរៀន` : `All ${course.lessons_total ?? 0} lessons done`)
                    : (currentLang === 'km' ? `រៀនចប់ ${course.lessons_done ?? 0} ក្នុង ${course.lessons_total ?? 0} មេរៀន` : `${course.lessons_done ?? 0} of ${course.lessons_total ?? 0} lessons done`) }}
                </span>
              </Link>
            </li>
          </ul>
          <p v-else class="flex-1 flex items-center justify-center text-center text-sm text-slate-500 dark:text-slate-400 py-12">
            {{ currentLang === 'km' ? 'មិនទាន់បានចុះឈ្មោះវគ្គសិក្សាទេ។' : 'No enrolled courses yet.' }}
          </p>
          <p v-if="courseProgressList.length" class="mt-5 pt-4 flex items-baseline justify-between border-t border-slate-200 dark:border-white/10 text-sm text-slate-600 dark:text-slate-300">
            {{ currentLang === 'km' ? 'មធ្យមគ្រប់វគ្គ' : 'Average of all courses' }}
            <span class="font-semibold font-inter tabular-nums text-slate-900 dark:text-white">{{ avgCourseProgress }}%</span>
          </p>
        </DashCard>

        <StudyTimePanel class="xl:col-span-2" :breakdown="props.studyTimeBreakdown" :lang="currentLang" />
      </div>

      <!-- ROW 4: recent activity, upcoming, quick actions -->
      <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3 sm:gap-4">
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
          :title="currentLang === 'km' ? 'កិច្ចការជិតដល់' : 'Upcoming'"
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
            {{ currentLang === 'km' ? 'គ្មាន Quiz ឬកិច្ចការខាងមុខទេ។' : 'No upcoming quizzes or assignments.' }}
          </p>
        </DashCard>

        <DashCard
          class="md:col-span-2 xl:col-span-1"
          dash-icon="shortcuts"
          :title="currentLang === 'km' ? 'ផ្លូវកាត់' : 'Shortcuts'"
          body-class="pt-2"
        >
          <ul class="flex-1 -mx-3 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-1 auto-rows-fr">
            <li v-for="qa in quickActionsList" :key="qa.href + qa.label" class="flex">
              <Link
                :href="qa.href"
                :prefetch="canPrefetch(qa.href)"
                cache-for="30s"
                class="nav-motion flex-1 flex items-center gap-3.5 px-3 min-h-12 rounded-[10px] text-sm font-medium text-slate-800 dark:text-slate-100 hover:bg-slate-100 dark:hover:bg-white/[0.07] transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-[#7045F5]"
              >
                <DashIcon :name="qa.icon" class="w-6 h-6 shrink-0" />
                {{ qa.label }}
              </Link>
            </li>
          </ul>
        </DashCard>
      </div>

      <!-- ROW 5: AI recommendations + AI tutor -->
      <DashCard
        dash-icon="tutor"
        :title="currentLang === 'km' ? 'ការណែនាំពី AI' : 'AI recommendations'"
        href="/student/ai-tutor/chat"
        :href-label="currentLang === 'km' ? 'បើកពេញទំព័រ' : 'Open full page'"
      >
        <template #actions>
          <button
            @click="toggleAiTutor"
            type="button"
            :aria-expanded="isAiChatExpanded"
            class="nav-motion hidden sm:inline-flex items-center h-9 px-4 rounded-[10px] border border-slate-300 dark:border-white/20 text-slate-800 dark:text-slate-100 text-[13px] font-semibold hover:bg-slate-100 dark:hover:bg-white/[0.07] transition-colors duration-200 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#7045F5]"
          >
            {{ isAiChatExpanded ? (currentLang === 'km' ? 'បិទការសន្ទនា' : 'Close chat') : (currentLang === 'km' ? 'សួរ AI Tutor' : 'Ask AI Tutor') }}
          </button>
        </template>

        <ul v-if="aiRecommendationsList.length" class="grid grid-cols-1 md:grid-cols-3 divide-y md:divide-y-0 md:divide-x divide-slate-200 dark:divide-white/10">
          <li v-for="rec in aiRecommendationsList" :key="rec.id" class="flex flex-col items-start py-5 first:pt-0 last:pb-0 md:py-0 md:px-6 md:first:pl-0 md:last:pr-0">
            <h4 class="text-[15px] font-semibold text-slate-900 dark:text-white leading-relaxed">
              {{ currentLang === 'km' ? (rec.title_km || rec.title) : rec.title }}
            </h4>
            <p class="mt-1 text-[13.5px] text-slate-600 dark:text-slate-300 leading-[1.75] line-clamp-3">
              {{ currentLang === 'km' ? (rec.desc_km || rec.desc) : rec.desc }}
            </p>
            <Link
              :href="rec.actionHref || '/student/my-courses/current'"
              class="nav-motion mt-auto -ml-2 pt-px h-9 px-2 rounded-lg inline-flex items-center text-sm font-semibold text-[#6a3df0] dark:text-[#b9a5ff] hover:bg-[#7045F5]/[0.08] dark:hover:bg-white/[0.07] transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-[#7045F5]"
            >
              {{ currentLang === 'km' ? (rec.actionLabel_km || rec.actionLabel) : rec.actionLabel }}
            </Link>
          </li>
        </ul>
        <p v-else class="text-sm text-slate-500 dark:text-slate-400">
          {{ currentLang === 'km' ? 'មិនទាន់មានការណែនាំនៅឡើយទេ។ សូមសួរ AI Tutor ដើម្បីចាប់ផ្តើម។' : 'No recommendations yet. Ask the AI Tutor to get started.' }}
        </p>

        <!-- Phones: the title row has no room for the chat button, so it sits under the list. -->
        <button
          @click="toggleAiTutor"
          type="button"
          :aria-expanded="isAiChatExpanded"
          class="nav-motion sm:hidden mt-5 h-11 w-full rounded-[10px] border border-slate-300 dark:border-white/20 text-slate-800 dark:text-slate-100 text-sm font-semibold hover:bg-slate-100 dark:hover:bg-white/[0.07] transition-colors duration-200 cursor-pointer focus-visible:outline-2 focus-visible:outline-[#7045F5]"
        >
          {{ isAiChatExpanded ? (currentLang === 'km' ? 'បិទការសន្ទនា' : 'Close chat') : (currentLang === 'km' ? 'សួរ AI Tutor' : 'Ask AI Tutor') }}
        </button>

        <!-- Inline AI tutor chat -->
        <div v-if="isAiChatExpanded" class="mt-5 pt-5 border-t border-slate-200 dark:border-white/10 space-y-3 max-w-3xl">
          <div v-if="aiMessages.length" class="flex justify-end">
            <button @click="resetAiChat" :disabled="isAiTyping" type="button" class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-500 dark:text-slate-400 hover:text-[#7045F5] dark:hover:text-purple-300 disabled:opacity-50 transition-colors cursor-pointer">
              <RotateCcw class="w-3 h-3" />
              {{ currentLang === 'km' ? 'សម្អាតសារ' : 'Clear chat' }}
            </button>
          </div>
          <div ref="aiChatStreamRef" class="space-y-2 max-h-80 overflow-y-auto pr-1 text-xs" aria-live="polite">
            <div class="bg-slate-50 dark:bg-white/[0.05] text-slate-800 dark:text-slate-100 rounded-2xl rounded-tl-md mr-10 p-3 border border-slate-200/60 dark:border-white/5 leading-relaxed">
              <p class="whitespace-pre-wrap">{{ aiGreeting }}</p>
            </div>
            <template v-for="(msg, idx) in aiMessages" :key="idx">
              <div v-if="msg.role === 'user'" class="bg-[#7045F5] text-white rounded-2xl rounded-tr-md ml-10 p-2.5 leading-relaxed">
                <p class="whitespace-pre-wrap break-words">{{ msg.text }}</p>
              </div>
              <div
                v-else-if="msg.role === 'error'"
                role="alert"
                class="mr-10 p-3 rounded-2xl rounded-tl-md border bg-rose-50 border-rose-200 text-rose-700 dark:bg-rose-500/10 dark:border-rose-500/25 dark:text-rose-300 leading-relaxed"
              >
                <p>{{ msg.text }}</p>
                <button
                  v-if="msg.retry"
                  @click="handleSendAiPrompt(msg.retry)"
                  :disabled="isAiTyping"
                  type="button"
                  class="mt-2 inline-flex items-center gap-1 h-7 px-2.5 rounded-lg bg-white dark:bg-white/5 border border-rose-200 dark:border-rose-500/30 text-[11px] font-semibold hover:bg-rose-100 dark:hover:bg-rose-500/15 disabled:opacity-60 transition-colors cursor-pointer"
                >
                  <RefreshCw class="w-3 h-3" />
                  {{ currentLang === 'km' ? 'ព្យាយាមម្ដងទៀត' : 'Retry' }}
                </button>
              </div>
              <div v-else class="ai-reply bg-slate-50 dark:bg-white/[0.05] text-slate-800 dark:text-slate-100 rounded-2xl rounded-tl-md mr-10 p-3 border border-slate-200/60 dark:border-white/5 leading-relaxed break-words">
                <div v-if="msg.html" v-html="msg.html"></div>
                <p v-else class="whitespace-pre-wrap">{{ msg.text }}</p>
              </div>
            </template>
            <div v-if="isAiTyping" class="p-2.5 rounded-2xl bg-violet-50 dark:bg-violet-500/10 text-[#7045F5] dark:text-purple-300 text-xs flex items-center gap-2 mr-10">
              <Loader2 class="w-3.5 h-3.5 animate-spin shrink-0" />
              {{ currentLang === 'km' ? 'AI Tutor កំពុងវិភាគចម្លើយ...' : 'AI Tutor is thinking...' }}
            </div>
          </div>
          <div class="flex flex-wrap gap-1.5 text-[11px]">
            <button
              v-for="qp in aiQuickPrompts"
              :key="qp.key"
              @click="handleSendAiPrompt(qp.prompt)"
              :disabled="isAiTyping"
              :title="qp.prompt"
              type="button"
              class="h-8 px-2.5 rounded-lg bg-slate-50 dark:bg-white/[0.04] hover:bg-violet-50 dark:hover:bg-violet-500/10 text-slate-700 dark:text-slate-200 border border-slate-200/80 dark:border-white/10 inline-flex items-center gap-1.5 font-medium cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed transition-colors"
            >
              <component :is="qp.icon" :class="['w-3.5 h-3.5 shrink-0', qp.iconClass]" />
              {{ qp.label }}
            </button>
          </div>
          <MessengerPillInput
            v-model="aiPromptInput"
            :placeholder="currentLang === 'km' ? 'Aa  សួរសំណួរទៅកាន់ AI Tutor...' : 'Aa  Ask AI Tutor a question...'"
            :loading="isAiTyping"
            :send-label="currentLang === 'km' ? 'ផ្ញើ' : 'Send'"
            @submit="sendUserCustomAi"
          />
        </div>
      </DashCard>
    </div>
  </StudentLayout>
</template>

<style scoped>
/* Markdown from the AI Tutor (sanitized on the server). */
.ai-reply :deep(p) { margin: 0 0 0.5rem; }
.ai-reply :deep(p:last-child) { margin-bottom: 0; }
.ai-reply :deep(ul), .ai-reply :deep(ol) { margin: 0.25rem 0 0.5rem; padding-left: 1.1rem; }
.ai-reply :deep(ul) { list-style: disc; }
.ai-reply :deep(ol) { list-style: decimal; }
.ai-reply :deep(li) { margin: 0.15rem 0; }
.ai-reply :deep(strong) { font-weight: 700; }
.ai-reply :deep(h1), .ai-reply :deep(h2), .ai-reply :deep(h3), .ai-reply :deep(h4) { font-weight: 700; margin: 0.5rem 0 0.25rem; }
.ai-reply :deep(code) { font-size: 0.7rem; padding: 0.05rem 0.3rem; border-radius: 0.25rem; background: rgb(112 69 245 / 0.1); }
.ai-reply :deep(pre) { margin: 0.4rem 0; padding: 0.5rem 0.6rem; border-radius: 0.5rem; overflow-x: auto; background: rgb(127 127 127 / 0.12); }
.ai-reply :deep(pre code) { padding: 0; background: transparent; }
.ai-reply :deep(a) { color: #7045F5; text-decoration: underline; }
.ai-reply :deep(table) { display: block; max-width: 100%; overflow-x: auto; margin: 0.4rem 0; border-collapse: collapse; }
.ai-reply :deep(th), .ai-reply :deep(td) { padding: 0.3rem 0.55rem; border: 1px solid rgb(127 127 127 / 0.25); text-align: left; vertical-align: top; }
.ai-reply :deep(th) { font-weight: 700; background: rgb(127 127 127 / 0.08); }

@media (prefers-reduced-motion: reduce) {
  .student-dashboard :deep(*:not(.nav-motion)) {
    transition-duration: 0.01ms !important;
    animation-duration: 0.01ms !important;
    animation-iteration-count: 1 !important;
  }
}
</style>
