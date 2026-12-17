<script setup lang="ts">
import { ref, computed, onMounted, onBeforeUnmount, watch, nextTick } from 'vue'
import { Link, usePage, router } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import TodaysGoalWidget from '@/Components/Student/TodaysGoalWidget.vue'
import WelcomeBanner from '@/Components/Student/WelcomeBanner.vue'
import DashCard from '@/Components/Student/DashCard.vue'
import MessengerPillInput from '@/Components/Common/MessengerPillInput.vue'
import { i18n } from '@/Services/i18n'
import {
  Play,
  Search,
  ClipboardCheck,
  BookOpen,
  Bot,
  Layers,
  Clock,
  ArrowRight,
  ChevronRight,
  CalendarDays,
  Video,
  FileText,
  Sparkles,
  Target,
  ArrowUpRight,
  Loader2,
  Lightbulb,
  PenLine,
  BarChart3,
  CheckCircle2,
  RefreshCw,
  Trophy,
  Flame,
  Award,
  Check,
  RotateCcw,
  TrendingUp,
  PlayCircle,
  BadgeCheck,
  Timer,
  Activity,
  UserRound,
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

// Interactive 3D tilt, dynamic light glare, and magnetic Play parallax for the Continue Learning photo
const thumbTilt = ref({ active: false, rx: 0, ry: 0, gx: 50, gy: 50, px: 0, py: 0 })
const onThumbPointerMove = (e: PointerEvent) => {
  if (e.pointerType === 'touch') return
  if (typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return
  const el = e.currentTarget as HTMLElement | null
  if (!el) return
  const rect = el.getBoundingClientRect()
  const nx = Math.max(-1, Math.min(1, ((e.clientX - rect.left) / rect.width) * 2 - 1))
  const ny = Math.max(-1, Math.min(1, ((e.clientY - rect.top) / rect.height) * 2 - 1))
  thumbTilt.value = {
    active: true,
    rx: Number((-ny * 7).toFixed(2)),
    ry: Number((nx * 7).toFixed(2)),
    gx: Number((((nx + 1) / 2) * 100).toFixed(1)),
    gy: Number((((ny + 1) / 2) * 100).toFixed(1)),
    px: Number((nx * 6).toFixed(2)),
    py: Number((ny * 6).toFixed(2)),
  }
}
const onThumbPointerLeave = () => {
  thumbTilt.value = { active: false, rx: 0, ry: 0, gx: 50, gy: 50, px: 0, py: 0 }
}
const thumbCardStyle = computed(() => ({
  transform: thumbTilt.value.active
    ? `perspective(850px) rotateX(${thumbTilt.value.rx}deg) rotateY(${thumbTilt.value.ry}deg) scale3d(1.015,1.015,1.015)`
    : 'perspective(850px) rotateX(0deg) rotateY(0deg) scale3d(1,1,1)',
  transition: thumbTilt.value.active
    ? 'transform 90ms cubic-bezier(0.22,1,0.36,1), box-shadow 220ms ease'
    : 'transform 450ms cubic-bezier(0.22,1,0.36,1), box-shadow 300ms ease',
}))
const thumbImgStyle = computed(() => ({
  transform: thumbTilt.value.active
    ? `scale(1.09) translate3d(${(-thumbTilt.value.px).toFixed(2)}px, ${(-thumbTilt.value.py).toFixed(2)}px, 0)`
    : 'scale(1) translate3d(0,0,0)',
  transition: thumbTilt.value.active
    ? 'transform 110ms cubic-bezier(0.22,1,0.36,1)'
    : 'transform 500ms cubic-bezier(0.22,1,0.36,1)',
}))
const thumbGlareStyle = computed(() => ({
  opacity: thumbTilt.value.active ? 1 : 0,
  background: `radial-gradient(circle at ${thumbTilt.value.gx}% ${thumbTilt.value.gy}%, rgba(255,255,255,0.32) 0%, rgba(255,255,255,0.08) 32%, transparent 65%)`,
}))
const thumbPlayStyle = computed(() => ({
  transform: thumbTilt.value.active
    ? `translate3d(${(thumbTilt.value.px * 1.15).toFixed(2)}px, ${(thumbTilt.value.py * 1.15).toFixed(2)}px, 0) scale(1.06)`
    : 'translate3d(0,0,0) scale(1)',
  transition: thumbTilt.value.active
    ? 'transform 110ms cubic-bezier(0.22,1,0.36,1)'
    : 'transform 400ms cubic-bezier(0.22,1,0.36,1)',
}))
const PLAY_RING_C = 2 * Math.PI * 24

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

// Colorful KPI cards (two rows of four). Dark Mode keeps each card's own hue (600 -> 800), so no card
// fades to brown on the navy canvas, and drops the outline ring.
const KPI_STYLES: Record<string, { bg: string; icon: any; iconSrc: string }> = {
  enrolled: { bg: 'from-[#059669] to-[#047857] dark:from-[#059669] dark:to-[#065f46]', icon: BookOpen, iconSrc: '/images/dashboard/courses-flaticon.svg' },
  in_progress: { bg: 'from-[#2563eb] to-[#1d4ed8] dark:from-[#2563eb] dark:to-[#1e40af]', icon: PlayCircle, iconSrc: '/images/dashboard/video-flaticon.svg' },
  completed: { bg: 'from-[#0d9488] to-[#0f766e] dark:from-[#0d9488] dark:to-[#115e59]', icon: BadgeCheck, iconSrc: '/images/actions/toast-success.svg' },
  study_time: { bg: 'from-[#ea580c] to-[#c2410c] dark:from-[#ea580c] dark:to-[#b23a0b]', icon: Timer, iconSrc: '/images/dashboard/performance-flaticon.svg' },
  quiz: { bg: 'from-[#7c3aed] to-[#6d28d9] dark:from-[#7c3aed] dark:to-[#5b21b6]', icon: ClipboardCheck, iconSrc: '/images/dashboard/quiz-flaticon.svg' },
  certificates: { bg: 'from-[#d97706] to-[#b45309] dark:from-[#d97706] dark:to-[#b45309]', icon: Award, iconSrc: '/images/actions/certificate.svg' },
  streak: { bg: 'from-[#0284c7] to-[#0369a1] dark:from-[#0284c7] dark:to-[#075985]', icon: Flame, iconSrc: '/images/dashboard/lightning-flaticon.svg' },
  upcoming: { bg: 'from-[#e11d48] to-[#be123c] dark:from-[#e11d48] dark:to-[#9f1239]', icon: CalendarDays, iconSrc: '/images/nav/calendar.svg' },
}

// "+4% vs last test" -> "+4%" so trend badges stay short.
const shortTrend = (t?: string | null): string | null => {
  if (!t) return null
  const m = String(t).match(/^[+\-\u2212]?\s*\d+(?:[.,]\d+)?\s*%/)
  return m ? m[0].replace(/\s+/g, '') : null
}

// Card tones for recent activity and upcoming items, keyed by type.
const ITEM_TONES: Record<string, { tile: string; chip: string; icon: any }> = {
  lesson: {
    tile: 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300',
    chip: 'bg-violet-50 text-violet-700 dark:bg-violet-500/10 dark:text-violet-300',
    icon: PlayCircle,
  },
  quiz: {
    tile: 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300',
    chip: 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300',
    icon: ClipboardCheck,
  },
  assignment: {
    tile: 'bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300',
    chip: 'bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-300',
    icon: FileText,
  },
  live: {
    tile: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300',
    chip: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300',
    icon: Video,
  },
}
ITEM_TONES.play = ITEM_TONES.lesson
ITEM_TONES.check = ITEM_TONES.quiz
ITEM_TONES.doc = ITEM_TONES.assignment
const itemTone = (type?: string) => ITEM_TONES[type || 'lesson'] || ITEM_TONES.lesson

const itemTypeLabel = (type?: string) => {
  const km = currentLang.value === 'km'
  if (type === 'quiz' || type === 'check') return km ? 'កម្រងសំណួរ' : 'Quiz'
  if (type === 'assignment' || type === 'doc') return km ? 'កិច្ចការ' : 'Assignment'
  if (type === 'live') return km ? 'ផ្ទាល់' : 'Live'
  return km ? 'មេរៀន' : 'Lesson'
}

// "47h 37m" -> [{ n: '47', u: 'h' }, { n: '37', u: 'm' }] so units can be drawn smaller than the numbers.
const splitStatValue = (value: unknown): Array<{ n: string; u: string }> => {
  const parts = String(value ?? '').match(/(\d+(?:[.,]\d+)?)\s*([^\d\s]*)/g)
  if (!parts) return [{ n: String(value ?? ''), u: '' }]
  return parts.map((p) => {
    const m = p.match(/(\d+(?:[.,]\d+)?)\s*([^\d\s]*)/)
    return { n: m?.[1] ?? p, u: m?.[2] ?? '' }
  })
}

// Share of enrolled courses that are in progress / completed, for the stat cards' bars.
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

// 7-Day Study Activity Chart Data (from DB)
const hoveredDayIdx = ref<number | null>(null)
const studySeries = computed(() => {
  const raw = props.studyTimeBreakdown?.series
  if (Array.isArray(raw) && raw.length > 0) {
    return raw
  }
  return []
})
// 7-day study line chart: nice y-axis steps, point positions in percent of the plot area.
const CHART_STEPS = [300, 600, 900, 1800, 3600, 7200, 10800, 14400, 21600, 28800, 36000, 43200]
const formatAxis = (sec: number) => {
  if (sec <= 0) return '0'
  const h = Math.floor(sec / 3600)
  const m = Math.round((sec % 3600) / 60)
  if (!h) return `${m}m`
  return m ? `${h}h${m}m` : `${h}h`
}
const studyChart = computed(() => {
  const pts = studySeries.value
  if (pts.length < 2) return null
  const maxRaw = Math.max(0, ...pts.map(p => Number(p.seconds) || 0))
  const step = CHART_STEPS.find(st => st * 4 >= maxRaw) ?? Math.ceil(maxRaw / 4 / 3600) * 3600
  const max = step * 4
  const c = pts.map((p, i) => [(i / (pts.length - 1)) * 100, 100 - ((Number(p.seconds) || 0) / max) * 100])
  const clampY = (y: number) => Math.min(100, Math.max(0, y))
  let line = `M${c[0][0].toFixed(2)},${c[0][1].toFixed(2)}`
  for (let i = 0; i < c.length - 1; i++) {
    const p0 = c[i - 1] || c[i]
    const p1 = c[i]
    const p2 = c[i + 1]
    const p3 = c[i + 2] || p2
    line += ` C${(p1[0] + (p2[0] - p0[0]) / 6).toFixed(2)},${clampY(p1[1] + (p2[1] - p0[1]) / 6).toFixed(2)} ${(p2[0] - (p3[0] - p1[0]) / 6).toFixed(2)},${clampY(p2[1] - (p3[1] - p1[1]) / 6).toFixed(2)} ${p2[0].toFixed(2)},${p2[1].toFixed(2)}`
  }
  return {
    line,
    area: `${line} L100,100 L0,100 Z`,
    points: pts.map((p, i) => ({ ...p, x: c[i][0], y: c[i][1] })),
    ticks: [4, 3, 2, 1, 0].map(k => ({ label: formatAxis(step * k), y: 100 - k * 25 })),
    stepX: 100 / (pts.length - 1),
  }
})

// Recent Activities Filter & Formatting
const allRecentActivities = computed(() => {
  if (!props.recentActivities || props.recentActivities.length === 0) {
    return []
  }
  return props.recentActivities.map((a) => {
    const rawTitle = (currentLang.value === 'km' && a.title_km) ? a.title_km : (a.title || '')
    const cleanTitle = rawTitle.replace(/^(Watched:\s*|បានទស្សនា:\s*|Completed Quiz:\s*|បានបញ្ចប់ Quiz:\s*|Downloaded:\s*|បានទាញយក:\s*)/i, '').trim()
    const p = (a as any).progress ?? (a as any).percent ?? 0
    return {
      ...a,
      cleanTitle,
      progress: Math.min(100, Math.max(0, Math.round(p)))
    }
  })
})

// Structured Upcoming Events with Date Badges
const upcomingEvents = computed(() => {
  if (props.upcomingEvents && props.upcomingEvents.length > 0) {
    return props.upcomingEvents
  }
  return []
})

// AI Learning Recommendations
const aiRecommendationsList = computed(() => {
  return props.aiRecommendations || []
})
// Eight KPI cards. The first four reuse statsCards so the count-up animation still applies.
const kpiCards = computed(() => {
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
  return [
    { key: 'enrolled', label: base.enrolled.title, value: base.enrolled.value, badge: null, trend: false,
      sub: km ? 'សកម្មក្នុងឆមាសនេះ' : 'Active this term', href: base.enrolled.href },
    { key: 'in_progress', label: base.in_progress.title, value: base.in_progress.value, badge: `${statShare.value.in_progress}%`, trend: false,
      sub: km ? 'នៃវគ្គដែលបានចុះឈ្មោះ' : 'of enrolled courses', href: base.in_progress.href },
    { key: 'completed', label: base.completed.title, value: base.completed.value, badge: `${statShare.value.completed}%`, trend: false,
      sub: km ? 'នៃវគ្គដែលបានចុះឈ្មោះ' : 'of enrolled courses', href: base.completed.href },
    { key: 'study_time', label: base.study_time.title, value: base.study_time.value, badge: shortTrend(props.studyTimeBreakdown?.trend), trend: true,
      sub: daily ? (km ? `មធ្យម ${daily.replace(/\/\s*day\b/, '/ ថ្ងៃ')}` : `Avg ${daily}`) : (km ? 'ម៉ោងបានកត់ត្រា' : 'Time recorded'), href: base.study_time.href },
    { key: 'quiz', label: km ? 'ពិន្ទុមធ្យម Quiz' : 'Avg Quiz Score', value: qp?.averageScore || '—', badge: shortTrend(qp?.trend), trend: true,
      sub: attempts > 0
        ? (km ? `ខ្ពស់បំផុត ${qp?.highestScore || '—'} · ${attempts} ដង` : `Best ${qp?.highestScore || '—'} · ${attempts} attempts`)
        : (km ? 'មិនទាន់មានពិន្ទុ' : 'No attempts yet'),
      href: '/student/quizzes/scores' },
    { key: 'certificates', label: km ? 'វិញ្ញាបនបត្រ' : 'Certificates', value: String(certs), badge: null, trend: false,
      sub: certs > 0 ? (km ? 'វិញ្ញាបនបត្រផ្លូវការ SPI' : 'Verified SPI certificates') : (km ? 'បញ្ចប់វគ្គដើម្បីទទួល' : 'Finish a course to earn one'),
      href: '/student/certificates/my-certificates' },
    { key: 'streak', label: km ? 'សន្ទុះសិក្សា' : 'Learning Streak', value: km ? `${streakDays} ថ្ងៃ` : `${streakDays} ${streakDays === 1 ? 'day' : 'days'}`,
      badge: km ? 'គោលដៅ 7' : 'Goal 7', trend: false, sub: km ? 'ថ្ងៃរៀនជាប់ៗគ្នា' : 'Days in a row', href: '/student/progress/achievements' },
    { key: 'upcoming', label: km ? 'កិច្ចការជិតដល់' : 'Upcoming', value: String(upcoming.length),
      badge: urgent ? (km ? `${urgent} បន្ទាន់` : `${urgent} urgent`) : null, trend: false,
      sub: km ? 'Quiz និងកិច្ចការខាងមុខ' : 'Quizzes & assignments', href: '/student/calendar' },
  ]
})

// Study time split for the donut (r = 40 in a 100x100 viewBox).
const DONUT_C = 2 * Math.PI * 40
const breakdownSegments = computed(() => {
  const km = currentLang.value === 'km'
  const b = props.studyTimeBreakdown
  const segs = [
    { key: 'lessons', label: km ? 'មេរៀន' : 'Lessons', pct: Number(b?.lessonsPct) || 0, time: b?.lessons || '0h 0m', color: '#7045F5', dot: 'bg-[#7045F5]' },
    { key: 'quiz', label: km ? 'កម្រងសំណួរ' : 'Quizzes', pct: Number(b?.quizPct) || 0, time: b?.quiz || '0h 0m', color: '#10b981', dot: 'bg-emerald-500' },
    { key: 'practice', label: km ? 'អនុវត្ត' : 'Practice', pct: Number(b?.practicePct) || 0, time: b?.practice || '0h 0m', color: '#f59e0b', dot: 'bg-amber-500' },
  ]
  let offset = 0
  return segs.map(seg => {
    const len = (Math.max(0, Math.min(100, seg.pct)) / 100) * DONUT_C
    const out = { ...seg, dash: `${len} ${DONUT_C - len}`, offset: -offset }
    offset += len
    return out
  })
})
const topBreakdown = computed(() => {
  const top = [...breakdownSegments.value].sort((a, b) => b.pct - a.pct)[0]
  return top && top.pct > 0 ? top : null
})

// Shortcut list for the Quick Actions card (real full-color SVG icons).
const quickActionsList = computed(() => {
  const km = currentLang.value === 'km'
  return [
    { href: continueCourseData.value?.href || '/student/my-courses/current', iconSrc: '/images/dashboard/video-flaticon.svg', label: km ? 'បន្តមេរៀន' : 'Resume lesson' },
    { href: '/student/browse', iconSrc: '/images/dashboard/courses-flaticon.svg', label: km ? 'ស្វែងរកវគ្គសិក្សា' : 'Browse courses' },
    { href: '/student/quizzes/practice', iconSrc: '/images/dashboard/quiz-flaticon.svg', label: km ? 'អនុវត្ត Quiz' : 'Practice quiz' },
    { href: '/student/content', iconSrc: '/images/nav/content.svg', label: km ? 'ឯកសារមេរៀន' : 'Learning materials' },
    { href: '/student/ai-tutor/chat', iconSrc: '/images/nav/ai.svg', label: 'AI Tutor 24/7' },
    { href: '/student/certificates/my-certificates', iconSrc: '/images/actions/certificate.svg', label: km ? 'វិញ្ញាបនបត្ររបស់ខ្ញុំ' : 'My certificates' },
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
    <!-- Bottom room for the floating AI button comes from the layout's own padding (pb-28 / sm:pb-32). -->
    <div class="student-dashboard space-y-5 sm:space-y-6 pb-2 notranslate font-khmer" translate="no">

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

      <!-- ROW 1: eight refined jewel-toned KPI cards -->
      <section :aria-busy="loading" :aria-label="currentLang === 'km' ? 'ស្ថិតិសិក្សា' : 'Learning statistics'" class="grid grid-cols-2 xl:grid-cols-4 gap-3">
        <template v-if="loading && loadingStep === 'skeleton'">
          <div v-for="n in 8" :key="n" class="h-[100px] rounded-2xl bg-slate-200/70 dark:bg-white/5 animate-pulse"></div>
        </template>
        <template v-else>
          <Link
            v-for="card in kpiCards"
            :key="card.key"
            :href="card.href"
            :prefetch="canPrefetch(card.href)"
            cache-for="3m"
            :class="[
              'group relative overflow-hidden min-h-[104px] flex flex-col justify-between rounded-2xl px-4 py-3.5 text-white bg-gradient-to-br ring-1 ring-inset ring-white/25 shadow-[inset_0_1px_0_rgba(255,255,255,0.38),0_10px_24px_-10px_rgba(15,23,42,0.28)] dark:shadow-[inset_0_1px_0_rgba(255,255,255,0.22),0_12px_28px_-10px_rgba(2,6,23,0.65)] hover:-translate-y-0.5 hover:brightness-[1.04] hover:ring-white/35 hover:shadow-[inset_0_1px_0_rgba(255,255,255,0.42),0_16px_30px_-10px_rgba(15,23,42,0.36)] transition-all duration-200 ease-out focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#7045F5]',
              KPI_STYLES[card.key].bg
            ]"
          >
            <!-- Soft top-right radial light sheen -->
            <span class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_92%_8%,rgba(255,255,255,0.22),transparent_58%)]" aria-hidden="true"></span>

            <div class="relative flex items-center justify-between gap-2">
              <div class="flex items-center gap-2.5 min-w-0">
                <img
                  :src="KPI_STYLES[card.key].iconSrc"
                  alt=""
                  decoding="async"
                  class="w-8 h-8 object-contain shrink-0 drop-shadow-[0_2px_4px_rgba(15,23,42,0.28)] transition-transform duration-200 group-hover:scale-105"
                  aria-hidden="true"
                />
                <p class="text-[12.5px] font-semibold text-white leading-snug truncate">{{ card.label }}</p>
              </div>
              <span
                v-if="card.badge"
                class="hidden sm:inline-flex items-center gap-1 h-5 px-2 rounded-full bg-black/15 ring-1 ring-inset ring-white/25 text-white text-[10.5px] font-semibold whitespace-nowrap shrink-0 tabular-nums"
              >
                <TrendingUp v-if="card.trend" class="w-2.5 h-2.5 shrink-0" />
                <span>{{ card.badge }}</span>
              </span>
            </div>

            <!-- Phones: label alone on top, number + badge, then the caption on its own line. -->
            <div class="relative mt-2.5 flex items-center sm:items-baseline justify-between gap-2">
              <p class="flex items-baseline gap-1 leading-none tabular-nums min-w-0 text-white">
                <template v-for="(part, i) in splitStatValue(card.value)" :key="i">
                  <span class="font-inter text-[22px] sm:text-[26px] font-bold tracking-tight">{{ part.n }}</span><span v-if="part.u" class="text-xs sm:text-[13px] font-medium text-white/85 mr-0.5">{{ part.u }}</span>
                </template>
              </p>
              <span
                v-if="card.badge"
                class="sm:hidden inline-flex items-center gap-1 h-5 px-1.5 rounded-full bg-black/15 ring-1 ring-inset ring-white/25 text-white text-[10px] font-semibold whitespace-nowrap shrink-0 tabular-nums"
              >
                <TrendingUp v-if="card.trend" class="w-2.5 h-2.5 shrink-0" />
                <span>{{ card.badge }}</span>
              </span>
              <p class="hidden sm:block text-[11.5px] text-white/85 truncate text-right">{{ card.sub }}</p>
            </div>
            <p class="sm:hidden relative mt-1.5 text-[11px] leading-snug text-white/85 truncate">{{ card.sub }}</p>
          </Link>
        </template>
      </section>

      <!-- ROW 2: continue learning (dark glassmorphic card with violet/cyan glow) + today's goals -->
      <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 sm:gap-5">
        <section class="xl:col-span-2 relative overflow-hidden flex flex-col min-w-0 rounded-2xl bg-white dark:bg-[#151e34]/95 dark:backdrop-blur-xl border border-slate-200/90 dark:border-white/[0.12] ring-1 ring-slate-900/[0.03] dark:ring-white/[0.05] shadow-[0_1px_2px_rgba(15,23,42,0.04),0_8px_24px_-12px_rgba(15,23,42,0.1)] dark:shadow-[inset_0_1px_0_rgba(255,255,255,0.09),0_18px_42px_-16px_rgba(2,6,23,0.75)] transition-[border-color,box-shadow] duration-200">
          <!-- Subtle violet & cyan ambient glows (Dark Mode) -->
          <span class="pointer-events-none hidden dark:block absolute -top-24 -left-24 w-64 h-64 rounded-full bg-violet-600/18 blur-3xl" aria-hidden="true"></span>
          <span class="pointer-events-none hidden dark:block absolute -bottom-24 -right-24 w-64 h-64 rounded-full bg-cyan-400/12 blur-3xl" aria-hidden="true"></span>

          <!-- Top Header -->
          <header class="relative flex items-center justify-between gap-3 px-4 sm:px-5 pt-4 pb-3.5 border-b border-slate-100 dark:border-white/[0.08]">
            <div class="flex items-center gap-3 min-w-0">
              <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-[#7c3aed] to-[#5b21b6] text-white shadow-[0_0_16px_rgba(124,58,237,0.45)] ring-1 ring-inset ring-white/25 flex items-center justify-center shrink-0">
                <Video class="w-[18px] h-[18px]" aria-hidden="true" />
              </span>
              <div class="min-w-0">
                <h3 class="text-[15px] font-bold text-slate-900 dark:text-white leading-snug truncate">
                  {{ currentLang === 'km' ? 'បន្តការសិក្សា' : 'Continue Learning' }}
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-300/75 truncate">
                  {{ currentLang === 'km' ? 'វគ្គដែលអ្នករៀនចុងក្រោយ' : 'The course you studied last' }}
                </p>
              </div>
            </div>
            <Link
              href="/student/my-courses/current"
              :title="currentLang === 'km' ? 'មើលទាំងអស់' : 'View all'"
              :aria-label="currentLang === 'km' ? 'មើលទាំងអស់' : 'View all'"
              class="w-8 h-8 rounded-full inline-flex items-center justify-center bg-slate-50 dark:bg-white/[0.06] border border-slate-200/80 dark:border-white/[0.12] text-slate-500 dark:text-slate-300 hover:text-[#7045F5] dark:hover:text-white hover:border-[#7045F5]/40 dark:hover:bg-white/[0.12] transition-colors shrink-0"
            >
              <ArrowUpRight class="w-4 h-4" />
            </Link>
          </header>

          <!-- Card Body -->
          <div class="relative flex-1 flex flex-col px-4 sm:px-5 py-4 sm:py-5">
            <div v-if="continueCourseData" class="flex-1 flex flex-col sm:flex-row gap-4 sm:gap-5">
              <!-- Left section: interactive 3D tilt course thumbnail -->
              <Link
                :href="continueCourseData.href"
                @pointermove="onThumbPointerMove"
                @pointerleave="onThumbPointerLeave"
                :style="thumbCardStyle"
                class="group relative block w-full sm:w-64 aspect-[16/10] sm:aspect-auto sm:min-h-[222px] rounded-2xl overflow-hidden shrink-0 bg-slate-900 ring-1 ring-slate-900/15 dark:ring-white/20 shadow-[0_12px_28px_-12px_rgba(15,23,42,0.45)] hover:shadow-[0_22px_38px_-14px_rgba(124,58,237,0.5)] will-change-transform"
              >
                <img
                  :src="continueCourseData.thumbnail || DEFAULT_COURSE_THUMB"
                  :alt="continueCourseData.title"
                  fetchpriority="high"
                  decoding="async"
                  @error="handleCourseImgError"
                  :style="thumbImgStyle"
                  class="absolute inset-0 w-full h-full object-cover will-change-transform"
                />
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-slate-950/20 to-slate-950/10 pointer-events-none"></div>
                <div
                  :style="thumbGlareStyle"
                  class="absolute inset-0 pointer-events-none transition-opacity duration-300 mix-blend-overlay"
                  aria-hidden="true"
                ></div>

                <!-- Top-left translucent pill badge with purple dot -->
                <span class="absolute top-3 left-3 h-6 px-2.5 rounded-full text-[11px] font-semibold backdrop-blur-md bg-slate-950/55 text-white ring-1 ring-white/20 shadow-xs inline-flex items-center gap-1.5">
                  <span :class="continueCourseData.progress === 100 ? 'bg-emerald-400 shadow-[0_0_8px_#34d399]' : 'bg-[#a78bfa] shadow-[0_0_8px_#a78bfa]'" class="w-1.5 h-1.5 rounded-full"></span>
                  {{ continueCourseData.progress === 100 ? (currentLang === 'km' ? 'បានបញ្ចប់' : 'Completed') : (currentLang === 'km' ? 'កំពុងសិក្សា' : 'In Progress') }}
                </span>

                <!-- Center glowing glassmorphic circular play button with progress ring -->
                <span class="absolute inset-0 flex items-center justify-center pointer-events-none">
                  <span :style="thumbPlayStyle" class="relative w-14 h-14 flex items-center justify-center will-change-transform">
                    <svg class="absolute inset-0 w-full h-full -rotate-90 drop-shadow-[0_0_14px_rgba(139,92,246,0.6)]" viewBox="0 0 56 56" aria-hidden="true">
                      <circle cx="28" cy="28" r="24" fill="rgba(15,23,42,0.35)" stroke="rgba(255,255,255,0.28)" stroke-width="2" />
                      <circle
                        cx="28"
                        cy="28"
                        r="24"
                        fill="none"
                        :stroke="continueCourseData.progress === 100 ? '#34d399' : '#22d3ee'"
                        stroke-width="2.5"
                        stroke-linecap="round"
                        :stroke-dasharray="PLAY_RING_C"
                        :stroke-dashoffset="PLAY_RING_C * (1 - Math.max(0, Math.min(100, Number(continueCourseData.progress) || 0)) / 100)"
                        class="transition-[stroke-dashoffset] duration-700 ease-out"
                      />
                    </svg>
                    <span class="relative w-11 h-11 rounded-full bg-white/20 backdrop-blur-md ring-1 ring-white/45 text-white shadow-[0_0_24px_rgba(139,92,246,0.6)] flex items-center justify-center group-hover:bg-[#7c3aed] group-hover:ring-white/60 transition-colors duration-200">
                      <Play class="w-4 h-4 fill-current ml-0.5" />
                    </span>
                  </span>
                </span>

                <!-- Bottom-left lesson stack badge + Bottom-right percentage badge -->
                <div class="absolute inset-x-3 bottom-3 flex items-center justify-between gap-2 pointer-events-none">
                  <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-950/60 backdrop-blur-md ring-1 ring-white/15 text-[11px] font-semibold text-white">
                    <Layers class="w-3.5 h-3.5 text-white/85" />
                    <span class="font-inter tabular-nums">{{ continueCourseData.lessons_done || 0 }}/{{ continueCourseData.lessons_total || 0 }}</span>
                    {{ currentLang === 'km' ? 'មេរៀន' : 'lessons' }}
                  </span>
                  <span class="px-2 py-1 rounded-full bg-slate-950/60 backdrop-blur-md ring-1 ring-white/15 text-[11px] font-bold font-inter tabular-nums text-white">
                    {{ continueCourseData.progress }}%
                  </span>
                </div>
              </Link>

              <!-- Right section -->
              <div class="flex-1 min-w-0 flex flex-col justify-between gap-3.5">
                <div>
                  <!-- Small purple pill tag -->
                  <span class="inline-flex items-center h-6 px-2.5 rounded-full bg-violet-100 text-violet-700 dark:bg-violet-500/20 dark:text-violet-300 dark:ring-1 dark:ring-violet-400/30 text-[11px] font-semibold max-w-full truncate">
                    {{ currentLang === 'km' ? (continueCourseData.major_kh || continueCourseData.major_name || continueCourseData.chapter_kh || continueCourseData.chapter) : (continueCourseData.major_name || continueCourseData.chapter) }}
                  </span>
                  <h4 class="mt-2 text-lg font-bold text-slate-900 dark:text-white leading-snug line-clamp-2">
                    <Link :href="continueCourseData.href" class="hover:text-[#7045F5] dark:hover:text-violet-300 transition-colors">
                      {{ currentLang === 'km' ? (continueCourseData.title_kh || continueCourseData.title) : continueCourseData.title }}
                    </Link>
                  </h4>
                  <p class="mt-1.5 flex items-center gap-2 text-xs text-slate-500 dark:text-slate-300/80 min-w-0">
                    <span class="w-5 h-5 rounded-full bg-gradient-to-br from-violet-500/25 to-cyan-500/25 ring-1 ring-slate-200 dark:ring-white/15 text-violet-700 dark:text-violet-200 flex items-center justify-center shrink-0">
                      <UserRound class="w-3 h-3" />
                    </span>
                    <span class="truncate">{{ currentLang === 'km' ? 'គ្រូបង្រៀន: ' : 'Instructor: ' }}{{ currentLang === 'km' ? (continueCourseData.teacher_kh || continueCourseData.teacher) : continueCourseData.teacher }}</span>
                  </p>
                </div>

                <!-- Next lesson frosted glass inner container -->
                <Link :href="continueCourseData.href" class="group/next flex items-center gap-3 p-3 rounded-xl bg-slate-50/90 dark:bg-white/[0.05] dark:backdrop-blur-md border border-slate-200/80 dark:border-white/[0.1] hover:border-violet-400/50 dark:hover:bg-white/[0.08] transition-colors">
                  <span class="w-9 h-9 rounded-lg bg-gradient-to-br from-[#7c3aed] to-[#6d28d9] text-white shadow-[0_0_14px_rgba(124,58,237,0.4)] flex items-center justify-center shrink-0">
                    <Play class="w-4 h-4 fill-current ml-0.5" />
                  </span>
                  <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-semibold text-[#7045F5] dark:text-violet-300">{{ currentLang === 'km' ? 'មេរៀនបន្ទាប់' : 'Up next' }}</p>
                    <p class="text-[13px] font-semibold text-slate-800 dark:text-white truncate">
                      {{ currentLang === 'km' ? (continueCourseData.lastLesson_kh || continueCourseData.lastLesson) : continueCourseData.lastLesson }}
                    </p>
                  </div>
                  <span v-if="continueCourseData.timeLeft" class="hidden sm:inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 dark:text-slate-300 font-inter tabular-nums shrink-0">
                    <CheckCircle2 v-if="continueCourseData.timeLeft === 'Completed'" class="w-3.5 h-3.5 text-emerald-500" />
                    <Clock v-else class="w-3.5 h-3.5 text-slate-400" />
                    {{ continueCourseData.timeLeft === 'Completed' ? (currentLang === 'km' ? 'បានបញ្ចប់' : 'Completed') : continueCourseData.timeLeft }}
                  </span>
                </Link>

                <!-- Glowing violet-to-cyan gradient progress bar -->
                <div>
                  <div class="flex items-center justify-between text-xs font-semibold">
                    <span class="text-slate-600 dark:text-slate-300">{{ currentLang === 'km' ? 'វឌ្ឍនភាពសិក្សា' : 'Course progress' }}</span>
                    <span class="font-inter tabular-nums" :class="continueCourseData.progress === 100 ? 'text-emerald-600 dark:text-emerald-400' : 'text-[#7045F5] dark:text-cyan-300'">{{ continueCourseData.progress }}%</span>
                  </div>
                  <div class="mt-2 h-2 rounded-full bg-slate-100 dark:bg-white/[0.1] overflow-hidden">
                    <div
                      class="h-full rounded-full transition-all duration-700"
                      :class="continueCourseData.progress === 100
                        ? 'bg-gradient-to-r from-emerald-500 to-teal-400 shadow-[0_0_12px_rgba(52,211,153,0.5)]'
                        : 'bg-gradient-to-r from-[#7c3aed] via-[#8b5cf6] to-[#22d3ee] shadow-[0_0_12px_rgba(34,211,238,0.45)]'"
                      :style="{ width: continueCourseData.progress + '%' }"
                    ></div>
                  </div>
                </div>

                <!-- Bottom row: last accessed + glowing purple CTA button -->
                <div class="flex flex-wrap items-center justify-between gap-3 pt-0.5">
                  <span class="inline-flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-300/75">
                    <Clock class="w-3.5 h-3.5 text-slate-400" />
                    {{ currentLang === 'km' ? 'ចូលរៀនចុងក្រោយ: ' : 'Last accessed: ' }}{{ currentLang === 'km' ? (continueCourseData.last_accessed_km || continueCourseData.last_accessed || 'ថ្មីៗនេះ') : (continueCourseData.last_accessed || 'Recently') }}
                  </span>
                  <Link :href="continueCourseData.href" class="inline-flex items-center gap-2 h-10 px-4 rounded-xl bg-gradient-to-r from-[#7045F5] to-[#7c3aed] hover:from-[#6336eb] hover:to-[#6d28d9] text-white text-[13px] font-semibold shadow-[0_8px_20px_-6px_rgba(112,69,245,0.65)] hover:shadow-[0_12px_24px_-6px_rgba(124,58,237,0.8)] ring-1 ring-inset ring-white/20 active:scale-[0.98] transition-all whitespace-nowrap">
                    <Play class="w-3.5 h-3.5 fill-current" />
                    {{ continueCourseData.progress === 100 ? (currentLang === 'km' ? 'ពិនិត្យវគ្គសិក្សា' : 'Review course') : (currentLang === 'km' ? 'បន្តការសិក្សា' : 'Continue learning') }}
                  </Link>
                </div>
              </div>
            </div>

            <div v-else class="flex-1 flex flex-col items-center justify-center text-center py-8">
              <span class="w-12 h-12 rounded-xl bg-violet-50 text-violet-600 dark:bg-violet-500/15 dark:text-violet-300 flex items-center justify-center">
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
          </div>
        </section>

        <TodaysGoalWidget
          @progress="onGoalsProgress"
          :initial-goals="props.todayGoals"
          :user-id="user?.id"
          :current-lang="currentLang"
          :is-loading="loading && loadingStep === 'skeleton'"
        />
      </div>

      <!-- ROW 3: study chart, course progress, study time split -->
      <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">
        <!-- Study performance (line chart) -->
        <DashCard
          :title="currentLang === 'km' ? 'សកម្មភាពសិក្សា' : 'Study Performance'"
          :subtitle="currentLang === 'km' ? 'ពេលវេលាសិក្សាប្រចាំថ្ងៃ' : 'Daily study time'"
          icon-src="/images/dashboard/analytics-flaticon.svg"
          :badge="currentLang === 'km' ? '៧ ថ្ងៃចុងក្រោយ' : 'Last 7 days'"
          href="/student/progress/learning-time"
        >
          <template v-if="studyChart">
            <div class="flex items-end justify-between gap-2">
              <div class="min-w-0">
                <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                  {{ hoveredDayIdx !== null && studySeries[hoveredDayIdx]
                    ? (currentLang === 'km' ? (studySeries[hoveredDayIdx].label_km || studySeries[hoveredDayIdx].label) : studySeries[hoveredDayIdx].label)
                    : (currentLang === 'km' ? 'សរុប ៧ ថ្ងៃ' : '7-day total') }}
                </p>
                <p class="text-lg font-bold font-inter text-slate-900 dark:text-white tabular-nums leading-tight">
                  {{ hoveredDayIdx !== null && studySeries[hoveredDayIdx] ? studySeries[hoveredDayIdx].formatted : (props.studyTimeBreakdown?.total || '0h 0m') }}
                </p>
              </div>
              <span class="inline-flex items-center gap-1.5 h-6 px-2 rounded-full bg-violet-50 dark:bg-violet-500/10 text-[11px] font-semibold text-violet-700 dark:text-violet-300 shrink-0">
                <span class="w-2 h-2 rounded-full bg-[#7045F5]"></span>
                {{ currentLang === 'km' ? 'ម៉ោងសិក្សា' : 'Study time' }}
              </span>
            </div>

            <!-- The chart grows with the card (e.g. when Course Progress beside it is taller on tablets),
                 capped so it never gets oversized. The y-axis column stops above the x labels so its
                 ticks stay level with the grid lines. -->
            <div class="mt-4 flex-1 flex gap-2 max-h-[22rem]">
              <!-- y-axis labels -->
              <div class="relative w-10 min-h-48 mb-[1.875rem] shrink-0 text-[10px] text-slate-400 dark:text-slate-500 font-inter tabular-nums" aria-hidden="true">
                <span v-for="t in studyChart.ticks" :key="t.y" class="absolute right-0 -translate-y-1/2 whitespace-nowrap" :style="{ top: t.y + '%' }">{{ t.label }}</span>
              </div>
              <div class="flex-1 min-w-0 flex flex-col">
                <div class="relative flex-1 min-h-48">
                  <div
                    v-for="t in studyChart.ticks"
                    :key="'g' + t.y"
                    class="absolute inset-x-0 border-t"
                    :class="t.y === 100 ? 'border-slate-200 dark:border-white/10' : 'border-dashed border-slate-100 dark:border-white/[0.06]'"
                    :style="{ top: t.y + '%' }"
                    aria-hidden="true"
                  ></div>
                  <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="absolute inset-0 w-full h-full overflow-visible" aria-hidden="true">
                    <path :d="studyChart.area" fill="#7045F5" fill-opacity="0.1" />
                    <path :d="studyChart.line" fill="none" stroke="#7045F5" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
                  </svg>
                  <div
                    v-if="hoveredDayIdx !== null && studyChart.points[hoveredDayIdx]"
                    class="absolute top-0 bottom-0 w-px bg-[#7045F5]/30 pointer-events-none"
                    :style="{ left: studyChart.points[hoveredDayIdx].x + '%' }"
                  ></div>
                  <span
                    v-for="(pt, idx) in studyChart.points"
                    :key="'p' + idx"
                    class="absolute w-2.5 h-2.5 -ml-[5px] -mt-[5px] rounded-full border-2 border-[#7045F5] pointer-events-none transition-transform"
                    :class="hoveredDayIdx === idx ? 'bg-[#7045F5] dark:bg-[#8b6cf7] scale-125' : 'bg-white dark:bg-[#1e293b]'"
                    :style="{ left: pt.x + '%', top: pt.y + '%' }"
                  ></span>
                  <div
                    v-for="(pt, idx) in studyChart.points"
                    :key="'h' + idx"
                    class="absolute top-0 bottom-0 cursor-pointer outline-none"
                    :style="{ left: Math.max(0, pt.x - studyChart.stepX / 2) + '%', width: (Math.min(100, pt.x + studyChart.stepX / 2) - Math.max(0, pt.x - studyChart.stepX / 2)) + '%' }"
                    tabindex="0"
                    :aria-label="`${currentLang === 'km' ? (pt.label_km || pt.label) : pt.label}: ${pt.formatted}`"
                    @mouseenter="hoveredDayIdx = idx"
                    @mouseleave="hoveredDayIdx = null"
                    @focus="hoveredDayIdx = idx"
                    @blur="hoveredDayIdx = null"
                  ></div>
                </div>
                <div class="relative h-6 mt-1.5 shrink-0" aria-hidden="true">
                  <span
                    v-for="(pt, idx) in studyChart.points"
                    :key="'x' + idx"
                    class="absolute top-0 -translate-x-1/2 text-[10.5px] font-medium whitespace-nowrap"
                    :class="hoveredDayIdx === idx ? 'text-[#7045F5] dark:text-purple-300' : 'text-slate-400 dark:text-slate-500'"
                    :style="{ left: pt.x + '%' }"
                  >{{ currentLang === 'km' ? (pt.label_km || pt.label) : pt.label }}</span>
                </div>
              </div>
            </div>
          </template>
          <div v-else class="flex-1 flex items-center justify-center text-center text-xs text-slate-500 dark:text-slate-400 py-10">
            {{ currentLang === 'km' ? 'មិនទាន់មានទិន្នន័យសិក្សា ៧ ថ្ងៃចុងក្រោយ។' : 'No study data for the last 7 days yet.' }}
          </div>
        </DashCard>

        <!-- Course progress (ranked list) -->
        <DashCard
          :title="currentLang === 'km' ? 'វឌ្ឍនភាពវគ្គសិក្សា' : 'Course Progress'"
          :subtitle="currentLang === 'km' ? 'វគ្គសិក្សាដែលអ្នកបានចុះឈ្មោះ' : 'Your enrolled courses'"
          icon-src="/images/dashboard/courses-flaticon.svg"
          :badge="currentLang === 'km' ? `${totalCoursesCount} វគ្គ` : `${totalCoursesCount} courses`"
          href="/student/my-courses/enrolled"
        >
          <ul v-if="courseProgressList.length" class="space-y-3.5">
            <li v-for="course in courseProgressList" :key="course.id">
              <Link :href="course.continue_url || course.href" class="group block">
                <div class="flex items-center justify-between gap-3">
                  <div class="min-w-0">
                    <p class="text-[13px] font-semibold text-slate-800 dark:text-slate-100 truncate group-hover:text-[#7045F5] dark:group-hover:text-purple-300 transition-colors">
                      {{ currentLang === 'km' ? (course.title_kh || course.title) : course.title }}
                    </p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                      <span class="font-inter tabular-nums">{{ course.lessons_done ?? 0 }}/{{ course.lessons_total ?? 0 }}</span>
                      {{ currentLang === 'km' ? 'មេរៀន' : 'lessons' }} · {{ currentLang === 'km' ? (course.teacher_kh || course.teacher) : course.teacher }}
                    </p>
                  </div>
                  <span class="text-[13px] font-bold font-inter tabular-nums shrink-0" :class="course.progress === 100 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-800 dark:text-slate-100'">{{ course.progress }}%</span>
                </div>
                <div class="mt-1.5 h-1.5 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                  <div class="h-full rounded-full transition-all duration-700" :class="course.progress === 100 ? 'bg-emerald-500' : 'bg-[#7045F5]'" :style="{ width: course.progress + '%' }"></div>
                </div>
              </Link>
            </li>
          </ul>
          <div v-else class="flex-1 flex items-center justify-center text-center text-xs text-slate-500 dark:text-slate-400 py-10">
            {{ currentLang === 'km' ? 'មិនទាន់បានចុះឈ្មោះវគ្គសិក្សាទេ។' : 'No enrolled courses yet.' }}
          </div>
          <div class="mt-auto pt-4">
            <div class="flex items-center justify-between pt-3 border-t border-slate-100 dark:border-white/5 text-[13px]">
              <span class="text-slate-500 dark:text-slate-400">{{ currentLang === 'km' ? 'វឌ្ឍនភាពមធ្យម' : 'Average progress' }}</span>
              <span class="font-bold font-inter text-slate-900 dark:text-white tabular-nums">{{ avgCourseProgress }}%</span>
            </div>
          </div>
        </DashCard>

        <!-- Study time split (donut) -->
        <DashCard
          class="md:col-span-2 xl:col-span-1"
          :title="currentLang === 'km' ? 'ការបែងចែកពេលសិក្សា' : 'Study Time Split'"
          :subtitle="currentLang === 'km' ? 'មេរៀន Quiz និងការអនុវត្ត' : 'Lessons, quizzes and practice'"
          icon-src="/images/dashboard/performance-flaticon.svg"
          href="/student/progress/overview"
        >
          <div class="flex-1 flex flex-col sm:flex-row xl:flex-col 2xl:flex-row items-center justify-center gap-5 sm:gap-10 xl:gap-5 2xl:gap-6">
            <div class="relative w-36 h-36 shrink-0" role="img" :aria-label="currentLang === 'km' ? 'ការបែងចែកពេលសិក្សា' : 'Study time split'">
              <svg viewBox="0 0 100 100" class="w-full h-full -rotate-90" aria-hidden="true">
                <circle cx="50" cy="50" r="40" fill="none" stroke-width="14" class="stroke-slate-100 dark:stroke-white/10" />
                <template v-for="seg in breakdownSegments" :key="seg.key">
                  <circle
                    v-if="seg.pct > 0"
                    cx="50"
                    cy="50"
                    r="40"
                    fill="none"
                    :stroke="seg.color"
                    stroke-width="14"
                    :stroke-dasharray="seg.dash"
                    :stroke-dashoffset="seg.offset"
                  />
                </template>
              </svg>
              <div class="absolute inset-0 flex flex-col items-center justify-center">
                <span class="text-base font-bold font-inter text-slate-900 dark:text-white tabular-nums">{{ props.studyTimeBreakdown?.total || '0h 0m' }}</span>
                <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ currentLang === 'km' ? 'សរុប' : 'Total' }}</span>
              </div>
            </div>
            <ul class="w-full sm:max-w-sm xl:max-w-none space-y-2.5">
              <li v-for="seg in breakdownSegments" :key="seg.key" class="flex items-center gap-2.5 text-[13px]">
                <span :class="['w-2.5 h-2.5 rounded-sm shrink-0', seg.dot]"></span>
                <span class="flex-1 min-w-0 truncate font-medium text-slate-700 dark:text-slate-200">
                  {{ seg.label }} <span class="font-inter font-semibold tabular-nums">({{ seg.pct }}%)</span>
                </span>
                <span class="font-inter text-xs text-slate-500 dark:text-slate-400 tabular-nums whitespace-nowrap">{{ seg.time }}</span>
              </li>
            </ul>
          </div>
          <div class="mt-auto pt-4">
            <p class="flex items-center gap-1.5 pt-3 border-t border-slate-100 dark:border-white/5 text-xs font-semibold" :class="topBreakdown ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400'">
              <Trophy class="w-3.5 h-3.5 shrink-0" />
              <template v-if="topBreakdown">{{ currentLang === 'km' ? 'ចំណាយពេលច្រើនបំផុត:' : 'Most time on:' }} {{ topBreakdown.label }}</template>
              <template v-else>{{ currentLang === 'km' ? 'មិនទាន់មានពេលសិក្សាកត់ត្រា' : 'No study time recorded yet' }}</template>
            </p>
          </div>
        </DashCard>
      </div>

      <!-- ROW 4: recent activity, upcoming, quick actions -->
      <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">
        <!-- Recent activity -->
        <DashCard
          :title="currentLang === 'km' ? 'សកម្មភាពថ្មីៗ' : 'Recent Activity'"
          :subtitle="currentLang === 'km' ? 'មេរៀន និង Quiz ចុងក្រោយ' : 'Latest lessons and quizzes'"
          icon-src="/images/nav/progress.svg"
          href="/student/progress/learning-time"
          body-class="pt-2"
        >
          <ul v-if="allRecentActivities.length" class="divide-y divide-slate-100 dark:divide-white/5">
            <li v-for="act in allRecentActivities.slice(0, 5)" :key="act.id">
              <Link :href="act.href" class="group flex items-center gap-3 py-2.5">
                <span :class="['w-9 h-9 rounded-lg flex items-center justify-center shrink-0', itemTone(act.type).tile]">
                  <component :is="itemTone(act.type).icon" class="w-4 h-4" aria-hidden="true" />
                </span>
                <div class="flex-1 min-w-0">
                  <p class="text-[13px] font-semibold text-slate-800 dark:text-slate-100 truncate group-hover:text-[#7045F5] dark:group-hover:text-purple-300 transition-colors">{{ act.cleanTitle }}</p>
                  <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                    {{ currentLang === 'km' ? (act.course_km || act.course) : act.course }} · {{ currentLang === 'km' ? (act.time_km || act.time) : act.time }}
                  </p>
                </div>
                <span
                  class="text-[13px] font-bold font-inter tabular-nums shrink-0"
                  :class="act.type === 'quiz' ? 'text-amber-600 dark:text-amber-400' : act.type === 'assignment' ? 'text-sky-600 dark:text-sky-400' : act.progress >= 100 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-700 dark:text-slate-200'"
                >
                  <template v-if="act.type === 'quiz'">{{ act.score || (act.progress + '%') }}</template>
                  <span v-else-if="act.type === 'assignment'" class="font-khmer text-xs">{{ currentLang === 'km' ? (act.status_km || 'បានប្រគល់') : (act.status || 'Submitted') }}</span>
                  <template v-else>{{ act.progress }}%</template>
                </span>
              </Link>
            </li>
          </ul>
          <div v-else class="flex-1 flex items-center justify-center text-center text-xs text-slate-500 dark:text-slate-400 py-10">
            {{ currentLang === 'km' ? 'មិនទាន់មានសកម្មភាពថ្មីៗនៅឡើយទេ។' : 'No recent learning activity yet.' }}
          </div>
          <div class="mt-auto pt-3">
            <Link href="/student/progress/learning-time" prefetch cache-for="30s" class="group flex items-center justify-between pt-3 border-t border-slate-100 dark:border-white/5 text-[13px] font-semibold text-slate-600 dark:text-slate-300 hover:text-[#7045F5] dark:hover:text-purple-300 transition-colors">
              {{ currentLang === 'km' ? 'មើលប្រវត្តិសិក្សាទាំងអស់' : 'View full study history' }}
              <ArrowRight class="w-4 h-4 transition-transform group-hover:translate-x-0.5" />
            </Link>
          </div>
        </DashCard>

        <!-- Upcoming deadlines (ranked list) -->
        <DashCard
          :title="currentLang === 'km' ? 'សកម្មភាពជិតមកដល់' : 'Upcoming'"
          :subtitle="currentLang === 'km' ? 'Quiz និងកិច្ចការខាងមុខ' : 'Quizzes and assignments due'"
          icon-src="/images/nav/calendar.svg"
          href="/student/calendar"
          body-class="pt-2"
        >
          <ol v-if="upcomingEvents.length" class="divide-y divide-slate-100 dark:divide-white/5">
            <li v-for="(item, idx) in upcomingEvents.slice(0, 5)" :key="item.id">
              <Link :href="item.href" class="group flex items-center gap-3 py-2.5">
                <span class="w-7 h-7 rounded-md bg-slate-100 dark:bg-white/5 text-slate-600 dark:text-slate-300 text-xs font-bold font-inter flex items-center justify-center shrink-0">{{ idx + 1 }}</span>
                <div class="flex-1 min-w-0">
                  <p class="text-[13px] font-semibold text-slate-800 dark:text-slate-100 truncate group-hover:text-[#7045F5] dark:group-hover:text-purple-300 transition-colors">
                    {{ currentLang === 'km' ? (item.title_km || item.title) : item.title }}
                  </p>
                  <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                    {{ itemTypeLabel(item.type) }} · {{ currentLang === 'km' ? (item.course_km || item.course) : item.course }}
                  </p>
                </div>
                <div class="text-right shrink-0">
                  <p class="text-xs font-bold whitespace-nowrap" :class="item.status === 'urgent' ? 'text-rose-600 dark:text-rose-400' : item.status === 'due_soon' ? 'text-amber-600 dark:text-amber-400' : 'text-slate-700 dark:text-slate-200'">
                    {{ currentLang === 'km' ? (item.date_km || item.date || 'ខាងមុខ') : (item.date || 'Upcoming') }}
                  </p>
                  <p v-if="item.time || item.time_km" class="text-[11px] text-slate-400 dark:text-slate-500 whitespace-nowrap">
                    {{ currentLang === 'km' ? (item.time_km || item.time) : item.time }}
                  </p>
                </div>
              </Link>
            </li>
          </ol>
          <div v-else class="flex-1 flex items-center justify-center text-center text-xs text-slate-500 dark:text-slate-400 py-10">
            {{ currentLang === 'km' ? 'គ្មានកាលវិភាគ Quiz ឬកិច្ចការខាងមុខទេ។' : 'No upcoming quizzes or assignments scheduled.' }}
          </div>
          <div class="mt-auto pt-3">
            <Link href="/student/calendar" prefetch cache-for="30s" class="group flex items-center justify-between pt-3 border-t border-slate-100 dark:border-white/5 text-[13px] font-semibold text-slate-600 dark:text-slate-300 hover:text-[#7045F5] dark:hover:text-purple-300 transition-colors">
              {{ currentLang === 'km' ? 'មើលប្រតិទិនទាំងអស់' : 'Open full calendar' }}
              <ArrowRight class="w-4 h-4 transition-transform group-hover:translate-x-0.5" />
            </Link>
          </div>
        </DashCard>

        <!-- Quick actions -->
        <DashCard
          class="md:col-span-2 xl:col-span-1"
          :title="currentLang === 'km' ? 'សកម្មភាពរហ័ស' : 'Quick Actions'"
          :subtitle="currentLang === 'km' ? 'ផ្លូវកាត់ទៅកាន់ទំព័រសំខាន់ៗ' : 'Shortcuts to common pages'"
          icon-src="/images/dashboard/lightning-flaticon.svg"
        >
          <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-1 gap-2">
            <Link
              v-for="qa in quickActionsList"
              :key="qa.href + qa.label"
              :href="qa.href"
              :prefetch="canPrefetch(qa.href)"
              cache-for="30s"
              class="group flex items-center gap-3 px-3 py-2 rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-slate-50/50 dark:bg-white/[0.02] hover:bg-white dark:hover:bg-white/[0.06] hover:border-slate-300 dark:hover:border-white/[0.15] hover:shadow-[0_4px_12px_-6px_rgba(15,23,42,0.12)] transition-all duration-150"
            >
              <img
                :src="qa.iconSrc"
                alt=""
                loading="lazy"
                decoding="async"
                class="w-6 h-6 object-contain shrink-0 transition-transform duration-150 group-hover:scale-105"
                aria-hidden="true"
              />
              <span class="flex-1 min-w-0 text-[13px] font-semibold text-slate-700 dark:text-slate-200 truncate">{{ qa.label }}</span>
              <ChevronRight class="w-4 h-4 text-slate-300 dark:text-slate-500 group-hover:text-slate-600 dark:group-hover:text-slate-200 group-hover:translate-x-0.5 transition-all shrink-0" />
            </Link>
          </div>
        </DashCard>
      </div>

      <!-- ROW 5: AI recommendations + AI tutor -->
      <DashCard
        :title="currentLang === 'km' ? 'ការណែនាំពី AI' : 'AI Recommendations'"
        :subtitle="currentLang === 'km' ? 'ផ្អែកលើវឌ្ឍនភាពសិក្សារបស់អ្នក' : 'Based on your learning progress'"
        icon-src="/images/nav/ai.svg"
      >
        <template #actions>
          <button
            @click="toggleAiTutor"
            type="button"
            :aria-expanded="isAiChatExpanded"
            class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg bg-[#7045F5] hover:bg-[#5b32e6] text-white text-xs font-semibold transition-colors cursor-pointer"
          >
            <Bot class="w-3.5 h-3.5" />
            <span class="hidden sm:inline">{{ currentLang === 'km' ? 'សួរ AI Tutor' : 'Ask AI Tutor' }}</span>
          </button>
          <Link
            href="/student/ai-tutor/chat"
            :title="currentLang === 'km' ? 'បើកទំព័រ AI Tutor ពេញលេញ' : 'Open full AI Tutor'"
            :aria-label="currentLang === 'km' ? 'បើកទំព័រ AI Tutor ពេញលេញ' : 'Open full AI Tutor'"
            class="w-7 h-7 rounded-md inline-flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-100 dark:hover:bg-white/5 dark:hover:text-slate-200 transition-colors"
          >
            <ArrowUpRight class="w-4 h-4" />
          </Link>
        </template>

        <!-- An odd last card spans both tablet columns instead of sitting alone at half width. -->
        <div v-if="aiRecommendationsList.length" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
          <div
            v-for="(rec, recIdx) in aiRecommendationsList"
            :key="rec.id"
            class="flex flex-col p-4 rounded-xl border bg-slate-50/80 border-slate-200/75 dark:bg-white/[0.03] dark:border-white/[0.08] hover:border-slate-300 dark:hover:border-white/15 transition-colors"
            :class="[
              recIdx === aiRecommendationsList.length - 1 && aiRecommendationsList.length % 2 === 1 ? 'md:col-span-2 xl:col-span-1' : '',
            ]"
          >
            <span
              class="self-start h-6 px-2.5 rounded-full text-[11px] font-semibold inline-flex items-center gap-1.5 bg-white dark:bg-white/[0.07] text-slate-600 dark:text-slate-300 border border-slate-200/80 dark:border-white/[0.08]"
            >
              <BookOpen v-if="rec.type === 'next_lesson'" class="w-3 h-3 shrink-0" />
              <Target v-else-if="rec.type === 'weak_topic'" class="w-3 h-3 shrink-0" />
              <FileText v-else class="w-3 h-3 shrink-0" />
              {{ currentLang === 'km' ? (rec.badge_km || rec.badge) : rec.badge }}
            </span>
            <h4 class="mt-2 text-[13px] font-bold text-slate-900 dark:text-white leading-snug">
              {{ currentLang === 'km' ? (rec.title_km || rec.title) : rec.title }}
            </h4>
            <p class="mt-1 text-xs text-slate-600 dark:text-slate-300 leading-relaxed line-clamp-3">
              {{ currentLang === 'km' ? (rec.desc_km || rec.desc) : rec.desc }}
            </p>
            <div class="mt-auto pt-3 flex justify-end">
              <Link
                :href="rec.actionHref || '/student/my-courses/current'"
                class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg text-xs font-semibold transition-colors"
                :class="rec.type === 'next_lesson'
                  ? 'bg-[#7045F5] hover:bg-[#5b32e6] text-white'
                  : 'bg-white dark:bg-white/[0.04] border border-slate-200 dark:border-white/10 text-slate-700 dark:text-slate-200 hover:border-[#7045F5] dark:hover:border-purple-400/50 hover:text-[#7045F5] dark:hover:text-purple-300'"
              >
                {{ currentLang === 'km' ? (rec.actionLabel_km || rec.actionLabel) : rec.actionLabel }}
                <ArrowRight class="w-3.5 h-3.5 shrink-0" />
              </Link>
            </div>
          </div>
        </div>
        <p v-else class="text-xs text-slate-500 dark:text-slate-400">
          {{ currentLang === 'km' ? 'មិនទាន់មានការណែនាំនៅឡើយទេ។ សូមសួរ AI Tutor ដើម្បីចាប់ផ្តើម។' : 'No recommendations yet. Ask the AI Tutor to get started.' }}
        </p>

        <!-- Inline AI tutor chat -->
        <div v-if="isAiChatExpanded" class="mt-4 pt-4 border-t border-slate-100 dark:border-white/5 space-y-3 max-w-3xl">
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
  .student-dashboard :deep(*) {
    transition-duration: 0.01ms !important;
    animation-duration: 0.01ms !important;
    animation-iteration-count: 1 !important;
  }
}
</style>
