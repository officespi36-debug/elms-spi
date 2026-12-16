<script setup lang="ts">
import { ref, computed, onMounted, watch, nextTick } from 'vue'
import { Link, usePage, router } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import TodaysGoalWidget from '@/Components/Student/TodaysGoalWidget.vue'
import WelcomeBanner from '@/Components/Student/WelcomeBanner.vue'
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
  Calendar,
  CalendarDays,
  HelpCircle,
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
  CircleDashed,
  RefreshCw,
  Trophy,
  Star,
  Flame,
  Award,
  Check,
  RotateCcw,
  TrendingUp,
  PlayCircle,
  BadgeCheck,
  Timer,
  Activity,
  Lock,
  UserRound,
  GraduationCap,
} from 'lucide-vue-next'

const props = defineProps<{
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
})

watch(() => props.stats, (newStats) => {
  if (newStats) {
    liveStats.value = newStats
  }
}, { deep: true })

// 4 OFFICIAL STAT CARDS: Enrolled Courses, In Progress, Completed, Total Study Time
// KPI panel: one Lucide icon and accent per statistic (icon and bar only; numbers stay neutral).
const STAT_TONES: Record<string, { tile: string; bar: string }> = {
  enrolled: {
    tile: 'bg-violet-50 text-violet-600 ring-violet-100 dark:bg-violet-500/10 dark:text-violet-300 dark:ring-violet-500/20',
    bar: 'bg-violet-500',
  },
  in_progress: {
    tile: 'bg-blue-50 text-blue-600 ring-blue-100 dark:bg-blue-500/10 dark:text-blue-300 dark:ring-blue-500/20',
    bar: 'bg-gradient-to-r from-blue-500 to-sky-400',
  },
  completed: {
    tile: 'bg-emerald-50 text-emerald-600 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20',
    bar: 'bg-gradient-to-r from-emerald-500 to-teal-400',
  },
  study_time: {
    tile: 'bg-amber-50 text-amber-600 ring-amber-100 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/20',
    bar: 'bg-amber-500',
  },
}

// Shortcut buttons shown inside the welcome hero.
const quickActions = computed(() => {
  const km = currentLang.value === 'km'
  return [
    { href: '/student/browse', icon: Search, label: km ? 'ស្វែងរកវគ្គសិក្សា' : 'Browse Courses' },
    { href: '/student/quizzes/practice', icon: ClipboardCheck, label: km ? 'អនុវត្ត Quiz' : 'Practice Quiz' },
    { href: '/student/content', icon: FileText, label: km ? 'ឯកសារមេរៀន' : 'Materials' },
    { href: '/student/ai-tutor/chat', icon: Bot, label: 'AI Tutor 24/7' },
  ]
})

// Enrolled courses split into in progress / completed / not started, for the stacked bar.
const enrolledMix = computed(() => {
  const s: any = liveStats.value || props.stats || {}
  const enrolled = Number(s.enrolledCount) || 0
  const inProgress = Number(s.inProgressCount) || 0
  const completed = Number(s.completedCount) || 0
  if (enrolled <= 0) return { inProgress: 0, completed: 0, rest: 100, notStarted: 0 }
  const ip = Math.min(100, (inProgress / enrolled) * 100)
  const c = Math.min(100 - ip, (completed / enrolled) * 100)
  return {
    inProgress: ip,
    completed: c,
    rest: Math.max(0, 100 - ip - c),
    notStarted: Math.max(0, enrolled - inProgress - completed),
  }
})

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

// Average quiz score as 0-100 for the score ring (null when there are no attempts).
const quizAvgPct = computed<number | null>(() => {
  const n = Number(props.quizPerformance?.averageScoreNum)
  if (props.quizPerformance?.averageScoreNum == null || !Number.isFinite(n)) return null
  return Math.max(0, Math.min(100, Math.round(n)))
})
const QUIZ_RING_C = 2 * Math.PI * 42
const STAT_ICONS: Record<string, any> = {
  enrolled: BookOpen,
  in_progress: PlayCircle,
  completed: BadgeCheck,
  study_time: Timer,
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

// Default filter tab (preserve user choice across refreshes)
const selectedCourseFilter = ref<'in_progress' | 'completed' | 'all'>('all')
const hasManuallySelectedCourseFilter = ref(false)

const selectCourseFilter = (tab: 'in_progress' | 'completed' | 'all') => {
  hasManuallySelectedCourseFilter.value = true
  selectedCourseFilter.value = tab
}

watch(coursesToDisplay, (newCourses) => {
  if (hasManuallySelectedCourseFilter.value) return
  if (newCourses && newCourses.length > 0) {
    const hasInProg = newCourses.some(c => c.status === 'in_progress' || c.status === 'not_started')
    const hasComp = newCourses.some(c => c.status === 'completed')
    if (!hasInProg && hasComp) {
      selectedCourseFilter.value = 'completed'
    } else if (hasInProg) {
      selectedCourseFilter.value = 'in_progress'
    } else {
      selectedCourseFilter.value = 'all'
    }
  }
}, { immediate: true })

const courseFilters = computed(() => {
  const km = currentLang.value === 'km'
  return [
    { key: 'in_progress' as const, label: km ? 'កំពុងសិក្សា' : 'In Progress', count: inProgressCoursesCount.value },
    { key: 'completed' as const, label: km ? 'បានបញ្ចប់' : 'Completed', count: completedCoursesCount.value },
    { key: 'all' as const, label: km ? 'ទាំងអស់' : 'All', count: totalCoursesCount.value },
  ]
})

const filteredCourses = computed(() => {
  if (selectedCourseFilter.value === 'all') return coursesToDisplay.value
  if (selectedCourseFilter.value === 'completed') return coursesToDisplay.value.filter(c => c.status === 'completed')
  return coursesToDisplay.value.filter(c => c.status === 'in_progress' || c.status === 'not_started')
})

// AI Study Assistant
const isAiChatExpanded = ref(false)
const aiPromptInput = ref('')
const isAiTyping = ref(false)
const aiChatStreamRef = ref<HTMLElement | null>(null)
const aiMessages = ref<Array<{ role: 'ai' | 'user'; text: string; time?: string }>>([
  {
    role: 'ai',
    text: currentLang.value === 'km'
      ? 'សួស្តី ' + (user.value?.name || 'សិស្ស') + '! ខ្ញុំជា AI Tutor 24/7 របស់អ្នក។ តើអ្នកចង់ឱ្យខ្ញុំជួយពន្យល់ ឬរៀបចំផែនការរៀនអ្វីថ្ងៃនេះ?'
      : 'Hi ' + (user.value?.name || 'Student') + '! I am your 24/7 AI Academic Tutor. How can I assist with your course questions and study plan today?',
    time: currentLang.value === 'km' ? 'ឥឡូវនេះ' : 'Just now'
  }
])

const scrollAiChatToBottom = async () => {
  await nextTick()
  if (aiChatStreamRef.value) {
    aiChatStreamRef.value.scrollTop = aiChatStreamRef.value.scrollHeight
  }
}

const handleSendAiPrompt = async (promptText: string) => {
  const isKm = currentLang.value === 'km'
  aiMessages.value.push({ role: 'user', text: promptText, time: isKm ? 'ឥឡូវនេះ' : 'Now' })
  isAiTyping.value = true
  isAiChatExpanded.value = true
  scrollAiChatToBottom()

  const courseTitle = continueCourseData.value?.title || 'Saint Paul Institute Academic Courses'
  const majorName = continueCourseData.value?.chapter || 'General Academic Study'

  try {
    const csrfToken = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || ''
    const response = await fetch('/student/api/ai-tutor/chat', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: JSON.stringify({
        message: promptText,
        context_course: courseTitle,
        major: majorName
      })
    })

    if (response.ok) {
      const data = await response.json()
      if (data.reply) {
        aiMessages.value.push({
          role: 'ai',
          text: data.reply,
          time: isKm ? 'ឥឡូវនេះ' : 'Now'
        })
        isAiTyping.value = false
        scrollAiChatToBottom()
        return
      }
    }
  } catch (err) {
    console.warn('AI Tutor API fallback:', err)
  }

  // Academic Course-Aware Fallback
  setTimeout(() => {
    isAiTyping.value = false
    aiMessages.value.push({
      role: 'ai',
      text: isKm
        ? `សំណួរល្អណាស់អំពី "${promptText}" ក្នុងវគ្គ "${courseTitle}"! ខ្ញុំជា AI Tutor 24/7 របស់អ្នក រង់ចាំជួយពន្យល់គ្រប់ចំណុច។`
        : `Great question regarding "${promptText}" in "${courseTitle}"! As your 24/7 AI tutor, I am ready to guide you.`,
      time: isKm ? 'ឥឡូវនេះ' : 'Now'
    })
    scrollAiChatToBottom()
  }, 350)
}

const toggleAiTutor = () => {
  isAiChatExpanded.value = !isAiChatExpanded.value
}

const sendUserCustomAi = () => {
  if (!aiPromptInput.value.trim()) return
  const text = aiPromptInput.value.trim()
  aiPromptInput.value = ''
  handleSendAiPrompt(text)
}

const resetAiChat = () => {
  const isKm = currentLang.value === 'km'
  aiMessages.value = [
    {
      role: 'ai',
      text: isKm
        ? 'សួស្តី ' + (user.value?.name || 'សិស្ស') + '! ខ្ញុំជា AI Tutor 24/7 របស់អ្នក។ តើអ្នកចង់ឱ្យខ្ញុំជួយពន្យល់ ឬរៀបចំផែនការរៀនអ្វីថ្ងៃនេះ?'
        : 'Hi ' + (user.value?.name || 'Student') + '! I am your 24/7 AI Academic Tutor. How can I assist with your course questions and study plan today?',
      time: isKm ? 'ឥឡូវនេះ' : 'Just now',
    },
  ]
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
const maxSeriesSeconds = computed(() => {
  if (studySeries.value.length === 0) return 1
  return Math.max(60, ...studySeries.value.map(pt => Number(pt.seconds || 0)))
})

// Smooth 7-day sparkline for the study-time KPI (viewBox 100 x 32).
const studySparkline = computed(() => {
  const pts = studySeries.value
  if (pts.length < 2) return null
  const W = 100
  const H = 32
  const PAD = 3
  const max = Math.max(1, ...pts.map(p => Number(p.seconds) || 0))
  const c = pts.map((p, i) => [
    (i / (pts.length - 1)) * W,
    H - PAD - ((Number(p.seconds) || 0) / max) * (H - PAD * 2),
  ])
  const clampY = (y: number) => Math.min(H - 0.5, Math.max(0.5, y))
  let line = `M${c[0][0].toFixed(2)},${c[0][1].toFixed(2)}`
  for (let i = 0; i < c.length - 1; i++) {
    const p0 = c[i - 1] || c[i]
    const p1 = c[i]
    const p2 = c[i + 1]
    const p3 = c[i + 2] || p2
    const cp1x = p1[0] + (p2[0] - p0[0]) / 6
    const cp1y = clampY(p1[1] + (p2[1] - p0[1]) / 6)
    const cp2x = p2[0] - (p3[0] - p1[0]) / 6
    const cp2y = clampY(p2[1] - (p3[1] - p1[1]) / 6)
    line += ` C${cp1x.toFixed(2)},${cp1y.toFixed(2)} ${cp2x.toFixed(2)},${cp2y.toFixed(2)} ${p2[0].toFixed(2)},${p2[1].toFixed(2)}`
  }
  const last = c[c.length - 1]
  return { line, area: `${line} L${W},${H} L0,${H} Z`, lastX: last[0], lastY: last[1] }
})

// 4 Achievements Badges (100% DB-driven)
const achievementsList = computed(() => {
  const isKm = currentLang.value === 'km'
  const completedVal = props.stats?.completedCount ?? 0
  const achQuiz = props.achievements?.find(a => a.id === 'quiz_master')
  const achStreak = props.achievements?.find(a => a.id === 'streak')
  const achTop = props.achievements?.find(a => a.id === 'top_performer')

  const passedQuizzes = typeof achQuiz?.metric === 'number'
    ? achQuiz.metric
    : (props.quizPerformance?.attemptsCount ?? 0)
  const bestQuizScore = typeof achQuiz?.bestScore === 'number'
    ? achQuiz.bestScore
    : (props.quizPerformance?.averageScoreNum ?? 0)
  const quizMasterDisplay = bestQuizScore > 0
    ? `${bestQuizScore}%`
    : (passedQuizzes > 0 ? String(passedQuizzes) : '0')
  const quizMasterSub = passedQuizzes > 0
    ? (isKm ? `ជាប់ ${passedQuizzes} Quiz` : `${passedQuizzes} passed`)
    : (isKm ? 'មិនទាន់មានពិន្ទុ' : 'No attempts yet')

  const streakDays = typeof achStreak?.metric === 'number' ? achStreak.metric : 0
  const streakVal = isKm ? `${streakDays} ថ្ងៃ` : `${streakDays} ${streakDays === 1 ? 'Day' : 'Days'}`
  const streakSub = isKm ? `គោលដៅ ៧ ថ្ងៃ` : `Goal: 7 Days`

  const certsVal = props.stats?.certificatesCount ?? 0

  return [
    {
      id: 'completed',
      title: isKm ? 'វគ្គសិក្សាបញ្ចប់' : 'Courses Completed',
      value: completedVal.toString(),
      sub: isKm ? `ក្នុងចំណោម ${props.stats?.enrolledCount ?? 0} វគ្គ` : `of ${props.stats?.enrolledCount ?? 0} enrolled`,
      unlocked: completedVal > 0,
      type: 'trophy',
      bgGradient: 'from-amber-400 to-orange-500',
      glow: 'shadow-[0_10px_22px_-10px_rgba(245,158,11,0.8)]',
      wash: 'from-amber-50 dark:from-amber-500/10',
      badgeBg: 'bg-amber-50/70 border-amber-200/60 dark:bg-amber-950/20 dark:border-amber-800/40',
      textColor: 'text-amber-600 dark:text-amber-400',
      href: '/student/my-courses/completed',
    },
    {
      id: 'quiz_master',
      title: isKm ? 'ជើងខ្លាំង Quiz' : 'Quiz Master',
      value: quizMasterDisplay,
      sub: quizMasterSub,
      unlocked: Boolean(achQuiz?.unlocked),
      type: 'star',
      bgGradient: 'from-violet-500 to-purple-600',
      glow: 'shadow-[0_10px_22px_-10px_rgba(139,92,246,0.8)]',
      wash: 'from-violet-50 dark:from-violet-500/10',
      badgeBg: 'bg-purple-50/70 border-purple-200/60 dark:bg-purple-950/20 dark:border-purple-800/40',
      textColor: 'text-purple-600 dark:text-purple-400',
      href: '/student/quizzes/scores',
    },
    {
      id: 'streak',
      title: isKm ? 'សន្ទុះសិក្សា' : 'Learning Streak',
      value: streakVal,
      sub: streakSub,
      unlocked: Boolean(achStreak?.unlocked),
      type: 'book',
      bgGradient: 'from-orange-400 to-rose-500',
      glow: 'shadow-[0_10px_22px_-10px_rgba(244,63,94,0.75)]',
      wash: 'from-rose-50 dark:from-rose-500/10',
      badgeBg: 'bg-blue-50/70 border-blue-200/60 dark:bg-blue-950/20 dark:border-blue-800/40',
      textColor: 'text-rose-600 dark:text-rose-400',
      href: '/student/progress/achievements',
    },
    {
      id: 'certs',
      title: isKm ? 'វិញ្ញាបនបត្រ' : 'Certificates',
      value: certsVal.toString(),
      sub: certsVal > 0 ? (isKm ? 'ផ្លូវការ SPI' : 'Verified SPI') : (isKm ? 'បញ្ចប់វគ្គដើម្បីទទួល' : 'Finish to earn'),
      unlocked: Boolean(achTop?.unlocked) || certsVal > 0,
      type: 'medal',
      bgGradient: 'from-emerald-500 to-teal-600',
      glow: 'shadow-[0_10px_22px_-10px_rgba(16,185,129,0.8)]',
      wash: 'from-emerald-50 dark:from-emerald-500/10',
      badgeBg: 'bg-emerald-50/70 border-emerald-200/60 dark:bg-emerald-950/20 dark:border-emerald-800/40',
      textColor: 'text-emerald-600 dark:text-emerald-400',
      href: '/student/certificates/my-certificates',
    },
  ]
})

// Recent Activities Filter & Formatting
const selectedActivityFilter = ref<'all' | 'lesson' | 'quiz' | 'assignment'>('all')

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

const filteredRecentActivities = computed(() => {
  if (selectedActivityFilter.value === 'all') {
    return allRecentActivities.value
  }
  return allRecentActivities.value.filter(a => a.type === selectedActivityFilter.value)
})

const activityFilters = computed(() => {
  const km = currentLang.value === 'km'
  const all = allRecentActivities.value
  const count = (t: string) => all.filter(a => a.type === t).length
  return [
    { key: 'all' as const, label: km ? 'ទាំងអស់' : 'All', count: all.length },
    { key: 'lesson' as const, label: km ? 'មេរៀន' : 'Lessons', count: count('lesson') },
    { key: 'quiz' as const, label: 'Quiz', count: count('quiz') },
    { key: 'assignment' as const, label: km ? 'កិច្ចការ' : 'Assignments', count: count('assignment') },
  ]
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
</script>

<template>
  <StudentLayout
    :title="currentLang === 'km' ? 'ផ្ទាំងគ្រប់គ្រង' : 'Dashboard'"
    :breadcrumbs="[
      { label: currentLang === 'km' ? 'ផ្ទាំងដើម' : 'Dashboard' },
      { label: currentLang === 'km' ? 'ផ្ទាំងគ្រប់គ្រងសិស្ស' : 'Student Dashboard' }
    ]"
  >
    <div class="student-dashboard space-y-6 sm:space-y-7 pb-28 sm:pb-36 notranslate font-khmer" translate="no" style="padding-bottom: 112px;">

      <!-- SECTION A: WELCOME HERO with quick actions -->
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
          <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar -my-1 py-1 pr-6 min-w-0 max-lg:[mask-image:linear-gradient(to_right,#000_82%,transparent)]">
              <Link
                :href="continueCourseData?.href || '/student/my-courses/current'"
                class="inline-flex items-center gap-2.5 h-11 pl-1.5 pr-5 rounded-xl bg-white text-[#4c23cc] hover:bg-violet-50 text-[13px] font-bold shadow-[0_10px_24px_-12px_rgba(20,0,80,0.75)] active:scale-[0.98] transition-all whitespace-nowrap shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
              >
                <span class="w-8 h-8 rounded-lg bg-[#7045F5] text-white flex items-center justify-center shadow-[0_4px_10px_-4px_rgba(112,69,245,0.9)]">
                  <Play class="w-3.5 h-3.5 fill-current ml-px" />
                </span>
                <span>{{ currentLang === 'km' ? 'បន្តមេរៀន' : 'Resume Lesson' }}</span>
              </Link>
              <Link
                v-for="qa in quickActions"
                :key="qa.href"
                :href="qa.href"
                class="inline-flex items-center gap-2 h-11 px-4 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 hover:border-white/30 text-white text-[13px] font-semibold backdrop-blur-sm active:scale-[0.98] transition-all whitespace-nowrap shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
              >
                <component :is="qa.icon" class="w-4 h-4 text-white/80 shrink-0" aria-hidden="true" />
                <span>{{ qa.label }}</span>
              </Link>
            </div>

            <button
              @click="refreshDashboard"
              :disabled="isRefreshing"
              type="button"
              class="inline-flex items-center justify-center gap-1.5 h-11 w-11 sm:w-auto sm:px-4 rounded-xl border text-[13px] font-semibold backdrop-blur-sm active:scale-[0.97] transition-all cursor-pointer disabled:opacity-70 shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
              :class="justSynced
                ? 'bg-emerald-400/20 border-emerald-200/40 text-emerald-50'
                : 'bg-white/10 hover:bg-white/20 border-white/15 hover:border-white/30 text-white'"
              :title="currentLang === 'km' ? 'ផ្ទុកទិន្នន័យថ្មីពី Database' : 'Refresh live data'"
              :aria-label="currentLang === 'km' ? 'ផ្ទុកឡើងវិញ' : 'Refresh'"
            >
              <Check v-if="justSynced && !isRefreshing" class="w-4 h-4 text-emerald-200" />
              <RefreshCw v-else class="w-4 h-4" :class="{ 'animate-spin': isRefreshing }" />
              <span class="hidden sm:inline">{{
                isRefreshing
                  ? (currentLang === 'km' ? 'កំពុងផ្ទុក...' : 'Syncing...')
                  : justSynced
                    ? (currentLang === 'km' ? 'បានធ្វើបច្ចុប្បន្នភាព' : 'Synced')
                    : (currentLang === 'km' ? 'ផ្ទុកឡើងវិញ' : 'Refresh')
              }}</span>
            </button>
          </div>
        </template>
      </WelcomeBanner>

      <!-- SECTION B: LEARNING STATISTICS (one KPI panel, 2x2 on phones) -->
      <section :aria-busy="loading" :aria-label="currentLang === 'km' ? 'ស្ថិតិសិក្សា' : 'Learning statistics'">
        <div class="rounded-[20px] border border-slate-200/80 dark:border-[#2d2f31] bg-slate-200/80 dark:bg-[#2d2f31] overflow-hidden shadow-[0_1px_2px_rgba(15,23,42,0.04),0_10px_28px_-18px_rgba(15,23,42,0.16)]">
          <div v-if="loading && loadingStep === 'skeleton'" class="grid grid-cols-2 lg:grid-cols-4 gap-px">
            <div v-for="n in 4" :key="n" class="bg-white dark:bg-[#1e1f20] p-5 space-y-3.5 animate-pulse min-h-[168px]">
              <div class="w-10 h-10 rounded-xl bg-slate-200 dark:bg-white/10"></div>
              <div class="h-3.5 w-24 rounded bg-slate-200 dark:bg-white/10"></div>
              <div class="h-8 w-16 rounded bg-slate-200 dark:bg-white/10"></div>
            </div>
          </div>

          <div v-else class="grid grid-cols-2 lg:grid-cols-4 gap-px">
            <Link
              v-for="stat in statsCards"
              :key="stat.type"
              :href="stat.href"
              class="group relative flex flex-col min-h-[168px] p-4 sm:p-5 bg-white dark:bg-[#1e1f20] hover:bg-slate-50/80 dark:hover:bg-[#232427] focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#7045F5] transition-colors"
            >
              <div class="flex items-start justify-between gap-2">
                <span :class="['w-10 h-10 rounded-xl ring-1 ring-inset flex items-center justify-center shrink-0 transition-transform duration-300 group-hover:scale-105', STAT_TONES[stat.type]?.tile]">
                  <component :is="STAT_ICONS[stat.type]" class="w-[18px] h-[18px]" :stroke-width="2" aria-hidden="true" />
                </span>
                <span class="w-7 h-7 rounded-full flex items-center justify-center text-slate-300 dark:text-slate-600 group-hover:bg-slate-100 dark:group-hover:bg-white/5 group-hover:text-slate-700 dark:group-hover:text-slate-200 transition-all" aria-hidden="true">
                  <ArrowUpRight class="w-4 h-4" />
                </span>
              </div>

              <p class="mt-3.5 text-[13px] font-medium text-slate-500 dark:text-slate-400 truncate">{{ stat.title }}</p>
              <p class="mt-1.5 font-inter flex items-baseline gap-1.5 text-slate-900 dark:text-white leading-none tabular-nums">
                <template v-for="(part, i) in splitStatValue(stat.value)" :key="i">
                  <span class="text-[28px] sm:text-[32px] font-bold tracking-[-0.02em]">{{ part.n }}</span><span v-if="part.u" class="text-base sm:text-lg font-semibold text-slate-400 dark:text-slate-500 -ml-1">{{ part.u }}</span>
                </template>
              </p>

              <div class="mt-auto pt-4">
                <!-- Enrolled: split into in progress / completed / not started -->
                <template v-if="stat.type === 'enrolled'">
                  <div class="flex h-1.5 gap-0.5 rounded-full overflow-hidden bg-slate-100 dark:bg-white/10">
                    <div class="h-full rounded-full bg-blue-500 transition-all duration-700" :style="{ width: enrolledMix.inProgress + '%' }"></div>
                    <div class="h-full rounded-full bg-emerald-500 transition-all duration-700" :style="{ width: enrolledMix.completed + '%' }"></div>
                  </div>
                  <p class="mt-2 text-xs text-slate-500 dark:text-slate-400 truncate">{{ stat.subtitle }}</p>
                </template>

                <!-- In progress / completed: share of enrolled courses -->
                <template v-else-if="stat.type === 'in_progress' || stat.type === 'completed'">
                  <div class="h-1.5 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                    <div :class="['h-full rounded-full transition-all duration-700', STAT_TONES[stat.type]?.bar]" :style="{ width: statShare[stat.type] + '%' }"></div>
                  </div>
                  <p class="mt-2 text-xs text-slate-500 dark:text-slate-400 truncate">
                    <span class="font-inter font-semibold text-slate-700 dark:text-slate-200 tabular-nums">{{ statShare[stat.type] }}%</span>
                    {{ currentLang === 'km' ? 'នៃវគ្គដែលបានចុះឈ្មោះ' : 'of enrolled courses' }}
                  </p>
                </template>

                <!-- Study time: 7-day sparkline -->
                <template v-else>
                  <div v-if="studySparkline" class="relative h-8 -mx-0.5 text-amber-500 dark:text-amber-400">
                    <svg viewBox="0 0 100 32" preserveAspectRatio="none" class="absolute inset-0 w-full h-full overflow-visible" aria-hidden="true">
                      <defs>
                        <linearGradient id="kpiSparkFill" x1="0" y1="0" x2="0" y2="1">
                          <stop offset="0%" stop-color="currentColor" stop-opacity="0.3" />
                          <stop offset="100%" stop-color="currentColor" stop-opacity="0" />
                        </linearGradient>
                      </defs>
                      <path :d="studySparkline.area" fill="url(#kpiSparkFill)" />
                      <path :d="studySparkline.line" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
                    </svg>
                    <span
                      class="absolute w-2 h-2 -ml-1 -mt-1 rounded-full bg-amber-500 ring-2 ring-white dark:ring-[#1e1f20]"
                      :style="{ left: studySparkline.lastX + '%', top: (studySparkline.lastY / 32) * 100 + '%' }"
                    ></span>
                  </div>
                  <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400 truncate">
                    {{ studySparkline ? (currentLang === 'km' ? 'សកម្មភាព ៧ ថ្ងៃចុងក្រោយ' : 'Last 7 days') : stat.subtitle }}
                  </p>
                </template>
              </div>
            </Link>
          </div>
        </div>
      </section>

      <!-- MAIN 2-COLUMN CONTENT -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- LEFT COLUMN -->
        <div class="lg:col-span-8 space-y-8 min-w-0">

          <!-- SECTION C: CONTINUE LEARNING -->
          <section class="space-y-3.5">
            <div class="flex items-center justify-between gap-3">
              <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300">
                  <PlayCircle class="w-[18px] h-[18px]" />
                </span>
                <h2 class="text-lg sm:text-xl font-bold text-slate-900 dark:text-slate-100 leading-snug truncate">
                  {{ currentLang === 'km' ? 'បន្តការសិក្សា' : 'Continue Learning' }}
                </h2>
              </div>
              <Link href="/student/my-courses/current" class="group inline-flex items-center gap-1 h-8 px-3 -mr-2 rounded-full text-[13px] font-semibold text-[#7045F5] dark:text-purple-300 hover:bg-[#7045F5]/10 dark:hover:bg-purple-400/10 transition-colors whitespace-nowrap shrink-0">
                <span>{{ currentLang === 'km' ? 'មើលទាំងអស់' : 'View all' }}</span>
                <ArrowRight class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" />
              </Link>
            </div>

            <div
              v-if="continueCourseData"
              class="group relative overflow-hidden bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] rounded-[22px] p-3 sm:p-3.5 shadow-[0_1px_2px_rgba(15,23,42,0.04)] hover:shadow-[0_20px_44px_-24px_rgba(76,35,204,0.4)] dark:hover:shadow-[0_20px_44px_-26px_rgba(0,0,0,0.85)] transition-shadow duration-300 flex flex-col md:flex-row gap-4 sm:gap-6"
            >
              <div class="pointer-events-none absolute -top-28 -right-28 w-72 h-72 rounded-full bg-[#7045F5]/[0.07] dark:bg-[#7045F5]/10 blur-2xl" aria-hidden="true"></div>

              <!-- Thumbnail -->
              <Link :href="continueCourseData.href" class="relative block w-full md:w-[300px] aspect-[16/10] md:aspect-auto md:min-h-[236px] rounded-2xl overflow-hidden shrink-0 bg-slate-900">
                <img
                  :src="continueCourseData.thumbnail || DEFAULT_COURSE_THUMB"
                  :alt="continueCourseData.title"
                  fetchpriority="high"
                  decoding="async"
                  @error="handleCourseImgError"
                  class="absolute inset-0 w-full h-full object-cover transition-transform duration-700 group-hover:scale-[1.04]"
                />
                <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-black/0 to-black/10 pointer-events-none"></div>
                <span
                  class="absolute top-3 left-3 h-7 px-2.5 rounded-lg text-[11px] font-bold backdrop-blur-md inline-flex items-center gap-1.5 shadow-sm"
                  :class="continueCourseData.progress === 100
                    ? 'bg-white/95 dark:bg-slate-900/85 text-emerald-700 dark:text-emerald-300'
                    : 'bg-white/95 dark:bg-slate-900/85 text-slate-800 dark:text-slate-100'"
                >
                  <template v-if="continueCourseData.progress === 100">
                    <CheckCircle2 class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400 shrink-0" />
                    <span>{{ currentLang === 'km' ? 'បានបញ្ចប់' : 'Completed' }}</span>
                  </template>
                  <template v-else>
                    <span class="relative flex h-2 w-2">
                      <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#7045F5] opacity-50"></span>
                      <span class="relative inline-flex rounded-full h-2 w-2 bg-[#7045F5]"></span>
                    </span>
                    <span>{{ currentLang === 'km' ? 'កំពុងសិក្សា' : 'In Progress' }}</span>
                  </template>
                </span>
                <span class="absolute inset-0 flex items-center justify-center pointer-events-none">
                  <span class="w-14 h-14 rounded-full bg-white/95 text-[#7045F5] shadow-xl ring-8 ring-white/20 flex items-center justify-center opacity-0 scale-90 group-hover:opacity-100 group-hover:scale-100 transition-all duration-300">
                    <Play class="w-5 h-5 fill-current ml-0.5" />
                  </span>
                </span>
                <span class="absolute bottom-3 left-3 inline-flex items-center gap-1.5 text-xs font-semibold text-white/95">
                  <Layers class="w-3.5 h-3.5 shrink-0" />
                  <span class="font-inter tabular-nums">{{ continueCourseData.lessons_done || 0 }} / {{ continueCourseData.lessons_total || 0 }}</span>
                  <span>{{ currentLang === 'km' ? 'មេរៀន' : 'lessons' }}</span>
                </span>
              </Link>

              <!-- Course info -->
              <div class="relative flex-1 min-w-0 flex flex-col gap-4 py-1 md:py-2 md:pr-2">
                <div class="space-y-2">
                  <span class="inline-flex items-center gap-1.5 h-6 px-2.5 rounded-full text-[11px] font-semibold bg-violet-50 text-violet-700 dark:bg-violet-500/10 dark:text-violet-300 max-w-full">
                    <GraduationCap class="w-3.5 h-3.5 shrink-0" />
                    <span class="truncate">{{ currentLang === 'km' ? (continueCourseData.major_kh || continueCourseData.major_name || continueCourseData.chapter_kh || continueCourseData.chapter) : (continueCourseData.major_name || continueCourseData.chapter) }}</span>
                  </span>
                  <h3 class="text-lg sm:text-[22px] font-bold text-slate-900 dark:text-white leading-snug line-clamp-2">
                    <Link :href="continueCourseData.href" class="hover:text-[#7045F5] dark:hover:text-purple-300 transition-colors">
                      {{ currentLang === 'km' ? (continueCourseData.title_kh || continueCourseData.title) : continueCourseData.title }}
                    </Link>
                  </h3>
                  <p class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400 min-w-0">
                    <span class="w-6 h-6 rounded-full bg-slate-100 dark:bg-white/10 text-slate-500 dark:text-slate-300 flex items-center justify-center shrink-0">
                      <UserRound class="w-3.5 h-3.5" />
                    </span>
                    <span class="truncate">{{ currentLang === 'km' ? 'គ្រូបង្រៀន: ' : 'Instructor: ' }}<span class="font-semibold text-slate-700 dark:text-slate-200">{{ currentLang === 'km' ? (continueCourseData.teacher_kh || continueCourseData.teacher) : continueCourseData.teacher }}</span></span>
                  </p>
                </div>

                <!-- Next lesson -->
                <Link
                  :href="continueCourseData.href"
                  class="flex items-center gap-3 p-3 rounded-2xl bg-gradient-to-r from-[#7045F5]/[0.08] to-[#7045F5]/[0.02] dark:from-[#7045F5]/[0.16] dark:to-[#7045F5]/[0.03] border border-[#7045F5]/15 dark:border-[#7045F5]/25 hover:border-[#7045F5]/40 transition-colors"
                >
                  <span class="w-10 h-10 rounded-xl bg-[#7045F5] text-white shadow-[0_8px_18px_-8px_rgba(112,69,245,0.9)] flex items-center justify-center shrink-0">
                    <Play class="w-4 h-4 fill-current ml-0.5" />
                  </span>
                  <div class="min-w-0 flex-1">
                    <div class="text-[11px] font-semibold text-[#7045F5] dark:text-purple-300">
                      {{ currentLang === 'km' ? 'មេរៀនបន្ទាប់' : 'Up next' }}
                    </div>
                    <div class="text-sm font-semibold text-slate-800 dark:text-slate-100 truncate">
                      {{ currentLang === 'km' ? (continueCourseData.lastLesson_kh || continueCourseData.lastLesson) : continueCourseData.lastLesson }}
                    </div>
                  </div>
                  <span class="hidden sm:inline-flex items-center gap-1 h-7 px-2.5 rounded-lg bg-white/90 dark:bg-white/5 border border-slate-200/80 dark:border-white/10 text-xs font-semibold text-slate-600 dark:text-slate-300 font-inter tabular-nums shrink-0">
                    <Clock class="w-3.5 h-3.5 text-slate-400" />
                    {{ continueCourseData.timeLeft || '15:00' }}
                  </span>
                </Link>

                <!-- Progress -->
                <div class="space-y-2">
                  <div class="flex items-center justify-between text-xs font-semibold">
                    <span class="text-slate-600 dark:text-slate-300">{{ currentLang === 'km' ? 'វឌ្ឍនភាពសិក្សា' : 'Course progress' }}</span>
                    <span class="font-inter text-sm font-bold tabular-nums" :class="continueCourseData.progress === 100 ? 'text-emerald-600 dark:text-emerald-400' : 'text-[#7045F5] dark:text-purple-300'">{{ continueCourseData.progress }}%</span>
                  </div>
                  <div class="w-full h-2.5 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                    <div
                      class="h-full rounded-full transition-all duration-1000 ease-out"
                      :class="continueCourseData.progress === 100
                        ? 'bg-gradient-to-r from-emerald-500 to-teal-400'
                        : 'bg-gradient-to-r from-[#7045F5] to-[#a78bfa] shadow-[0_0_12px_rgba(112,69,245,0.45)]'"
                      :style="{ width: continueCourseData.progress + '%' }"
                    ></div>
                  </div>
                </div>

                <!-- Footer -->
                <div class="mt-auto flex flex-wrap items-center justify-between gap-3">
                  <span class="inline-flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400 font-medium">
                    <Clock class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                    <span>{{ currentLang === 'km' ? 'ចូលរៀនចុងក្រោយ: ' : 'Last accessed: ' }}{{ currentLang === 'km' ? (continueCourseData.last_accessed_km || continueCourseData.last_accessed || 'ថ្មីៗនេះ') : (continueCourseData.last_accessed || 'Recently') }}</span>
                  </span>
                  <Link
                    :href="continueCourseData.href"
                    class="inline-flex items-center gap-2 h-11 px-5 rounded-xl bg-gradient-to-r from-[#7045F5] to-[#5b32e6] hover:from-[#6339ee] hover:to-[#4c23cc] text-white font-bold text-[13px] shadow-[0_10px_22px_-10px_rgba(112,69,245,0.9)] active:scale-[0.97] transition-all whitespace-nowrap shrink-0"
                  >
                    <Play class="w-3.5 h-3.5 fill-current" />
                    <span>{{ continueCourseData.progress === 100 ? (currentLang === 'km' ? 'ពិនិត្យវគ្គសិក្សា' : 'Review Course') : (currentLang === 'km' ? 'បន្តការសិក្សា' : 'Continue Learning') }}</span>
                  </Link>
                </div>
              </div>
            </div>

            <!-- Empty state -->
            <div v-else class="rounded-[22px] bg-white dark:bg-[#1e1f20] border border-dashed border-slate-300/80 dark:border-[#2d2f31] p-8 sm:p-10 text-center">
              <span class="mx-auto w-14 h-14 rounded-2xl bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300 flex items-center justify-center">
                <BookOpen class="w-6 h-6" />
              </span>
              <p class="mt-4 text-sm font-semibold text-slate-800 dark:text-slate-200">
                {{ currentLang === 'km' ? 'មិនទាន់មានវគ្គសិក្សាកំពុងរៀននៅឡើយទេ។' : 'No active courses in progress yet.' }}
              </p>
              <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                {{ currentLang === 'km' ? 'ជ្រើសរើសវគ្គសិក្សាដំបូងរបស់អ្នក ហើយចាប់ផ្តើមរៀនថ្ងៃនេះ។' : 'Pick your first course and start learning today.' }}
              </p>
              <Link href="/student/browse" class="mt-4 inline-flex items-center gap-1.5 h-10 px-5 rounded-xl bg-[#7045F5] hover:bg-[#5b32e6] text-white text-xs font-bold shadow-[0_10px_22px_-10px_rgba(112,69,245,0.9)] transition-all">
                <span>{{ currentLang === 'km' ? 'ស្វែងរកវគ្គសិក្សា' : 'Browse Courses' }}</span>
                <ArrowRight class="w-3.5 h-3.5" />
              </Link>
            </div>
          </section>

          <!-- SECTION C2: MY COURSES -->
          <section class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
              <div class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2.5">
                  <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-300">
                    <BookOpen class="w-[18px] h-[18px]" />
                  </span>
                  <h2 class="text-lg sm:text-xl font-bold text-slate-900 dark:text-slate-100 leading-snug">
                    {{ currentLang === 'km' ? 'វគ្គសិក្សារបស់ខ្ញុំ' : 'My Courses' }}
                  </h2>
                </div>

                <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-100/90 dark:bg-white/[0.05] border border-slate-200/60 dark:border-white/5" role="tablist">
                  <button
                    v-for="f in courseFilters"
                    :key="f.key"
                    @click="selectCourseFilter(f.key)"
                    type="button"
                    role="tab"
                    :aria-selected="selectedCourseFilter === f.key"
                    :class="[
                      selectedCourseFilter === f.key
                        ? 'bg-white dark:bg-[#2d2f31] text-slate-900 dark:text-white shadow-[0_1px_3px_rgba(15,23,42,0.1)]'
                        : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-white',
                      'inline-flex items-center gap-1.5 px-2.5 sm:px-3 h-8 rounded-lg text-xs font-semibold transition-all cursor-pointer whitespace-nowrap'
                    ]"
                  >
                    <span>{{ f.label }}</span>
                    <span
                      :class="[
                        selectedCourseFilter === f.key ? 'bg-[#7045F5] text-white' : 'bg-slate-200/80 text-slate-600 dark:bg-white/10 dark:text-slate-300',
                        'min-w-[20px] h-5 px-1.5 rounded-full text-[10.5px] font-bold font-inter tabular-nums inline-flex items-center justify-center transition-colors'
                      ]"
                    >{{ f.count }}</span>
                  </button>
                </div>
              </div>

              <Link href="/student/my-courses/enrolled" class="group inline-flex items-center gap-1 h-8 px-3 -mr-2 rounded-full text-[13px] font-semibold text-[#7045F5] dark:text-purple-300 hover:bg-[#7045F5]/10 dark:hover:bg-purple-400/10 transition-colors whitespace-nowrap self-start sm:self-auto">
                <span>{{ currentLang === 'km' ? 'មើលវគ្គសិក្សាទាំងអស់' : 'View all courses' }}</span>
                <ArrowRight class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" />
              </Link>
            </div>

            <div v-if="filteredCourses.length > 0" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
              <article
                v-for="course in filteredCourses.slice(0, 6)"
                :key="course.id"
                class="group flex flex-col bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] hover:border-[#7045F5]/30 dark:hover:border-[#7045F5]/40 rounded-[20px] overflow-hidden shadow-[0_1px_2px_rgba(15,23,42,0.04)] hover:shadow-[0_18px_38px_-20px_rgba(76,35,204,0.38)] dark:hover:shadow-[0_18px_38px_-22px_rgba(0,0,0,0.85)] hover:-translate-y-1 transition-all duration-300"
              >
                <Link :href="course.continue_url || course.href" class="relative block m-2 mb-0 aspect-[16/9] rounded-[14px] bg-slate-900 overflow-hidden">
                  <img
                    :src="course.thumbnail || DEFAULT_COURSE_THUMB"
                    :alt="course.title"
                    loading="lazy"
                    decoding="async"
                    @error="handleCourseImgError"
                    class="absolute inset-0 w-full h-full object-cover transition-transform duration-700 group-hover:scale-105"
                  />
                  <div class="absolute inset-0 bg-gradient-to-t from-black/50 via-transparent to-black/10 pointer-events-none"></div>
                  <span
                    class="absolute top-2.5 left-2.5 h-6 px-2 rounded-md text-[10.5px] font-bold shadow-sm backdrop-blur-md inline-flex items-center gap-1.5 bg-white/95 dark:bg-slate-900/85"
                    :class="[
                      course.status === 'completed'
                        ? 'text-emerald-700 dark:text-emerald-300'
                        : course.status === 'in_progress'
                          ? 'text-slate-800 dark:text-slate-100'
                          : course.status === 'no_content'
                            ? 'text-amber-700 dark:text-amber-300'
                            : 'text-slate-700 dark:text-slate-300'
                    ]"
                  >
                    <CheckCircle2 v-if="course.status === 'completed'" class="w-3 h-3 text-emerald-600 dark:text-emerald-400 shrink-0" />
                    <BookOpen v-else-if="course.status === 'in_progress'" class="w-3 h-3 text-[#7045F5] dark:text-purple-400 shrink-0" />
                    <Clock v-else-if="course.status === 'no_content'" class="w-3 h-3 text-amber-600 dark:text-amber-400 shrink-0" />
                    <CircleDashed v-else class="w-3 h-3 text-slate-500 dark:text-slate-400 shrink-0" />
                    <span>{{
                      course.status === 'completed'
                        ? (currentLang === 'km' ? 'បានបញ្ចប់' : 'Completed')
                        : course.status === 'in_progress'
                          ? (currentLang === 'km' ? 'កំពុងសិក្សា' : 'In Progress')
                          : course.status === 'no_content'
                            ? (currentLang === 'km' ? 'ឆាប់ៗនេះ' : 'Coming Soon')
                            : (currentLang === 'km' ? 'មិនទាន់ចាប់ផ្តើម' : 'Not Started')
                    }}</span>
                  </span>
                  <span class="absolute bottom-2.5 right-2.5 h-6 px-2 rounded-md bg-black/45 backdrop-blur-md text-white text-[11px] font-bold font-inter tabular-nums inline-flex items-center">
                    {{ course.progress }}%
                  </span>
                </Link>

                <div class="flex-1 flex flex-col gap-3 p-4 pt-3.5">
                  <div class="min-w-0">
                    <p class="text-[11px] font-semibold text-[#7045F5] dark:text-purple-300 truncate">
                      {{ currentLang === 'km' ? (course.major_kh || course.major_name) : (course.major_name || course.major_kh) }}
                    </p>
                    <h3 class="mt-0.5 text-[15px] font-bold text-slate-900 dark:text-white leading-snug line-clamp-2 min-h-[2.75em] group-hover:text-[#7045F5] dark:group-hover:text-purple-300 transition-colors">
                      <Link :href="course.continue_url || course.href">
                        {{ currentLang === 'km' ? (course.title_kh || course.title) : course.title }}
                      </Link>
                    </h3>
                    <p class="mt-1 flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400 min-w-0">
                      <UserRound class="w-3.5 h-3.5 shrink-0 text-slate-400" />
                      <span class="truncate">{{ currentLang === 'km' ? (course.teacher_kh || course.teacher) : course.teacher }}</span>
                    </p>
                  </div>

                  <div class="space-y-1.5">
                    <div class="flex items-center justify-between text-[11px] font-medium text-slate-500 dark:text-slate-400">
                      <span class="inline-flex items-center gap-1">
                        <Layers class="w-3 h-3" />
                        <span class="font-inter tabular-nums">{{ course.lessons_done ?? 0 }}/{{ course.lessons_total ?? 0 }}</span>
                        {{ currentLang === 'km' ? 'មេរៀន' : 'lessons' }}
                      </span>
                    </div>
                    <div class="w-full h-1.5 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                      <div
                        class="h-full rounded-full transition-all duration-700"
                        :class="course.progress === 100 ? 'bg-gradient-to-r from-emerald-500 to-teal-400' : 'bg-gradient-to-r from-[#7045F5] to-[#a78bfa]'"
                        :style="{ width: `${course.progress}%` }"
                      ></div>
                    </div>
                  </div>

                  <div class="mt-auto pt-1 flex items-center justify-between gap-2">
                    <Link
                      :href="course.overview_url || `/student/courses/${course.id}/overview`"
                      class="text-xs font-semibold text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200 transition-colors"
                    >
                      {{ currentLang === 'km' ? 'ទិដ្ឋភាពទូទៅ' : 'Overview' }}
                    </Link>
                    <Link
                      :href="course.continue_url || course.href"
                      class="inline-flex items-center gap-1 h-9 px-3.5 rounded-xl bg-[#7045F5]/10 dark:bg-[#7045F5]/20 hover:bg-[#7045F5] text-[#7045F5] dark:text-purple-200 hover:text-white font-bold text-xs transition-all"
                    >
                      <span>{{ course.progress === 100 ? (currentLang === 'km' ? 'ពិនិត្យឡើងវិញ' : 'Review') : (currentLang === 'km' ? 'ចូលរៀន' : 'Continue') }}</span>
                      <ArrowRight v-if="course.progress !== 100" class="w-3.5 h-3.5 shrink-0" />
                    </Link>
                  </div>
                </div>
              </article>
            </div>

            <div v-else class="rounded-[20px] bg-white dark:bg-[#1e1f20] border border-dashed border-slate-300/80 dark:border-[#2d2f31] p-8 text-center">
              <span class="mx-auto w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-300 flex items-center justify-center">
                <BookOpen class="w-5 h-5" />
              </span>
              <p class="mt-3 text-sm font-semibold text-slate-700 dark:text-slate-300">
                {{ currentLang === 'km' ? 'មិនមានវគ្គសិក្សាក្នុងប្រភេទនេះទេ។' : 'No courses found in this category.' }}
              </p>
              <Link href="/student/browse" class="mt-2 inline-flex items-center gap-1 text-xs text-[#7045F5] dark:text-purple-300 font-bold hover:underline">
                <span>{{ currentLang === 'km' ? 'ស្វែងរកវគ្គសិក្សាថ្មី' : 'Browse Course Catalog' }}</span>
                <ArrowRight class="w-3.5 h-3.5" />
              </Link>
            </div>
          </section>

          <!-- SECTION E: RECENT LEARNING ACTIVITY (timeline list) -->
          <section class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
              <div class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2.5">
                  <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300">
                    <Activity class="w-[18px] h-[18px]" />
                  </span>
                  <h2 class="text-lg sm:text-xl font-bold text-slate-900 dark:text-slate-100 leading-snug">
                    {{ currentLang === 'km' ? 'សកម្មភាពសិក្សាថ្មីៗ' : 'Recent Activity' }}
                  </h2>
                </div>

                <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-100/90 dark:bg-white/[0.05] border border-slate-200/60 dark:border-white/5 overflow-x-auto no-scrollbar max-w-full" role="tablist">
                  <button
                    v-for="f in activityFilters"
                    :key="f.key"
                    @click="selectedActivityFilter = f.key"
                    type="button"
                    role="tab"
                    :aria-selected="selectedActivityFilter === f.key"
                    :class="[
                      selectedActivityFilter === f.key
                        ? 'bg-white dark:bg-[#2d2f31] text-slate-900 dark:text-white shadow-[0_1px_3px_rgba(15,23,42,0.1)]'
                        : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-white',
                      'inline-flex items-center gap-1.5 px-2.5 sm:px-3 h-8 rounded-lg text-xs font-semibold transition-all cursor-pointer whitespace-nowrap'
                    ]"
                  >
                    <span>{{ f.label }}</span>
                    <span
                      v-if="f.count > 0"
                      :class="[
                        selectedActivityFilter === f.key ? 'bg-[#7045F5] text-white' : 'bg-slate-200/80 text-slate-600 dark:bg-white/10 dark:text-slate-300',
                        'min-w-[20px] h-5 px-1.5 rounded-full text-[10.5px] font-bold font-inter tabular-nums inline-flex items-center justify-center transition-colors'
                      ]"
                    >{{ f.count }}</span>
                  </button>
                </div>
              </div>

              <Link href="/student/progress/learning-time" class="group inline-flex items-center gap-1 h-8 px-3 -mr-2 rounded-full text-[13px] font-semibold text-[#7045F5] dark:text-purple-300 hover:bg-[#7045F5]/10 dark:hover:bg-purple-400/10 transition-colors whitespace-nowrap self-start sm:self-auto">
                <span>{{ currentLang === 'km' ? 'មើលប្រវត្តិទាំងអស់' : 'Full history' }}</span>
                <ArrowRight class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" />
              </Link>
            </div>

            <div
              v-if="filteredRecentActivities.length > 0"
              class="bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] rounded-[20px] shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden divide-y divide-slate-100 dark:divide-white/5"
            >
              <Link
                v-for="act in filteredRecentActivities.slice(0, 8)"
                :key="act.id"
                :href="act.href"
                class="group flex items-center gap-3.5 sm:gap-4 px-4 sm:px-5 py-3.5 hover:bg-slate-50/80 dark:hover:bg-white/[0.03] transition-colors"
              >
                <span :class="['w-11 h-11 rounded-xl flex items-center justify-center shrink-0 transition-transform duration-300 group-hover:scale-105', itemTone(act.type).tile]">
                  <component :is="itemTone(act.type).icon" class="w-5 h-5" aria-hidden="true" />
                </span>

                <div class="flex-1 min-w-0">
                  <div class="flex items-center gap-2 text-[11px] font-medium min-w-0">
                    <span :class="['h-5 px-2 inline-flex items-center rounded-md font-semibold shrink-0', itemTone(act.type).chip]">
                      {{ currentLang === 'km' ? (act.category_km || itemTypeLabel(act.type)) : (act.category || itemTypeLabel(act.type)) }}
                    </span>
                    <span class="text-slate-400 dark:text-slate-500 truncate">{{ currentLang === 'km' ? (act.time_km || act.time) : act.time }}</span>
                  </div>
                  <h4 class="mt-1 text-sm font-semibold text-slate-900 dark:text-white truncate group-hover:text-[#7045F5] dark:group-hover:text-purple-300 transition-colors">
                    {{ act.cleanTitle }}
                  </h4>
                  <p class="text-xs text-slate-500 dark:text-slate-400 truncate">
                    {{ currentLang === 'km' ? (act.course_km || act.course) : act.course }}
                  </p>
                </div>

                <!-- Result: quiz score, assignment status or lesson progress -->
                <div class="flex flex-col items-end gap-1.5 w-[68px] sm:w-32 shrink-0 text-right">
                  <template v-if="act.type === 'quiz'">
                    <span class="text-sm font-bold font-inter tabular-nums text-amber-600 dark:text-amber-400">{{ act.score || (act.progress + '%') }}</span>
                    <span class="hidden sm:block text-[11px] text-slate-400 dark:text-slate-500">{{ currentLang === 'km' ? 'លទ្ធផល Quiz' : 'Quiz score' }}</span>
                  </template>
                  <template v-else-if="act.type === 'assignment'">
                    <span class="h-6 px-2 rounded-md inline-flex items-center text-[11px] font-semibold bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-300 max-w-full truncate">
                      {{ currentLang === 'km' ? (act.status_km || 'បានប្រគល់') : (act.status || 'Submitted') }}
                    </span>
                  </template>
                  <template v-else>
                    <span class="text-xs font-bold font-inter tabular-nums text-slate-700 dark:text-slate-200">{{ act.progress }}%</span>
                    <div class="w-full h-1.5 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                      <div
                        class="h-full rounded-full"
                        :class="act.progress >= 100 ? 'bg-emerald-500' : 'bg-gradient-to-r from-[#7045F5] to-[#a78bfa]'"
                        :style="{ width: `${act.progress}%` }"
                      ></div>
                    </div>
                  </template>
                </div>

                <ChevronRight class="hidden sm:block w-4 h-4 text-slate-300 dark:text-slate-600 group-hover:text-[#7045F5] group-hover:translate-x-0.5 transition-all shrink-0" />
              </Link>
            </div>

            <div v-else class="rounded-[20px] bg-white dark:bg-[#1e1f20] border border-dashed border-slate-300/80 dark:border-[#2d2f31] p-8 text-center">
              <span class="mx-auto w-12 h-12 rounded-2xl bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300 flex items-center justify-center">
                <Activity class="w-5 h-5" />
              </span>
              <p class="mt-3 text-sm font-semibold text-slate-700 dark:text-slate-300">
                {{ currentLang === 'km' ? 'មិនទាន់មានសកម្មភាពថ្មីៗនៅឡើយទេ។' : 'No recent learning activity yet.' }}
              </p>
              <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                {{ currentLang === 'km' ? 'ចាប់ផ្តើមរៀនមេរៀន ឬធ្វើ Quiz ដើម្បីតាមដានវឌ្ឍនភាពរបស់អ្នក!' : 'Start a lesson or take a quiz to track your progress!' }}
              </p>
            </div>
          </section>

          <!-- SECTION E2: ACHIEVEMENTS -->
          <section class="space-y-4">
            <div class="flex items-center justify-between gap-3">
              <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300">
                  <Trophy class="w-[18px] h-[18px]" />
                </span>
                <h2 class="text-lg sm:text-xl font-bold text-slate-900 dark:text-slate-100 leading-snug truncate">
                  {{ currentLang === 'km' ? 'សមិទ្ធផល និងមេដាយ' : 'Achievements' }}
                </h2>
              </div>
              <Link href="/student/progress/achievements" class="group inline-flex items-center gap-1 h-8 px-3 -mr-2 rounded-full text-[13px] font-semibold text-[#7045F5] dark:text-purple-300 hover:bg-[#7045F5]/10 dark:hover:bg-purple-400/10 transition-colors whitespace-nowrap shrink-0">
                <span>{{ currentLang === 'km' ? 'មើលទាំងអស់' : 'View all' }}</span>
                <ArrowRight class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" />
              </Link>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
              <Link
                v-for="ach in achievementsList"
                :key="ach.id"
                :href="ach.href"
                class="group relative overflow-hidden rounded-[20px] p-4 sm:p-5 bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] shadow-[0_1px_2px_rgba(15,23,42,0.04)] hover:-translate-y-1 hover:shadow-[0_16px_34px_-20px_rgba(15,23,42,0.3)] dark:hover:shadow-[0_16px_34px_-22px_rgba(0,0,0,0.85)] transition-all duration-300 flex flex-col gap-4"
              >
                <div v-if="ach.unlocked" :class="['absolute inset-x-0 top-0 h-24 bg-gradient-to-b to-transparent pointer-events-none', ach.wash]" aria-hidden="true"></div>

                <div class="relative flex items-start justify-between">
                  <span
                    :class="[
                      'w-12 h-12 rounded-2xl flex items-center justify-center transition-transform duration-300 group-hover:scale-105 group-hover:-rotate-3',
                      ach.unlocked ? ['bg-gradient-to-br text-white', ach.bgGradient, ach.glow] : 'bg-slate-100 text-slate-400 dark:bg-white/5 dark:text-slate-500'
                    ]"
                  >
                    <Trophy v-if="ach.type === 'trophy'" class="w-[22px] h-[22px]" />
                    <Star v-else-if="ach.type === 'star'" class="w-[22px] h-[22px]" />
                    <Flame v-else-if="ach.type === 'book'" class="w-[22px] h-[22px]" />
                    <Award v-else class="w-[22px] h-[22px]" />
                  </span>
                  <span
                    v-if="ach.unlocked"
                    class="w-6 h-6 rounded-full bg-emerald-500 text-white flex items-center justify-center shadow-[0_4px_10px_-4px_rgba(16,185,129,0.9)]"
                    :title="currentLang === 'km' ? 'បានដោះសោ' : 'Unlocked'"
                  >
                    <Check class="w-3.5 h-3.5 stroke-[3]" />
                  </span>
                  <span
                    v-else
                    class="w-6 h-6 rounded-full bg-slate-100 dark:bg-white/5 text-slate-400 dark:text-slate-500 flex items-center justify-center"
                    :title="currentLang === 'km' ? 'មិនទាន់ដោះសោ' : 'Locked'"
                  >
                    <Lock class="w-3 h-3" />
                  </span>
                </div>

                <div class="relative min-w-0">
                  <div :class="['text-2xl font-bold tabular-nums leading-tight', ach.unlocked ? ach.textColor : 'text-slate-800 dark:text-slate-200']">{{ ach.value }}</div>
                  <div class="mt-1 text-[13px] font-semibold text-slate-800 dark:text-slate-200 truncate">{{ ach.title }}</div>
                  <div v-if="ach.sub" class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ ach.sub }}</div>
                </div>
              </Link>
            </div>
          </section>

          <!-- SECTION G: LEARNING ANALYTICS & QUIZ PERFORMANCE -->
          <section class="bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] rounded-[20px] p-5 sm:p-6 shadow-[0_1px_2px_rgba(15,23,42,0.04)] space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
              <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300">
                  <BarChart3 class="w-[18px] h-[18px]" />
                </span>
                <div class="min-w-0">
                  <h2 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white leading-snug">
                    {{ currentLang === 'km' ? 'ការវិភាគការសិក្សា (៧ ថ្ងៃ)' : 'Learning Analytics (7 days)' }}
                  </h2>
                  <p class="text-xs text-slate-500 dark:text-slate-400 truncate">
                    {{ currentLang === 'km' ? 'ពេលវេលាសិក្សា និងលទ្ធផលកម្រងសំណួរ' : 'Study time and quiz performance' }}
                  </p>
                </div>
              </div>
              <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 h-8 px-3 rounded-full bg-slate-50 dark:bg-white/[0.04] border border-slate-200/80 dark:border-white/10 text-xs">
                  <Timer class="w-3.5 h-3.5 text-slate-400" />
                  <span class="text-slate-500 dark:text-slate-400">{{ currentLang === 'km' ? 'មធ្យម/ថ្ងៃ' : 'Daily avg' }}</span>
                  <span class="font-bold font-inter text-slate-900 dark:text-white tabular-nums">{{ props.studyTimeBreakdown?.dailyAverage || '0h / day' }}</span>
                </span>
                <Link href="/student/progress/overview" class="group inline-flex items-center gap-1 h-8 px-3 -mr-2 rounded-full text-[13px] font-semibold text-[#7045F5] dark:text-purple-300 hover:bg-[#7045F5]/10 dark:hover:bg-purple-400/10 transition-colors whitespace-nowrap">
                  <span>{{ currentLang === 'km' ? 'លម្អិត' : 'Details' }}</span>
                  <ArrowRight class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" />
                </Link>
              </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-5 md:gap-6 items-stretch">
              <!-- Study time: 7-day bars + breakdown -->
              <div class="md:col-span-7 space-y-5 min-w-0">
                <div v-if="studySeries.length > 0" class="rounded-2xl bg-gradient-to-b from-slate-50 to-white dark:from-white/[0.03] dark:to-transparent border border-slate-100 dark:border-white/5 p-4">
                  <div class="flex items-end justify-between gap-2">
                    <div>
                      <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                        {{ hoveredDayIdx !== null && studySeries[hoveredDayIdx]
                          ? (currentLang === 'km' ? (studySeries[hoveredDayIdx].label_km || studySeries[hoveredDayIdx].label) : studySeries[hoveredDayIdx].label)
                          : (currentLang === 'km' ? 'សរុប ៧ ថ្ងៃចុងក្រោយ' : 'Total, last 7 days') }}
                      </p>
                      <p class="mt-0.5 text-xl font-bold font-inter text-slate-900 dark:text-white tabular-nums">
                        {{ hoveredDayIdx !== null && studySeries[hoveredDayIdx] ? studySeries[hoveredDayIdx].formatted : (props.studyTimeBreakdown?.total || '0h 0m') }}
                      </p>
                    </div>
                    <span
                      v-if="props.studyTimeBreakdown?.trend"
                      class="inline-flex items-center gap-1 h-6 px-2 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300"
                    >
                      <TrendingUp class="w-3 h-3" />
                      {{ props.studyTimeBreakdown.trend }}
                    </span>
                  </div>

                  <div class="relative mt-4 h-32">
                    <div class="absolute inset-x-0 top-0 bottom-6 flex flex-col justify-between pointer-events-none" aria-hidden="true">
                      <div class="border-t border-dashed border-slate-200 dark:border-white/[0.07]"></div>
                      <div class="border-t border-dashed border-slate-200 dark:border-white/[0.07]"></div>
                      <div class="border-t border-dashed border-slate-200 dark:border-white/[0.07]"></div>
                      <div class="border-t border-slate-200 dark:border-white/10"></div>
                    </div>
                    <div class="relative grid grid-cols-7 gap-2 sm:gap-3 h-full">
                      <div
                        v-for="(pt, idx) in studySeries"
                        :key="pt.date || idx"
                        class="flex flex-col items-center h-full cursor-pointer"
                        @mouseenter="hoveredDayIdx = idx"
                        @mouseleave="hoveredDayIdx = null"
                        @focus="hoveredDayIdx = idx"
                        @blur="hoveredDayIdx = null"
                        tabindex="0"
                        :aria-label="`${currentLang === 'km' ? (pt.label_km || pt.label) : pt.label}: ${pt.formatted}`"
                      >
                        <div class="w-full flex-1 flex items-end justify-center pb-px">
                          <div
                            class="w-full max-w-[30px] rounded-t-lg rounded-b-[3px] transition-all duration-300"
                            :class="[
                              pt.seconds > 0
                                ? (hoveredDayIdx === idx || (hoveredDayIdx === null && idx === studySeries.length - 1)
                                    ? 'bg-gradient-to-t from-[#5b32e6] to-[#9b7bff] shadow-[0_8px_18px_-8px_rgba(112,69,245,0.9)]'
                                    : 'bg-gradient-to-t from-[#7045F5]/55 to-[#a78bfa]/55 dark:from-[#7045F5]/60 dark:to-[#a78bfa]/45')
                                : 'bg-slate-200/80 dark:bg-white/10'
                            ]"
                            :style="{ height: pt.seconds > 0 ? `${Math.max(10, Math.round((pt.seconds / maxSeriesSeconds) * 100))}%` : '4px' }"
                          ></div>
                        </div>
                        <span
                          class="h-6 pt-1.5 text-[10.5px] font-semibold transition-colors whitespace-nowrap"
                          :class="hoveredDayIdx === idx || (hoveredDayIdx === null && idx === studySeries.length - 1) ? 'text-[#7045F5] dark:text-purple-300' : 'text-slate-400 dark:text-slate-500'"
                        >
                          {{ currentLang === 'km' ? (pt.label_km || pt.label) : pt.label }}
                        </span>
                      </div>
                    </div>
                  </div>
                </div>

                <div class="space-y-3.5 text-xs">
                  <div
                    v-for="row in [
                      { key: 'lessons', label: currentLang === 'km' ? 'មេរៀន' : 'Lessons', value: props.studyTimeBreakdown?.lessons, pct: props.studyTimeBreakdown?.lessonsPct, dot: 'bg-[#7045F5]', bar: 'bg-gradient-to-r from-[#7045F5] to-[#a78bfa]' },
                      { key: 'quiz', label: currentLang === 'km' ? 'កម្រងសំណួរ' : 'Quizzes', value: props.studyTimeBreakdown?.quiz, pct: props.studyTimeBreakdown?.quizPct, dot: 'bg-emerald-500', bar: 'bg-gradient-to-r from-emerald-500 to-teal-400' },
                      { key: 'practice', label: currentLang === 'km' ? 'អនុវត្ត' : 'Practice', value: props.studyTimeBreakdown?.practice, pct: props.studyTimeBreakdown?.practicePct, dot: 'bg-sky-500', bar: 'bg-gradient-to-r from-sky-500 to-blue-400' },
                    ]"
                    :key="row.key"
                    class="space-y-1.5"
                  >
                    <div class="flex items-center justify-between gap-2">
                      <span class="inline-flex items-center gap-2 font-semibold text-slate-700 dark:text-slate-300">
                        <span :class="['w-2 h-2 rounded-full', row.dot]"></span>
                        {{ row.label }}
                      </span>
                      <span class="font-inter tabular-nums text-slate-500 dark:text-slate-400">
                        <span class="font-bold text-slate-800 dark:text-slate-100">{{ row.value || '0h 0m' }}</span>
                        · {{ row.pct ?? 0 }}%
                      </span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                      <div :class="['h-full rounded-full transition-all duration-700', row.bar]" :style="{ width: `${row.pct ?? 0}%` }"></div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Quiz performance: average score ring + best / attempts -->
              <div class="md:col-span-5 md:border-l md:border-slate-100 md:dark:border-white/5 md:pl-6 flex flex-col gap-4">
                <div class="flex items-center justify-between gap-2">
                  <p class="text-sm font-bold text-slate-800 dark:text-slate-200">
                    {{ currentLang === 'km' ? 'លទ្ធផល Quiz' : 'Quiz Performance' }}
                  </p>
                  <span
                    v-if="props.quizPerformance?.trend"
                    class="inline-flex items-center gap-1 h-6 px-2 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300"
                  >
                    <TrendingUp class="w-3 h-3 shrink-0" />
                    <span>{{ props.quizPerformance.trend }}</span>
                  </span>
                </div>

                <div class="flex items-center justify-center py-1">
                  <div class="relative w-[132px] h-[132px]" role="img" :aria-label="currentLang === 'km' ? 'ពិន្ទុមធ្យម' : 'Average score'">
                    <svg viewBox="0 0 100 100" class="w-full h-full -rotate-90" aria-hidden="true">
                      <defs>
                        <linearGradient id="quizRingGrad" x1="0" y1="0" x2="1" y2="1">
                          <stop offset="0%" stop-color="#a78bfa" />
                          <stop offset="100%" stop-color="#7045F5" />
                        </linearGradient>
                      </defs>
                      <circle cx="50" cy="50" r="42" fill="none" stroke-width="9" class="stroke-slate-100 dark:stroke-white/10" />
                      <circle
                        v-if="quizAvgPct !== null && quizAvgPct > 0"
                        cx="50"
                        cy="50"
                        r="42"
                        fill="none"
                        stroke="url(#quizRingGrad)"
                        stroke-width="9"
                        stroke-linecap="round"
                        :stroke-dasharray="QUIZ_RING_C"
                        :stroke-dashoffset="QUIZ_RING_C * (1 - quizAvgPct / 100)"
                        class="transition-[stroke-dashoffset] duration-1000 ease-out"
                      />
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                      <span class="text-2xl font-bold font-inter text-slate-900 dark:text-white tabular-nums leading-none">{{ props.quizPerformance?.averageScore || '—' }}</span>
                      <span class="mt-1 text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ currentLang === 'km' ? 'ពិន្ទុមធ្យម' : 'Avg score' }}</span>
                    </div>
                  </div>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                  <div class="p-3 rounded-2xl bg-emerald-50/70 dark:bg-emerald-500/[0.07] border border-emerald-100 dark:border-emerald-500/15">
                    <div class="flex items-center gap-1.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-300">
                      <Award class="w-3.5 h-3.5" />
                      {{ currentLang === 'km' ? 'ខ្ពស់បំផុត' : 'Best score' }}
                    </div>
                    <div class="mt-1 text-lg font-bold font-inter text-slate-900 dark:text-white tabular-nums">{{ props.quizPerformance?.highestScore || '—' }}</div>
                  </div>
                  <div class="p-3 rounded-2xl bg-blue-50/70 dark:bg-blue-500/[0.07] border border-blue-100 dark:border-blue-500/15">
                    <div class="flex items-center gap-1.5 text-[11px] font-semibold text-blue-700 dark:text-blue-300">
                      <ClipboardCheck class="w-3.5 h-3.5" />
                      {{ currentLang === 'km' ? 'ចំនួនដង' : 'Attempts' }}
                    </div>
                    <div class="mt-1 text-lg font-bold font-inter text-slate-900 dark:text-white tabular-nums">{{ props.quizPerformance?.attemptsCount ?? 0 }}</div>
                  </div>
                </div>
              </div>
            </div>
          </section>

        </div>

        <!-- RIGHT COLUMN -->
        <div class="lg:col-span-4 space-y-6 min-w-0">

          <!-- TODAY'S STUDY GOALS (DB-backed) -->
          <TodaysGoalWidget
            @progress="onGoalsProgress"
            :initial-goals="props.todayGoals"
            :user-id="user?.id"
            :current-lang="currentLang"
            :is-loading="loading && loadingStep === 'skeleton'"
          />

          <!-- SECTION D: UPCOMING ACTIVITIES -->
          <section class="bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] rounded-[20px] p-5 shadow-[0_1px_2px_rgba(15,23,42,0.04)] space-y-4">
            <div class="flex items-center justify-between gap-2">
              <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                  <CalendarDays class="w-[18px] h-[18px]" />
                </span>
                <h3 class="text-base font-bold text-slate-900 dark:text-white leading-snug truncate">
                  {{ currentLang === 'km' ? 'សកម្មភាពជិតមកដល់' : 'Upcoming' }}
                </h3>
              </div>
              <Link href="/student/calendar" class="group inline-flex items-center gap-1 h-8 px-3 -mr-2 rounded-full text-[13px] font-semibold text-[#7045F5] dark:text-purple-300 hover:bg-[#7045F5]/10 dark:hover:bg-purple-400/10 transition-colors whitespace-nowrap shrink-0">
                <span>{{ currentLang === 'km' ? 'មើលទាំងអស់' : 'View all' }}</span>
                <ArrowRight class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" />
              </Link>
            </div>

            <div v-if="upcomingEvents.length > 0" class="space-y-2.5">
              <Link
                v-for="item in upcomingEvents"
                :key="item.id"
                :href="item.href"
                class="group flex items-start gap-3 p-3 rounded-2xl bg-slate-50/70 dark:bg-white/[0.02] border border-slate-100 dark:border-white/5 hover:bg-white dark:hover:bg-white/[0.05] hover:border-[#7045F5]/30 hover:shadow-[0_8px_20px_-14px_rgba(76,35,204,0.45)] transition-all"
              >
                <span :class="['w-10 h-10 rounded-xl flex items-center justify-center shrink-0', itemTone(item.type).tile]">
                  <component :is="itemTone(item.type).icon" class="w-[18px] h-[18px]" aria-hidden="true" />
                </span>
                <div class="flex-1 min-w-0">
                  <div class="flex items-center gap-1.5 flex-wrap">
                    <span :class="['h-5 px-1.5 rounded-md text-[10.5px] font-bold inline-flex items-center', itemTone(item.type).chip]">
                      {{ itemTypeLabel(item.type) }}
                    </span>
                    <span v-if="item.status === 'urgent'" class="h-5 px-1.5 rounded-md text-[10.5px] font-bold inline-flex items-center bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                      {{ currentLang === 'km' ? (item.status_km || 'ជិតផុតកំណត់') : 'Urgent' }}
                    </span>
                    <span v-else-if="item.status === 'due_soon'" class="h-5 px-1.5 rounded-md text-[10.5px] font-bold inline-flex items-center bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                      {{ currentLang === 'km' ? (item.status_km || 'ជិតដល់ពេល') : 'Due soon' }}
                    </span>
                  </div>
                  <h4 class="mt-1 text-sm font-semibold text-slate-900 dark:text-white line-clamp-1 group-hover:text-[#7045F5] dark:group-hover:text-purple-300 transition-colors">
                    {{ currentLang === 'km' ? (item.title_km || item.title) : item.title }}
                  </h4>
                  <p class="text-xs text-slate-500 dark:text-slate-400 truncate">
                    {{ currentLang === 'km' ? (item.course_km || item.course) : item.course }}
                  </p>
                  <div class="mt-2 flex items-center gap-3 text-[11px] font-semibold">
                    <span
                      class="inline-flex items-center gap-1 whitespace-nowrap"
                      :class="item.status === 'urgent' ? 'text-rose-600 dark:text-rose-400' : item.status === 'due_soon' ? 'text-amber-600 dark:text-amber-400' : 'text-slate-600 dark:text-slate-300'"
                    >
                      <CalendarDays class="w-3.5 h-3.5 shrink-0" />
                      {{ currentLang === 'km' ? (item.date_km || item.date || 'ខាងមុខ') : (item.date || 'Upcoming') }}
                    </span>
                    <span class="inline-flex items-center gap-1 text-slate-400 dark:text-slate-500 whitespace-nowrap">
                      <Clock class="w-3.5 h-3.5 shrink-0" />
                      {{ currentLang === 'km' ? (item.time_km || item.time || '23:59') : (item.time || '23:59') }}
                    </span>
                  </div>
                </div>
              </Link>
            </div>

            <div v-else class="py-6 px-4 text-center rounded-2xl bg-slate-50/70 dark:bg-white/[0.02] border border-dashed border-slate-200 dark:border-white/10">
              <span class="mx-auto w-11 h-11 rounded-2xl bg-white dark:bg-white/5 border border-slate-200/80 dark:border-white/10 text-slate-400 flex items-center justify-center">
                <CalendarDays class="w-5 h-5" />
              </span>
              <p class="mt-2.5 text-xs font-medium text-slate-500 dark:text-slate-400">
                {{ currentLang === 'km' ? 'គ្មានកាលវិភាគ Quiz ឬកិច្ចការខាងមុខទេ។' : 'No upcoming quizzes or assignments scheduled.' }}
              </p>
            </div>
          </section>

          <!-- SECTION F: AI RECOMMENDATIONS + AI TUTOR -->
          <section class="relative overflow-hidden bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] rounded-[20px] p-5 shadow-[0_1px_2px_rgba(15,23,42,0.04)] space-y-4">
            <div class="pointer-events-none absolute -top-24 -right-20 w-60 h-60 rounded-full bg-gradient-to-br from-[#7045F5]/15 to-fuchsia-400/10 dark:from-[#7045F5]/20 dark:to-fuchsia-500/10 blur-2xl" aria-hidden="true"></div>

            <div class="relative flex items-center justify-between gap-2">
              <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 bg-gradient-to-br from-[#7045F5] to-fuchsia-500 text-white shadow-[0_8px_18px_-8px_rgba(112,69,245,0.9)]">
                  <Sparkles class="w-[18px] h-[18px]" />
                </span>
                <h3 class="text-base font-bold text-slate-900 dark:text-white leading-snug truncate">
                  {{ currentLang === 'km' ? 'ការណែនាំពី AI' : 'AI Recommendations' }}
                </h3>
              </div>
              <span class="inline-flex items-center gap-1.5 h-6 px-2.5 rounded-full text-[10.5px] font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300 shrink-0">
                <span class="relative flex h-1.5 w-1.5">
                  <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-70"></span>
                  <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-emerald-500"></span>
                </span>
                <span>Online</span>
              </span>
            </div>

            <div v-if="aiRecommendationsList.length > 0" class="relative space-y-2.5">
              <div
                v-for="rec in aiRecommendationsList"
                :key="rec.id"
                class="p-4 rounded-2xl border transition-all"
                :class="[
                  rec.type === 'next_lesson'
                    ? 'bg-gradient-to-br from-[#7045F5]/[0.07] to-transparent border-[#7045F5]/20 dark:from-[#7045F5]/[0.14] dark:border-[#7045F5]/30'
                    : 'bg-slate-50/70 border-slate-100 dark:bg-white/[0.02] dark:border-white/5'
                ]"
              >
                <span
                  class="h-6 px-2 rounded-md text-[10.5px] font-bold inline-flex items-center gap-1"
                  :class="[
                    rec.type === 'next_lesson'
                      ? 'bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-300'
                      : rec.type === 'weak_topic'
                        ? 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300'
                        : 'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300'
                  ]"
                >
                  <BookOpen v-if="rec.type === 'next_lesson'" class="w-3 h-3 shrink-0" />
                  <Target v-else-if="rec.type === 'weak_topic'" class="w-3 h-3 shrink-0" />
                  <FileText v-else class="w-3 h-3 shrink-0" />
                  <span>{{ currentLang === 'km' ? (rec.badge_km || rec.badge) : rec.badge }}</span>
                </span>

                <h4 class="mt-2 font-bold text-sm text-slate-900 dark:text-white leading-snug">
                  {{ currentLang === 'km' ? (rec.title_km || rec.title) : rec.title }}
                </h4>
                <p class="text-xs text-slate-600 dark:text-slate-300 mt-1 leading-relaxed">
                  {{ currentLang === 'km' ? (rec.desc_km || rec.desc) : rec.desc }}
                </p>

                <div class="mt-3 flex items-center justify-end">
                  <Link
                    :href="rec.actionHref || '/student/my-courses/current'"
                    class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl text-xs font-bold transition-all"
                    :class="[
                      rec.type === 'next_lesson'
                        ? 'bg-[#7045F5] hover:bg-[#5b32e6] text-white shadow-[0_8px_18px_-10px_rgba(112,69,245,0.9)]'
                        : 'bg-white dark:bg-[#1e1f20] border border-slate-200 dark:border-[#2d2f31] text-slate-700 dark:text-slate-200 hover:border-[#7045F5] hover:text-[#7045F5] dark:hover:text-purple-300'
                    ]"
                  >
                    <span>{{ currentLang === 'km' ? (rec.actionLabel_km || rec.actionLabel) : rec.actionLabel }}</span>
                    <ArrowRight class="w-3.5 h-3.5 shrink-0" />
                  </Link>
                </div>
              </div>
            </div>

            <!-- AI Tutor 24/7 drawer -->
            <div class="relative pt-4 border-t border-slate-100 dark:border-white/5 space-y-3">
              <div class="flex items-center gap-2">
                <button
                  @click="toggleAiTutor"
                  type="button"
                  :aria-expanded="isAiChatExpanded"
                  class="flex-1 h-11 rounded-xl bg-gradient-to-r from-[#7045F5] via-[#6a3cf0] to-[#8b5cf6] hover:brightness-110 text-white font-bold text-[13px] shadow-[0_10px_22px_-10px_rgba(112,69,245,0.9)] flex items-center justify-center gap-2 transition-all active:scale-[0.98] cursor-pointer"
                >
                  <Bot class="w-4 h-4 shrink-0" />
                  <span>{{ currentLang === 'km' ? 'សួរ SPI AI Tutor 24/7' : 'Ask SPI AI Tutor 24/7' }}</span>
                </button>
                <Link
                  href="/student/ai-tutor/chat"
                  :title="currentLang === 'km' ? 'បើកទំព័រ AI Tutor ពេញលេញ' : 'Open full AI Tutor'"
                  :aria-label="currentLang === 'km' ? 'បើកទំព័រ AI Tutor ពេញលេញ' : 'Open full AI Tutor'"
                  class="w-11 h-11 inline-flex items-center justify-center rounded-xl bg-slate-100 dark:bg-white/5 hover:bg-violet-50 dark:hover:bg-violet-500/10 text-slate-600 dark:text-slate-300 hover:text-[#7045F5] transition-all shrink-0"
                >
                  <ArrowUpRight class="w-4 h-4" />
                </Link>
              </div>

              <div v-if="isAiChatExpanded" class="space-y-3 pt-1">
                <div v-if="aiMessages.length > 1" class="flex items-center justify-end">
                  <button
                    @click="resetAiChat"
                    type="button"
                    class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-400 hover:text-[#7045F5] transition-colors cursor-pointer"
                  >
                    <RotateCcw class="w-3 h-3" />
                    <span>{{ currentLang === 'km' ? 'សម្អាតសារ' : 'Clear chat' }}</span>
                  </button>
                </div>
                <div ref="aiChatStreamRef" class="space-y-2 max-h-56 overflow-y-auto pr-1 text-xs">
                  <div
                    v-for="(msg, idx) in aiMessages"
                    :key="idx"
                    :class="[
                      msg.role === 'user'
                        ? 'bg-[#7045F5] text-white rounded-2xl rounded-tr-md ml-6 p-2.5'
                        : 'bg-slate-50 dark:bg-white/[0.05] text-slate-800 dark:text-slate-100 rounded-2xl rounded-tl-md mr-4 p-3 border border-slate-200/60 dark:border-white/5',
                      'leading-relaxed'
                    ]"
                  >
                    <p class="whitespace-pre-wrap">{{ msg.text }}</p>
                  </div>

                  <div v-if="isAiTyping" class="p-2.5 rounded-2xl bg-violet-50 dark:bg-violet-500/10 text-[#7045F5] dark:text-purple-300 text-xs flex items-center gap-2 mr-4">
                    <Loader2 class="w-3.5 h-3.5 animate-spin shrink-0" />
                    <span>{{ currentLang === 'km' ? 'AI Tutor កំពុងវិភាគចម្លើយ...' : 'AI Tutor is thinking...' }}</span>
                  </div>
                </div>

                <div class="grid grid-cols-2 gap-1.5 text-[11px]">
                  <button
                    @click="handleSendAiPrompt(currentLang === 'km' ? 'ពន្យល់មេរៀននេះ' : 'Explain this lesson')"
                    type="button"
                    class="h-8 px-2.5 rounded-lg bg-slate-50 dark:bg-white/[0.04] hover:bg-violet-50 dark:hover:bg-violet-500/10 text-slate-700 dark:text-slate-200 border border-slate-200/80 dark:border-white/10 inline-flex items-center justify-center gap-1.5 font-medium cursor-pointer transition-colors"
                  >
                    <Lightbulb class="w-3.5 h-3.5 text-amber-500 shrink-0" />
                    <span class="truncate">{{ currentLang === 'km' ? 'ពន្យល់មេរៀននេះ' : 'Explain lesson' }}</span>
                  </button>
                  <button
                    @click="handleSendAiPrompt(currentLang === 'km' ? 'ផ្តល់ឧទាហរណ៍' : 'Give me an example')"
                    type="button"
                    class="h-8 px-2.5 rounded-lg bg-slate-50 dark:bg-white/[0.04] hover:bg-violet-50 dark:hover:bg-violet-500/10 text-slate-700 dark:text-slate-200 border border-slate-200/80 dark:border-white/10 inline-flex items-center justify-center gap-1.5 font-medium cursor-pointer transition-colors"
                  >
                    <PenLine class="w-3.5 h-3.5 text-[#7045F5] shrink-0" />
                    <span class="truncate">{{ currentLang === 'km' ? 'ផ្តល់ឧទាហរណ៍' : 'Give example' }}</span>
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
            </div>
          </section>

        </div>
      </div>
    </div>
  </StudentLayout>
</template>

<style scoped>
.no-scrollbar::-webkit-scrollbar {
  display: none;
}
.no-scrollbar {
  -ms-overflow-style: none;
  scrollbar-width: none;
}
@media (prefers-reduced-motion: reduce) {
  .student-dashboard :deep(*) {
    transition-duration: 0.01ms !important;
    animation-duration: 0.01ms !important;
    animation-iteration-count: 1 !important;
  }
}
</style>
