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
// Stat card look: a tinted icon chip and a progress bar colour per card type (light + dark).
const STAT_TONES: Record<string, { chip: string; bar: string }> = {
  enrolled: { chip: 'bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-300', bar: 'bg-violet-500' },
  in_progress: { chip: 'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300', bar: 'bg-blue-500' },
  completed: { chip: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300', bar: 'bg-emerald-500' },
  study_time: { chip: 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300', bar: 'bg-amber-500' },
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
      bgGradient: 'from-amber-400 to-yellow-500',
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
      bgGradient: 'from-blue-500 to-indigo-600',
      badgeBg: 'bg-blue-50/70 border-blue-200/60 dark:bg-blue-950/20 dark:border-blue-800/40',
      textColor: 'text-blue-600 dark:text-blue-400',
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
    <div class="student-dashboard space-y-6 pb-28 sm:pb-36 notranslate font-khmer" translate="no" style="padding-bottom: 112px;">
      
      <!-- SECTION A: WELCOME HEADER -->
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
      />

      <!-- SECTION B: LEARNING STATISTICS (4 CARDS ROW) -->
      <section :aria-busy="loading">
        <!-- Skeleton Loading -->
        <div
          v-if="loading && loadingStep === 'skeleton'"
          class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4"
        >
          <div
            v-for="n in 4"
            :key="n"
            class="relative overflow-hidden rounded-2xl bg-slate-200 dark:bg-[#1e1f20] p-4 flex flex-col justify-between min-h-[136px] animate-pulse border border-slate-300/60 dark:border-[#2d2f31]"
          >
            <div class="space-y-2">
              <div class="h-3 w-20 bg-white/70 rounded"></div>
              <div class="h-7 w-16 bg-white/80 rounded mt-2"></div>
              <div class="h-2.5 w-24 bg-white/60 rounded"></div>
            </div>
          </div>
        </div>

        <!-- Loaded 4 Stat Cards -->
        <div
          v-else
          class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4"
        >
          <Link
            v-for="(stat, idx) in statsCards"
            :key="stat.type"
            :href="stat.href"
            :style="{ animationDelay: `${idx * 60}ms` }"
            class="stat-card group relative flex flex-col gap-3 min-h-[136px] rounded-2xl p-4 sm:p-5 bg-white dark:bg-[#1e1f20] border border-slate-200/90 dark:border-[#2d2f31] shadow-2xs hover:shadow-md hover:border-[#7045F5]/40 dark:hover:border-[#7045F5]/50 transition-all duration-200 cursor-pointer"
          >
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs sm:text-sm font-semibold text-slate-600 dark:text-slate-300 leading-snug">{{ stat.title }}</span>
                <div :class="['w-9 h-9 rounded-xl flex items-center justify-center shrink-0 group-hover:scale-110 transition-transform', STAT_TONES[stat.type]?.chip]">
                  <!-- Book Open (Enrolled) -->
                  <svg v-if="stat.type === 'enrolled'" class="w-4.5 h-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
                    <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" />
                  </svg>
                  <!-- Graduation Cap (In Progress) -->
                  <svg v-else-if="stat.type === 'in_progress'" class="w-4.5 h-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
                    <path d="M6 12v5c3 3 9 3 12 0v-5" />
                  </svg>
                  <!-- Circle Check (Completed) -->
                  <svg v-else-if="stat.type === 'completed'" class="w-4.5 h-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10" />
                    <path d="m9 12 2 2 4-4" />
                  </svg>
                  <!-- Clock (Study Time) -->
                  <svg v-else class="w-4.5 h-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10" />
                    <polyline points="12 6 12 12 16 14" />
                  </svg>
                </div>
            </div>

            <!-- Number Value -->
            <h4 class="text-2xl sm:text-[32px] font-black text-slate-900 dark:text-white tabular-nums tracking-tight leading-none">
              {{ stat.value }}
            </h4>

            <!-- In progress / completed: share of enrolled courses; others: caption -->
            <div v-if="stat.type === 'in_progress' || stat.type === 'completed'" class="mt-auto space-y-1.5">
              <div class="flex items-center justify-between text-[11px] sm:text-xs text-slate-500 dark:text-slate-400">
                <span class="truncate">{{ stat.subtitle }}</span>
                <span class="font-semibold tabular-nums shrink-0">{{ statShare[stat.type] }}%</span>
              </div>
              <div class="h-1.5 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                <div :class="['h-full rounded-full transition-all duration-700', STAT_TONES[stat.type]?.bar]" :style="{ width: statShare[stat.type] + '%' }"></div>
              </div>
            </div>
            <p v-else class="mt-auto text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 font-medium truncate">
              {{ stat.subtitle }}
            </p>
          </Link>
        </div>
      </section>

      <!-- QUICK ACTIONS BAR (1-click smooth navigation + live DB refresh) -->
      <div class="bg-transparent border-0 rounded-none px-0 py-0 flex items-center justify-between gap-3 flex-wrap">
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar">
          <Link
            :href="continueCourseData?.href || '/student/my-courses/current'"
            class="inline-flex items-center gap-2 h-11 px-5 rounded-xl bg-[#7045F5] hover:bg-[#5b32e6] text-white text-[13px] font-bold shadow-xs hover:shadow-md active:scale-[0.98] transition-all whitespace-nowrap shrink-0"
          >
            <Play class="w-3.5 h-3.5 fill-current shrink-0" />
            <span>{{ currentLang === 'km' ? 'បន្តមេរៀន' : 'Resume Lesson' }}</span>
          </Link>
          <Link
            href="/student/browse"
            class="inline-flex items-center gap-2 h-11 px-4 rounded-xl bg-white dark:bg-[#1e1f20] border border-slate-200 dark:border-[#2d2f31] hover:border-[#7045F5] text-slate-700 dark:text-slate-200 hover:text-[#7045F5] text-[13px] font-semibold shadow-2xs active:scale-[0.98] transition-all whitespace-nowrap shrink-0"
          >
            <Search class="w-3.5 h-3.5 text-slate-500 dark:text-slate-400 shrink-0" />
            <span>{{ currentLang === 'km' ? 'ស្វែងរកវគ្គសិក្សា' : 'Browse Courses' }}</span>
          </Link>
          <Link
            href="/student/quizzes/practice"
            class="inline-flex items-center gap-2 h-11 px-4 rounded-xl bg-white dark:bg-[#1e1f20] border border-slate-200 dark:border-[#2d2f31] hover:border-[#7045F5] text-slate-700 dark:text-slate-200 hover:text-[#7045F5] text-[13px] font-semibold shadow-2xs active:scale-[0.98] transition-all whitespace-nowrap shrink-0"
          >
            <ClipboardCheck class="w-3.5 h-3.5 text-slate-500 dark:text-slate-400 shrink-0" />
            <span>{{ currentLang === 'km' ? 'អនុវត្ត Quiz' : 'Practice Quiz' }}</span>
          </Link>
          <Link
            href="/student/content"
            class="inline-flex items-center gap-2 h-11 px-4 rounded-xl bg-white dark:bg-[#1e1f20] border border-slate-200 dark:border-[#2d2f31] hover:border-[#7045F5] text-slate-700 dark:text-slate-200 hover:text-[#7045F5] text-[13px] font-semibold shadow-2xs active:scale-[0.98] transition-all whitespace-nowrap shrink-0"
          >
            <BookOpen class="w-3.5 h-3.5 text-slate-500 dark:text-slate-400 shrink-0" />
            <span>{{ currentLang === 'km' ? 'ឯកសារមេរៀន' : 'Materials' }}</span>
          </Link>
          <Link
            href="/student/ai-tutor/chat"
            class="inline-flex items-center gap-2 h-11 px-4 rounded-xl bg-white dark:bg-[#1e1f20] border border-slate-200 dark:border-[#2d2f31] hover:border-[#7045F5] text-slate-700 dark:text-slate-200 hover:text-[#7045F5] text-[13px] font-semibold shadow-2xs active:scale-[0.98] transition-all whitespace-nowrap shrink-0"
          >
            <Bot class="w-3.5 h-3.5 text-[#7045F5] shrink-0" />
            <span>{{ currentLang === 'km' ? 'AI Tutor 24/7' : 'AI Tutor 24/7' }}</span>
          </Link>
        </div>

        <button
          @click="refreshDashboard"
          :disabled="isRefreshing"
          type="button"
          class="inline-flex items-center gap-1.5 h-11 px-4 rounded-xl border text-[13px] font-semibold shadow-2xs active:scale-[0.97] transition-all cursor-pointer disabled:opacity-60 shrink-0"
          :class="justSynced
            ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800/50 text-emerald-700 dark:text-emerald-300'
            : 'bg-white dark:bg-[#1e1f20] border-slate-200 dark:border-[#2d2f31] hover:border-[#7045F5] text-slate-500 dark:text-slate-300 hover:text-[#7045F5]'"
          :title="currentLang === 'km' ? 'ផ្ទុកទិន្នន័យថ្មីពី Database' : 'Refresh live data'"
        >
          <Check v-if="justSynced && !isRefreshing" class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" />
          <RefreshCw
            v-else
            class="w-3.5 h-3.5 transition-transform"
            :class="{ 'animate-spin text-[#7045F5]': isRefreshing }"
          />
          <span>{{
            isRefreshing
              ? (currentLang === 'km' ? 'កំពុងផ្ទុក...' : 'Syncing...')
              : justSynced
                ? (currentLang === 'km' ? 'បានធ្វើបច្ចុប្បន្នភាព' : 'Synced')
                : (currentLang === 'km' ? 'ផ្ទុកឡើងវិញ' : 'Refresh')
          }}</span>
        </button>
      </div>

      <!-- 2-COLUMN MAIN CONTENT (SECTIONS C, D, E, F) -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-start">
        
        <!-- LEFT COLUMN (lg:col-span-8) -->
        <div class="lg:col-span-8 space-y-6 min-w-0">
          
          <!-- SECTION C: CONTINUE LEARNING (បន្តការសិក្សា) -->
          <div class="space-y-3">
            <div class="flex items-center justify-between gap-3">
              <h2 class="text-lg sm:text-xl font-bold text-slate-900 dark:text-slate-100">
                <span>{{ currentLang === 'km' ? 'បន្តការសិក្សា' : 'Continue Learning' }}</span>
              </h2>
              <Link href="/student/my-courses/current" class="text-sm font-semibold text-[#7045F5] dark:text-purple-300 hover:underline">
                {{ currentLang === 'km' ? 'មើលទាំងអស់ →' : 'View all →' }}
              </Link>
            </div>

            <!-- Continue Learning Card -->
            <div
              v-if="continueCourseData"
              class="bg-white dark:bg-[#1e1f20] border border-slate-200/90 dark:border-[#2d2f31] rounded-[22px] p-4 sm:p-5 shadow-xs hover:shadow-lg transition-all duration-300 flex flex-col md:flex-row md:items-stretch gap-5 sm:gap-6 relative overflow-hidden group"
            >
              <!-- 4:3 Thumbnail -->
              <Link :href="continueCourseData.href" class="relative w-full md:w-72 h-44 md:h-auto md:min-h-[200px] rounded-2xl overflow-hidden shrink-0 bg-slate-900 shadow-sm border border-slate-100 dark:border-white/10 group-hover:scale-[1.01] transition-transform">
                <img
                  :src="continueCourseData.thumbnail || DEFAULT_COURSE_THUMB"
                  :alt="continueCourseData.title"
                  fetchpriority="high"
                  decoding="async"
                  @error="handleCourseImgError"
                  class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                />
                <div class="absolute inset-0 bg-black/0 group-hover:bg-black/25 transition-colors duration-300 flex items-center justify-center pointer-events-none">
                  <span class="w-11 h-11 rounded-full bg-white/95 text-[#7045F5] shadow-lg flex items-center justify-center opacity-0 group-hover:opacity-100 scale-90 group-hover:scale-100 transition-all duration-300">
                    <Play class="w-4.5 h-4.5 fill-current ml-0.5" />
                  </span>
                </div>
                <span
                  class="absolute top-2.5 left-2.5 px-2.5 py-1 rounded-lg text-[10.5px] font-bold shadow-sm backdrop-blur-md border inline-flex items-center gap-1.5"
                  :class="continueCourseData.progress === 100
                    ? 'bg-white/95 dark:bg-slate-900/90 text-emerald-700 dark:text-emerald-300 border-emerald-200/80 dark:border-emerald-500/30'
                    : 'bg-white/95 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 border-slate-200/80 dark:border-white/15'"
                >
                  <template v-if="continueCourseData.progress === 100">
                    <CheckCircle2 class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400 shrink-0" />
                    <span>{{ currentLang === 'km' ? 'បានបញ្ចប់' : 'Completed' }}</span>
                  </template>
                  <template v-else>
                    <BookOpen class="w-3.5 h-3.5 text-[#7045F5] dark:text-purple-400 shrink-0" />
                    <span>{{ currentLang === 'km' ? 'កំពុងសិក្សា' : 'In Progress' }}</span>
                  </template>
                </span>
              </Link>

              <!-- Course Info & Progress -->
              <div class="flex-1 w-full space-y-3 min-w-0">
                <div class="space-y-1">
                  <h3 class="text-lg sm:text-xl font-bold text-slate-900 dark:text-white leading-snug line-clamp-2">
                    <Link :href="continueCourseData.href" class="hover:text-[#7045F5] transition-colors">
                      {{ currentLang === 'km' ? (continueCourseData.title_kh || continueCourseData.title) : continueCourseData.title }}
                    </Link>
                  </h3>
                  
                  <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500 dark:text-slate-400 font-medium">
                    <span class="flex items-center gap-1.5">
                      <svg class="w-3.5 h-3.5 text-[#7045F5]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                      </svg>
                      <span>{{ currentLang === 'km' ? (continueCourseData.major_kh || continueCourseData.major_name || continueCourseData.chapter_kh || continueCourseData.chapter) : (continueCourseData.major_name || continueCourseData.chapter) }}</span>
                    </span>
                    <span class="flex items-center gap-1.5">
                      <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                      </svg>
                      <span>{{ currentLang === 'km' ? 'គ្រូបង្រៀន: ' : 'Instructor: ' }}{{ currentLang === 'km' ? (continueCourseData.teacher_kh || continueCourseData.teacher) : continueCourseData.teacher }}</span>
                    </span>
                  </div>
                </div>

                <!-- Next Incomplete Lesson Highlight -->
                <div class="p-3 rounded-2xl bg-slate-50 dark:bg-white/[0.04] border border-slate-200/80 dark:border-[#2d2f31] flex items-center gap-3">
                  <span class="w-9 h-9 rounded-xl bg-[#7045F5]/10 dark:bg-[#7045F5]/20 text-[#7045F5] dark:text-purple-300 flex items-center justify-center shrink-0">
                    <Play class="w-4 h-4 fill-current ml-0.5" />
                  </span>
                  <div class="min-w-0 flex-1">
                    <div class="text-[11px] text-slate-500 dark:text-slate-400">
                      {{ currentLang === 'km' ? 'មេរៀនបន្ទាប់' : 'Next lesson' }}
                    </div>
                    <div class="text-sm font-semibold text-slate-800 dark:text-slate-100 truncate">
                      {{ currentLang === 'km' ? (continueCourseData.lastLesson_kh || continueCourseData.lastLesson) : continueCourseData.lastLesson }}
                    </div>
                  </div>
                  <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 tabular-nums shrink-0">
                    {{ continueCourseData.timeLeft || '15:00' }}
                  </span>
                </div>

                <!-- Progress Bar -->
                <div class="space-y-1.5">
                  <div class="flex items-center justify-between text-xs font-semibold">
                    <span class="text-slate-700 dark:text-slate-300">{{ currentLang === 'km' ? 'វឌ្ឍនភាពសិក្សា' : 'Course Progress' }}</span>
                    <span class="text-[#7045F5] dark:text-purple-400 font-black tabular-nums">{{ continueCourseData.progress }}%</span>
                  </div>
                  <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                    <div
                      class="h-full rounded-full transition-all duration-900 ease-out"
                      :class="continueCourseData.progress === 100 ? 'bg-emerald-500' : 'bg-[#7045F5]'"
                      :style="{ width: continueCourseData.progress + '%' }"
                    ></div>
                  </div>
                </div>

                <!-- Footer details + CTA Button -->
                <div class="pt-1 flex flex-wrap items-center justify-between gap-3">
                  <div class="flex items-center gap-4 text-xs text-slate-500 dark:text-slate-400 font-medium">
                    <span class="inline-flex items-center gap-1.5">
                      <Layers class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                      <span>{{ continueCourseData.lessons_done || 0 }} / {{ continueCourseData.lessons_total || 0 }} {{ currentLang === 'km' ? 'មេរៀន' : 'Lessons' }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                      <Clock class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                      <span>{{ currentLang === 'km' ? 'ចូលរៀនថ្មីៗ: ' : 'Last accessed: ' }}{{ currentLang === 'km' ? (continueCourseData.last_accessed_km || continueCourseData.last_accessed || 'ថ្មីៗនេះ') : (continueCourseData.last_accessed || 'Recently') }}</span>
                    </span>
                  </div>

                  <Link
                    :href="continueCourseData.href"
                    class="h-11 px-5 rounded-xl bg-[#7045F5] hover:bg-[#5b32e6] text-white font-bold text-[13px] shadow-md shadow-purple-500/20 flex items-center gap-2 active:scale-95 transition-all cursor-pointer whitespace-nowrap shrink-0"
                  >
                    <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24">
                      <polygon points="5 3 19 12 5 21 5 3"></polygon>
                    </svg>
                    <span>{{ continueCourseData.progress === 100 ? (currentLang === 'km' ? 'ពិនិត្យវគ្គសិក្សា' : 'Review Course') : (currentLang === 'km' ? 'បន្តការសិក្សា' : 'Continue Learning') }}</span>
                  </Link>
                </div>
              </div>
            </div>

            <!-- Empty State when no courses in progress -->
            <div v-else class="rounded-2xl bg-white dark:bg-[#1e1f20] border border-dashed border-slate-200 dark:border-[#2d2f31] p-8 text-center space-y-3">
              <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">
                {{ currentLang === 'km' ? 'មិនទាន់មានវគ្គសិក្សាកំពុងរៀននៅឡើយទេ។' : 'No active courses in progress yet.' }}
              </p>
              <Link href="/student/browse" class="inline-flex items-center gap-1.5 px-5 py-2 rounded-full bg-[#7045F5] text-white text-xs font-bold shadow-md hover:bg-[#5b32e6] transition-all">
                <span>{{ currentLang === 'km' ? 'ស្វែងរកវគ្គសិក្សា' : 'Browse Courses' }}</span>
                <ArrowRight class="w-3.5 h-3.5" />
              </Link>
            </div>
          </div>

          <!-- SECTION C2: MY COURSES GRID (វគ្គសិក្សារបស់ខ្ញុំ) -->
          <div class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
              <div class="flex flex-wrap items-center gap-2.5">
                <div class="flex items-center gap-2">
                  <div class="w-7 h-7 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
                      <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" />
                    </svg>
                  </div>
                  <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">
                    {{ currentLang === 'km' ? 'វគ្គសិក្សារបស់ខ្ញុំ' : 'My Courses' }}
                  </h2>
                </div>

                <!-- Course Filter Pills -->
                <div class="flex items-center gap-1.5 ml-0 sm:ml-2">
                  <button
                    @click="selectCourseFilter('in_progress')"
                    type="button"
                    :class="[
                      selectedCourseFilter === 'in_progress'
                        ? 'bg-[#7045F5] text-white shadow-xs font-bold'
                        : 'bg-slate-100 dark:bg-[#282a2c] text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-[#323538]',
                      'px-3 py-1 rounded-full text-xs transition-all cursor-pointer'
                    ]"
                  >
                    {{ currentLang === 'km' ? 'កំពុងសិក្សា' : 'In Progress' }} ({{ inProgressCoursesCount }})
                  </button>
                  <button
                    @click="selectCourseFilter('completed')"
                    type="button"
                    :class="[
                      selectedCourseFilter === 'completed'
                        ? 'bg-[#7045F5] text-white shadow-xs font-bold'
                        : 'bg-slate-100 dark:bg-[#282a2c] text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-[#323538]',
                      'px-3 py-1 rounded-full text-xs transition-all cursor-pointer'
                    ]"
                  >
                    {{ currentLang === 'km' ? 'បានបញ្ចប់' : 'Completed' }} ({{ completedCoursesCount }})
                  </button>
                  <button
                    @click="selectCourseFilter('all')"
                    type="button"
                    :class="[
                      selectedCourseFilter === 'all'
                        ? 'bg-[#7045F5] text-white shadow-xs font-bold'
                        : 'bg-slate-100 dark:bg-[#282a2c] text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-[#323538]',
                      'px-3 py-1 rounded-full text-xs transition-all cursor-pointer'
                    ]"
                  >
                    {{ currentLang === 'km' ? 'ទាំងអស់' : 'All' }} ({{ totalCoursesCount }})
                  </button>
                </div>
              </div>

              <Link
                href="/student/my-courses/enrolled"
                class="inline-flex items-center gap-0.5 text-xs font-bold text-[#7045F5] hover:underline self-start sm:self-auto"
              >
                <span>{{ currentLang === 'km' ? 'មើលវគ្គសិក្សាទាំងអស់' : 'View All Courses' }}</span>
                <ChevronRight class="w-3.5 h-3.5" />
              </Link>
            </div>

            <!-- Filtered Courses Grid -->
            <div v-if="filteredCourses.length > 0" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
              <div
                v-for="course in filteredCourses.slice(0, 6)"
                :key="course.id"
                class="bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-white/[0.08] hover:border-[#7045F5] rounded-2xl overflow-hidden shadow-xs hover:shadow-lg hover:-translate-y-0.5 transition-all duration-200 flex flex-col justify-between group"
              >
                <div>
                  <Link :href="course.continue_url || course.href" class="block relative h-32 bg-slate-900 overflow-hidden">
                    <img
                      :src="course.thumbnail || DEFAULT_COURSE_THUMB"
                      :alt="course.title"
                      loading="lazy"
                      decoding="async"
                      @error="handleCourseImgError"
                      class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                    />
                    <div class="absolute inset-0 bg-gradient-to-t from-black/40 via-transparent to-black/15 pointer-events-none"></div>
                    <span
                      class="absolute top-2.5 left-2.5 px-2.5 py-1 rounded-lg text-[10.5px] font-bold shadow-sm backdrop-blur-md border inline-flex items-center gap-1.5"
                      :class="[
                        course.status === 'completed'
                          ? 'bg-white/95 dark:bg-slate-900/90 text-emerald-700 dark:text-emerald-300 border-emerald-200/80 dark:border-emerald-500/30'
                          : course.status === 'in_progress'
                            ? 'bg-white/95 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 border-slate-200/80 dark:border-white/15'
                            : course.status === 'no_content'
                              ? 'bg-white/95 dark:bg-slate-900/90 text-amber-700 dark:text-amber-300 border-amber-200/80 dark:border-amber-500/30'
                              : 'bg-white/95 dark:bg-slate-900/90 text-slate-700 dark:text-slate-300 border-slate-200/80 dark:border-white/15'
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
                  </Link>

                  <div class="p-4 space-y-2.5">
                    <div>
                      <p class="text-[11px] font-semibold text-[#7045F5] dark:text-purple-300 truncate">
                        {{ currentLang === 'km' ? (course.major_kh || course.major_name) : (course.major_name || course.major_kh) }}
                      </p>
                      <h3 class="font-bold text-sm text-slate-900 dark:text-white line-clamp-1 group-hover:text-[#7045F5] transition-colors mt-0.5">
                        <Link :href="course.continue_url || course.href">
                          {{ currentLang === 'km' ? (course.title_kh || course.title) : course.title }}
                        </Link>
                      </h3>
                      <p class="text-xs text-slate-500 dark:text-slate-400 truncate mt-0.5">
                        {{ currentLang === 'km' ? (course.teacher_kh || course.teacher) : course.teacher }}
                      </p>
                    </div>

                    <div class="space-y-1">
                      <div class="flex items-center justify-between text-[11px] font-semibold">
                        <span class="text-slate-500 dark:text-slate-400">
                          {{ course.lessons_done ?? 0 }}/{{ course.lessons_total ?? 0 }} {{ currentLang === 'km' ? 'មេរៀន' : 'lessons' }}
                        </span>
                        <span class="text-[#7045F5] font-bold tabular-nums">{{ course.progress }}%</span>
                      </div>
                      <div class="w-full h-1.5 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                        <div
                          class="h-full rounded-full transition-all duration-500"
                          :class="course.progress === 100 ? 'bg-emerald-500' : 'bg-gradient-to-r from-[#7045F5] to-indigo-500'"
                          :style="{ width: `${course.progress}%` }"
                        ></div>
                      </div>
                    </div>
                  </div>
                </div>

                <div class="px-4 pb-4 pt-1 flex items-center justify-between gap-2">
                  <Link
                    :href="course.overview_url || `/student/courses/${course.id}/overview`"
                    class="text-xs font-semibold text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200 transition-colors"
                  >
                    {{ currentLang === 'km' ? 'ទិដ្ឋភាពទូទៅ' : 'Overview' }}
                  </Link>
                  <Link
                    :href="course.continue_url || course.href"
                    class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-full bg-[#7045F5]/10 hover:bg-[#7045F5] text-[#7045F5] hover:text-white font-bold text-xs transition-all"
                  >
                    <span>{{ course.progress === 100 ? (currentLang === 'km' ? 'ពិនិត្យឡើងវិញ' : 'Review') : (currentLang === 'km' ? 'ចូលរៀន' : 'Continue') }}</span>
                    <ArrowRight v-if="course.progress !== 100" class="w-3.5 h-3.5 shrink-0" />
                  </Link>
                </div>
              </div>
            </div>

            <!-- Empty state for filtered courses -->
            <div v-else class="rounded-2xl bg-white dark:bg-[#1e1f20] border border-dashed border-slate-200 dark:border-[#2d2f31] p-6 text-center text-xs text-slate-500 space-y-2">
              <p class="font-semibold text-slate-700 dark:text-slate-300">
                {{ currentLang === 'km' ? 'មិនមានវគ្គសិក្សាក្នុងប្រភេទនេះទេ។' : 'No courses found in this category.' }}
              </p>
              <Link href="/student/browse" class="inline-flex items-center gap-1 text-[#7045F5] font-bold hover:underline">
                <span>{{ currentLang === 'km' ? 'ស្វែងរកវគ្គសិក្សាថ្មី' : 'Browse Course Catalog' }}</span>
                <ArrowRight class="w-3.5 h-3.5" />
              </Link>
            </div>
          </div>



          <!-- SECTION E: RECENT LEARNING ACTIVITY (សកម្មភាពសិក្សាថ្មីៗ) -->
          <div class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
              <div class="flex flex-wrap items-center gap-2.5">
                <div class="flex items-center gap-2">
                  <div class="w-7 h-7 rounded-lg bg-purple-50 text-[#7045F5] flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <circle cx="12" cy="12" r="10" />
                      <polyline points="12 6 12 12 16 14" />
                    </svg>
                  </div>
                  <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">
                    {{ currentLang === 'km' ? 'សកម្មភាពសិក្សាថ្មីៗ' : 'Recent Learning Activity' }}
                  </h2>
                </div>

                <!-- Filter Pills -->
                <div class="flex items-center gap-1.5 ml-0 sm:ml-2">
                  <button
                    @click="selectedActivityFilter = 'all'"
                    type="button"
                    :class="[
                      selectedActivityFilter === 'all'
                        ? 'bg-[#7045F5] text-white shadow-xs font-bold'
                        : 'bg-slate-100 dark:bg-[#282a2c] text-slate-600 dark:text-slate-300 hover:bg-slate-200',
                      'px-3 py-1 rounded-full text-xs transition-all cursor-pointer'
                    ]"
                  >
                    <span>{{ currentLang === 'km' ? 'ទាំងអស់' : 'All' }}</span>
                  </button>
                  <button
                    @click="selectedActivityFilter = 'lesson'"
                    type="button"
                    :class="[
                      selectedActivityFilter === 'lesson'
                        ? 'bg-[#7045F5] text-white shadow-xs font-bold'
                        : 'bg-slate-100 dark:bg-[#282a2c] text-slate-600 dark:text-slate-300 hover:bg-slate-200',
                      'px-3 py-1 rounded-full text-xs transition-all cursor-pointer'
                    ]"
                  >
                    <span>{{ currentLang === 'km' ? 'មេរៀន' : 'Lessons' }}</span>
                  </button>
                  <button
                    @click="selectedActivityFilter = 'quiz'"
                    type="button"
                    :class="[
                      selectedActivityFilter === 'quiz'
                        ? 'bg-[#7045F5] text-white shadow-xs font-bold'
                        : 'bg-slate-100 dark:bg-[#282a2c] text-slate-600 dark:text-slate-300 hover:bg-slate-200',
                      'px-3 py-1 rounded-full text-xs transition-all cursor-pointer'
                    ]"
                  >
                    <span>Quiz</span>
                  </button>
                  <button
                    @click="selectedActivityFilter = 'assignment'"
                    type="button"
                    :class="[
                      selectedActivityFilter === 'assignment'
                        ? 'bg-[#7045F5] text-white shadow-xs font-bold'
                        : 'bg-slate-100 dark:bg-[#282a2c] text-slate-600 dark:text-slate-300 hover:bg-slate-200',
                      'px-3 py-1 rounded-full text-xs transition-all cursor-pointer'
                    ]"
                  >
                    <span>{{ currentLang === 'km' ? 'កិច្ចការ' : 'Assignments' }}</span>
                  </button>
                </div>
              </div>

              <Link
                href="/student/progress/learning-time"
                class="inline-flex items-center gap-0.5 text-xs font-bold text-[#7045F5] hover:underline self-start sm:self-auto"
              >
                <span>{{ currentLang === 'km' ? 'មើលប្រវត្តិទាំងអស់' : 'View Full History' }}</span>
                <ChevronRight class="w-3.5 h-3.5" />
              </Link>
            </div>

            <!-- Activity Items Grid -->
            <div v-if="filteredRecentActivities.length > 0" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
              <Link
                v-for="act in filteredRecentActivities"
                :key="act.id"
                :href="act.href"
                class="bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-white/[0.08] hover:border-[#7045F5] rounded-2xl p-4 shadow-xs hover:shadow-md transition-all duration-200 flex flex-col justify-between group cursor-pointer"
              >
                <div class="flex items-start gap-3">
                  <!-- Type Icon -->
                  <div
                    class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 shadow-xs transition-transform group-hover:scale-105"
                    :class="[
                      act.type === 'quiz'
                        ? 'bg-purple-100 text-[#7045F5] dark:bg-purple-950/40 dark:text-purple-300'
                        : act.type === 'assignment'
                          ? 'bg-blue-100 text-blue-600 dark:bg-blue-950/40 dark:text-blue-300'
                          : 'bg-indigo-100 text-indigo-600 dark:bg-indigo-950/40 dark:text-indigo-300'
                    ]"
                  >
                    <!-- Quiz icon -->
                    <svg v-if="act.type === 'quiz'" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <circle cx="12" cy="12" r="10" />
                      <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3" />
                      <line x1="12" y1="17" x2="12.01" y2="17" />
                    </svg>
                    <!-- Assignment icon -->
                    <svg v-else-if="act.type === 'assignment'" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
                      <rect x="8" y="2" width="8" height="4" rx="1" ry="1" />
                    </svg>
                    <!-- Lesson Play icon -->
                    <svg v-else class="w-4.5 h-4.5 ml-0.5 fill-current" viewBox="0 0 24 24">
                      <polygon points="5 3 19 12 5 21 5 3"></polygon>
                    </svg>
                  </div>

                  <div class="flex-1 min-w-0 space-y-1">
                    <div class="flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400 font-medium">
                      <span>{{ currentLang === 'km' ? (act.category_km || (act.type === 'quiz' ? 'កម្រងសំណួរ' : act.type === 'assignment' ? 'កិច្ចការ' : 'មេរៀន')) : (act.category || (act.type === 'quiz' ? 'Quiz' : act.type === 'assignment' ? 'Assignment' : 'Lesson')) }}</span>
                      <span>{{ currentLang === 'km' ? (act.time_km || act.time) : act.time }}</span>
                    </div>
                    <h4 class="font-bold text-xs sm:text-sm text-slate-900 dark:text-white line-clamp-2 min-h-[2.2rem] group-hover:text-[#7045F5] transition-colors leading-snug">
                      {{ act.cleanTitle }}
                    </h4>
                    <p class="text-xs text-slate-500 dark:text-slate-400 truncate">
                      {{ currentLang === 'km' ? (act.course_km || act.course) : act.course }}
                    </p>
                  </div>
                </div>

                <!-- Progress / Status Footer -->
                <div class="pt-3 border-t border-slate-100 dark:border-white/5 mt-3">
                  <div v-if="act.type === 'quiz'" class="flex items-center justify-between text-[11px]">
                    <span class="text-slate-500">{{ currentLang === 'km' ? 'លទ្ធផល Quiz' : 'Quiz Score' }}</span>
                    <span class="font-bold text-purple-600 dark:text-purple-400">{{ act.score || (act.progress + '%') }}</span>
                  </div>
                  <div v-else-if="act.type === 'assignment'" class="flex items-center justify-between text-[11px]">
                    <span class="text-slate-500">{{ currentLang === 'km' ? 'ស្ថានភាពកិច្ចការ' : 'Status' }}</span>
                    <span class="font-bold text-blue-600 dark:text-blue-400">{{ currentLang === 'km' ? (act.status_km || 'បានប្រគល់') : (act.status || 'Submitted') }}</span>
                  </div>
                  <div v-else class="space-y-1">
                    <div class="flex items-center justify-between text-[11px] text-slate-500">
                      <span>{{ currentLang === 'km' ? 'វឌ្ឍនភាព' : 'Progress' }}</span>
                      <span class="font-bold text-slate-700 dark:text-slate-300">{{ act.progress }}% {{ currentLang === 'km' ? 'បានមើល' : 'watched' }}</span>
                    </div>
                    <div class="w-full h-1 bg-slate-100 dark:bg-white/10 rounded-full overflow-hidden">
                      <div
                        class="h-full bg-gradient-to-r from-purple-600 to-indigo-600 rounded-full"
                        :style="{ width: `${act.progress}%` }"
                      ></div>
                    </div>
                  </div>
                </div>
              </Link>
            </div>

            <!-- Empty State for Recent Activities -->
            <div v-else class="rounded-2xl bg-white dark:bg-[#1e1f20] border border-dashed border-slate-200 dark:border-[#2d2f31] p-8 text-center text-xs text-slate-500 space-y-2">
              <p class="font-semibold text-slate-700 dark:text-slate-300">
                {{ currentLang === 'km' ? 'មិនទាន់មានសកម្មភាពថ្មីៗនៅឡើយទេ។' : 'No recent learning activity yet.' }}
              </p>
              <p>
                {{ currentLang === 'km' ? 'ចាប់ផ្តើមរៀនមេរៀន ឬធ្វើ Quiz ដើម្បីតាមដានវឌ្ឍនភាពរបស់អ្នក!' : 'Start a lesson or take a quiz to track your progress!' }}
              </p>
            </div>
          </div>

          <!-- SECTION E2: ACHIEVEMENTS & MILESTONES (សមិទ្ធផល និងមេដាយ) -->
          <div class="space-y-3.5">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-lg bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                  <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6" />
                    <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18" />
                    <path d="M4 22h16" />
                    <path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22" />
                    <path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22" />
                    <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z" />
                  </svg>
                </div>
                <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">
                  {{ currentLang === 'km' ? 'សមិទ្ធផល និងមេដាយ' : 'Achievements & Milestones' }}
                </h2>
              </div>
              <Link
                href="/student/progress/achievements"
                class="inline-flex items-center gap-0.5 text-xs font-bold text-[#7045F5] hover:underline"
              >
                <span>{{ currentLang === 'km' ? 'មើលទាំងអស់' : 'View All' }}</span>
                <ChevronRight class="w-3.5 h-3.5" />
              </Link>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
              <Link
                v-for="ach in achievementsList"
                :key="ach.id"
                :href="ach.href"
                :class="[
                  'relative rounded-2xl p-3.5 border transition-all duration-200 hover:shadow-md hover:-translate-y-0.5 flex flex-col items-center text-center gap-2 group',
                  ach.badgeBg
                ]"
              >
                <span
                  v-if="ach.unlocked"
                  class="absolute top-2 right-2 w-4 h-4 rounded-full bg-emerald-500 text-white flex items-center justify-center shadow-2xs"
                  :title="currentLang === 'km' ? 'បានដោះសោ' : 'Unlocked'"
                >
                  <Check class="w-2.5 h-2.5 stroke-[3]" />
                </span>
                <div :class="['w-10 h-10 rounded-xl bg-gradient-to-br text-white flex items-center justify-center shadow-sm group-hover:scale-105 transition-transform', ach.bgGradient]">
                  <Trophy v-if="ach.type === 'trophy'" class="w-5 h-5" />
                  <Star v-else-if="ach.type === 'star'" class="w-5 h-5" />
                  <Flame v-else-if="ach.type === 'book'" class="w-5 h-5" />
                  <Award v-else class="w-5 h-5" />
                </div>
                <div class="min-w-0 w-full">
                  <div :class="['text-lg font-black tabular-nums leading-tight', ach.textColor]">{{ ach.value }}</div>
                  <div class="text-[11px] font-bold text-slate-700 dark:text-slate-300 truncate mt-0.5">{{ ach.title }}</div>
                  <div v-if="ach.sub" class="text-[10px] text-slate-500 dark:text-slate-400 truncate mt-0.5">{{ ach.sub }}</div>
                </div>
              </Link>
            </div>
          </div>

          <!-- SECTION G: LEARNING ANALYTICS & QUIZ PERFORMANCE (Balanced 2-pane card in Left Column) -->
          <div class="bg-white dark:bg-[#1e1f20] border border-slate-200/90 dark:border-[#2d2f31] rounded-2xl p-5 shadow-xs space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-white/5 pb-3">
              <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                  <BarChart3 class="w-4 h-4" />
                </div>
                <div>
                  <h3 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white leading-tight">
                    {{ currentLang === 'km' ? 'ការវិភាគការសិក្សា (៧ ថ្ងៃ)' : 'Learning Analytics (7D)' }}
                  </h3>
                  <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    {{ currentLang === 'km' ? 'សង្ខេបពេលវេលាសិក្សា និងលទ្ធផលកម្រងសំណួរ' : 'Study time distribution & quiz performance summary' }}
                  </p>
                </div>
              </div>
              <div class="flex items-center gap-3">
                <div class="hidden sm:flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-50 dark:bg-[#131314] border border-slate-200/80 dark:border-white/10 text-xs">
                  <span class="text-slate-500 dark:text-slate-400 font-medium">{{ currentLang === 'km' ? 'មធ្យមប្រចាំថ្ងៃ៖' : 'Daily Avg:' }}</span>
                  <span class="font-black text-slate-900 dark:text-white tabular-nums">{{ props.studyTimeBreakdown?.dailyAverage || '0h / day' }}</span>
                </div>
                <Link href="/student/progress/overview" class="inline-flex items-center gap-0.5 text-xs text-[#7045F5] hover:underline font-bold shrink-0">
                  <span>{{ currentLang === 'km' ? 'លម្អិត' : 'Details' }}</span>
                  <ChevronRight class="w-3.5 h-3.5" />
                </Link>
              </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-5 items-start">
              <!-- Left Pane: 7-Day Activity Chart + Study Breakdown Bars -->
              <div class="md:col-span-7 space-y-4">
                <div class="flex sm:hidden items-center justify-between text-xs">
                  <span class="text-slate-500 dark:text-slate-400 font-medium">
                    {{ currentLang === 'km' ? 'មធ្យមប្រចាំថ្ងៃ' : 'Daily Average' }}
                  </span>
                  <span class="font-black text-slate-900 dark:text-white tabular-nums">
                    {{ props.studyTimeBreakdown?.dailyAverage || '0h / day' }}
                  </span>
                </div>

                <!-- Interactive 7-Day Study Activity Bar Chart -->
                <div
                  v-if="studySeries.length > 0"
                  class="rounded-xl bg-slate-50/80 dark:bg-[#131314] border border-slate-100 dark:border-white/5 p-3"
                >
                  <div class="flex items-center justify-between mb-2">
                    <span class="text-[11px] font-bold text-slate-600 dark:text-slate-300">
                      {{ currentLang === 'km' ? 'សកម្មភាពសិក្សា ៧ ថ្ងៃចុងក្រោយ' : 'Last 7 Days Activity' }}
                    </span>
                    <span class="text-[11px] font-bold text-[#7045F5] dark:text-purple-300 tabular-nums">
                      {{
                        hoveredDayIdx !== null && studySeries[hoveredDayIdx]
                          ? `${currentLang === 'km' ? (studySeries[hoveredDayIdx].label_km || studySeries[hoveredDayIdx].label) : studySeries[hoveredDayIdx].label}: ${studySeries[hoveredDayIdx].formatted}`
                          : (props.studyTimeBreakdown?.total || '0h 0m')
                      }}
                    </span>
                  </div>
                  <div class="grid grid-cols-7 gap-2 items-end h-20 pt-2">
                    <div
                      v-for="(pt, idx) in studySeries"
                      :key="pt.date || idx"
                      class="flex flex-col items-center gap-1.5 h-full justify-end group cursor-pointer"
                      @mouseenter="hoveredDayIdx = idx"
                      @mouseleave="hoveredDayIdx = null"
                    >
                      <div class="w-full flex-1 flex items-end justify-center">
                        <div
                          class="w-full max-w-[26px] rounded-t-md transition-all duration-300"
                          :class="[
                            pt.seconds > 0
                              ? (hoveredDayIdx === idx
                                  ? 'bg-gradient-to-t from-[#5b32e6] to-[#8C65F7] shadow-sm shadow-purple-500/30'
                                  : 'bg-gradient-to-t from-[#7045F5] to-indigo-400 opacity-85 group-hover:opacity-100')
                              : 'bg-slate-200/80 dark:bg-white/10'
                          ]"
                          :style="{
                            height: pt.seconds > 0 ? `${Math.max(14, Math.round((pt.seconds / maxSeriesSeconds) * 100))}%` : '6px'
                          }"
                          :title="`${pt.date}: ${pt.formatted}`"
                        ></div>
                      </div>
                      <span
                        class="text-[10px] font-semibold transition-colors"
                        :class="hoveredDayIdx === idx ? 'text-[#7045F5] dark:text-purple-300 font-bold' : 'text-slate-400 dark:text-slate-500'"
                      >
                        {{ currentLang === 'km' ? (pt.label_km || pt.label) : pt.label }}
                      </span>
                    </div>
                  </div>
                </div>

                <div class="space-y-3 text-xs">
                  <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                      <span class="font-semibold text-slate-700 dark:text-slate-300">
                        {{ currentLang === 'km' ? 'មេរៀន (Lessons)' : 'Lessons' }}
                      </span>
                      <span class="font-bold text-indigo-600 dark:text-indigo-400 tabular-nums">
                        {{ props.studyTimeBreakdown?.lessons || '0h 0m' }} ({{ props.studyTimeBreakdown?.lessonsPct ?? 0 }}%)
                      </span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                      <div
                        class="h-full rounded-full bg-gradient-to-r from-[#7045F5] to-indigo-500 transition-all duration-500"
                        :style="{ width: `${props.studyTimeBreakdown?.lessonsPct ?? 0}%` }"
                      ></div>
                    </div>
                  </div>

                  <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                      <span class="font-semibold text-slate-700 dark:text-slate-300">
                        {{ currentLang === 'km' ? 'កម្រងសំណួរ (Quizzes)' : 'Quizzes' }}
                      </span>
                      <span class="font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">
                        {{ props.studyTimeBreakdown?.quiz || '0h 0m' }} ({{ props.studyTimeBreakdown?.quizPct ?? 0 }}%)
                      </span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                      <div
                        class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-500 transition-all duration-500"
                        :style="{ width: `${props.studyTimeBreakdown?.quizPct ?? 0}%` }"
                      ></div>
                    </div>
                  </div>

                  <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                      <span class="font-semibold text-slate-700 dark:text-slate-300">
                        {{ currentLang === 'km' ? 'អនុវត្ត (Practice)' : 'Practice' }}
                      </span>
                      <span class="font-bold text-sky-600 dark:text-sky-400 tabular-nums">
                        {{ props.studyTimeBreakdown?.practice || '0h 0m' }} ({{ props.studyTimeBreakdown?.practicePct ?? 0 }}%)
                      </span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                      <div
                        class="h-full rounded-full bg-gradient-to-r from-sky-500 to-blue-500 transition-all duration-500"
                        :style="{ width: `${props.studyTimeBreakdown?.practicePct ?? 0}%` }"
                      ></div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Right Pane: Quiz Performance Metrics -->
              <div class="md:col-span-5 md:border-l md:border-slate-100 md:dark:border-white/5 md:pl-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                  <p class="text-xs font-bold text-slate-600 dark:text-slate-300">
                    {{ currentLang === 'km' ? 'លទ្ធផលកម្រងសំណួរ (Quiz)' : 'Quiz Performance' }}
                  </p>
                  <span
                    v-if="props.quizPerformance?.trend"
                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300 border border-emerald-200/70 dark:border-emerald-800/40"
                  >
                    <TrendingUp class="w-3 h-3 shrink-0" />
                    <span>{{ props.quizPerformance.trend }}</span>
                  </span>
                </div>
                <div class="grid grid-cols-3 gap-2.5 text-center">
                  <div class="p-3 rounded-xl bg-purple-50/70 dark:bg-purple-950/20 border border-purple-100/80 dark:border-purple-800/30">
                    <div class="text-base font-black text-[#7045F5] dark:text-purple-300 tabular-nums">
                      {{ props.quizPerformance?.averageScore || '—' }}
                    </div>
                    <div class="text-[10.5px] font-semibold text-slate-500 dark:text-slate-400 mt-1">
                      {{ currentLang === 'km' ? 'ពិន្ទុមធ្យម' : 'Avg Score' }}
                    </div>
                  </div>
                  <div class="p-3 rounded-xl bg-emerald-50/70 dark:bg-emerald-950/20 border border-emerald-100/80 dark:border-emerald-800/30">
                    <div class="text-base font-black text-emerald-600 dark:text-emerald-400 tabular-nums">
                      {{ props.quizPerformance?.highestScore || '—' }}
                    </div>
                    <div class="text-[10.5px] font-semibold text-slate-500 dark:text-slate-400 mt-1">
                      {{ currentLang === 'km' ? 'ខ្ពស់បំផុត' : 'Best Score' }}
                    </div>
                  </div>
                  <div class="p-3 rounded-xl bg-blue-50/70 dark:bg-blue-950/20 border border-blue-100/80 dark:border-blue-800/30">
                    <div class="text-base font-black text-blue-600 dark:text-blue-400 tabular-nums">
                      {{ props.quizPerformance?.attemptsCount ?? 0 }}
                    </div>
                    <div class="text-[10.5px] font-semibold text-slate-500 dark:text-slate-400 mt-1">
                      {{ currentLang === 'km' ? 'ចំនួន Quiz' : 'Attempts' }}
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

        </div>

        <!-- RIGHT COLUMN (lg:col-span-4 or ~28% width) -->
        <div class="lg:col-span-4 space-y-6 min-w-0">

          <!-- TODAY'S STUDY GOALS WIDGET (DB-backed CRUD) -->
          <TodaysGoalWidget
            @progress="onGoalsProgress"
            :initial-goals="props.todayGoals"
            :user-id="user?.id"
            :current-lang="currentLang"
            :is-loading="loading && loadingStep === 'skeleton'"
          />
          
          <!-- SECTION D: UPCOMING ACTIVITIES (សកម្មភាពជិតមកដល់) -->
          <div class="bg-white dark:bg-[#1e1f20] border border-slate-200/90 dark:border-[#2d2f31] rounded-2xl p-5 shadow-xs space-y-3.5">
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-white/5 pb-2.5">
              <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                  <Calendar class="w-4 h-4" />
                </div>
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                  {{ currentLang === 'km' ? 'សកម្មភាពជិតមកដល់' : 'Upcoming Activities' }}
                </h3>
              </div>
              <Link href="/student/calendar" class="inline-flex items-center gap-0.5 text-xs text-[#7045F5] hover:underline font-bold">
                <span>{{ currentLang === 'km' ? 'មើលទាំងអស់' : 'View All' }}</span>
                <ChevronRight class="w-3.5 h-3.5" />
              </Link>
            </div>

            <!-- List items -->
            <div v-if="upcomingEvents.length > 0" class="space-y-2.5">
              <Link
                v-for="item in upcomingEvents"
                :key="item.id"
                :href="item.href"
                class="block p-3 rounded-xl bg-slate-50/70 dark:bg-[#131314] border border-slate-200/70 dark:border-white/5 hover:border-[#7045F5] hover:bg-white dark:hover:bg-[#1a1b1d] transition-all group space-y-2"
              >
                <div class="flex items-start gap-2.5 min-w-0">
                  <div
                    class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 mt-0.5"
                    :class="item.type === 'quiz' ? 'bg-purple-100 text-[#7045F5] dark:bg-purple-950/50 dark:text-purple-300' : item.type === 'live' ? 'bg-emerald-100 text-emerald-600 dark:bg-emerald-950/50 dark:text-emerald-300' : 'bg-blue-100 text-blue-600 dark:bg-blue-950/50 dark:text-blue-300'"
                  >
                    <HelpCircle v-if="item.type === 'quiz'" class="w-4 h-4" />
                    <Video v-else-if="item.type === 'live'" class="w-4 h-4" />
                    <FileText v-else class="w-4 h-4" />
                  </div>
                  <div class="flex-1 min-w-0 space-y-0.5">
                    <div class="flex items-center justify-between gap-1.5 flex-wrap">
                      <div class="flex items-center gap-1.5">
                        <span
                          class="px-1.5 py-0.2 rounded text-[9.5px] font-black uppercase tracking-wider inline-block"
                          :class="item.type === 'quiz' ? 'bg-purple-100 text-purple-700 dark:bg-purple-950/60 dark:text-purple-300' : item.type === 'live' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-blue-100 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300'"
                        >
                          {{ item.type === 'live' ? (currentLang === 'km' ? 'ផ្ទាល់' : 'LIVE') : item.type }}
                        </span>
                        <span
                          v-if="item.status === 'urgent'"
                          class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-rose-50 text-rose-600 border border-rose-200 dark:bg-rose-950/40 dark:border-rose-800/40"
                        >
                          {{ currentLang === 'km' ? (item.status_km || 'ជិតផុតកំណត់') : 'Urgent' }}
                        </span>
                        <span
                          v-else-if="item.status === 'due_soon'"
                          class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-amber-50 text-amber-600 border border-amber-200 dark:bg-amber-950/40 dark:border-amber-800/40"
                        >
                          {{ currentLang === 'km' ? (item.status_km || 'ជិតដល់ពេល') : 'Due Soon' }}
                        </span>
                      </div>
                      <span class="inline-flex items-center gap-1 text-[11px] font-bold text-rose-600 dark:text-rose-400 whitespace-nowrap">
                        <CalendarDays class="w-3 h-3 shrink-0" />
                        <span>{{ currentLang === 'km' ? (item.date_km || item.date || 'ខាងមុខ') : (item.date || 'Upcoming') }}</span>
                      </span>
                    </div>
                    <h4 class="font-bold text-xs text-slate-900 dark:text-white line-clamp-1 group-hover:text-[#7045F5] transition-colors">
                      {{ currentLang === 'km' ? (item.title_km || item.title) : item.title }}
                    </h4>
                    <div class="flex items-center justify-between gap-2 text-[11px] text-slate-500">
                      <span class="truncate">{{ currentLang === 'km' ? (item.course_km || item.course) : item.course }}</span>
                      <span class="inline-flex items-center gap-1 text-slate-400 shrink-0 whitespace-nowrap">
                        <Clock class="w-3 h-3 shrink-0" />
                        <span>{{ currentLang === 'km' ? (item.time_km || item.time || '23:59') : (item.time || '23:59') }}</span>
                      </span>
                    </div>
                  </div>
                </div>
              </Link>
            </div>

            <!-- Empty state -->
            <div v-else class="p-5 text-center text-xs text-slate-500 bg-slate-50 dark:bg-[#131314] rounded-xl border border-dashed border-slate-200 dark:border-white/10">
              {{ currentLang === 'km' ? 'គ្មានកាលវិភាគ Quiz ឬកិច្ចការខាងមុខទេ។' : 'No upcoming quizzes or assignments scheduled.' }}
            </div>
          </div>

          <!-- SECTION F: AI LEARNING RECOMMENDATIONS (ការណែនាំពី AI) -->
          <div class="bg-white dark:bg-[#1e1f20] border border-slate-200/90 dark:border-[#2d2f31] rounded-2xl p-5 shadow-xs space-y-3.5">
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-white/5 pb-2.5">
              <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-lg bg-purple-50 dark:bg-purple-950/40 text-[#7045F5] dark:text-purple-400 flex items-center justify-center shrink-0">
                  <Sparkles class="w-4 h-4" />
                </div>
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                  {{ currentLang === 'km' ? 'ការណែនាំពី AI' : 'AI Recommendations' }}
                </h3>
              </div>
              <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50/80 text-emerald-700 border border-emerald-200/80 dark:bg-emerald-950/40 dark:text-emerald-400 dark:border-emerald-800/40 shrink-0">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                <span>Online</span>
              </span>
            </div>

            <!-- Recommendations list -->
            <div class="space-y-3">
              <div
                v-for="rec in aiRecommendationsList"
                :key="rec.id"
                class="p-3.5 rounded-xl border transition-all space-y-2"
                :class="[
                  rec.type === 'next_lesson'
                    ? 'bg-purple-50/50 border-purple-200/70 dark:bg-purple-950/20 dark:border-purple-800/40'
                    : rec.type === 'weak_topic'
                      ? 'bg-amber-50/50 border-amber-200/70 dark:bg-amber-950/20 dark:border-amber-800/40'
                      : 'bg-blue-50/50 border-blue-200/70 dark:bg-blue-950/20 dark:border-blue-800/40'
                ]"
              >
                <div class="flex items-center justify-between gap-2">
                  <span
                    class="px-2 py-0.5 rounded-md text-[10px] font-bold inline-flex items-center gap-1"
                    :class="[
                      rec.type === 'next_lesson'
                        ? 'bg-purple-100 text-purple-700 dark:bg-purple-900/50 dark:text-purple-300'
                        : rec.type === 'weak_topic'
                          ? 'bg-amber-100 text-amber-700 dark:bg-amber-900/50 dark:text-amber-300'
                          : 'bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-blue-300'
                    ]"
                  >
                    <BookOpen v-if="rec.type === 'next_lesson'" class="w-3 h-3 shrink-0" />
                    <Target v-else-if="rec.type === 'weak_topic'" class="w-3 h-3 shrink-0" />
                    <FileText v-else class="w-3 h-3 shrink-0" />
                    <span>{{ currentLang === 'km' ? (rec.badge_km || rec.badge) : rec.badge }}</span>
                  </span>
                </div>

                <div>
                  <h4 class="font-bold text-xs text-slate-900 dark:text-white leading-snug">
                    {{ currentLang === 'km' ? (rec.title_km || rec.title) : rec.title }}
                  </h4>
                  <p class="text-[11px] text-slate-600 dark:text-slate-300 mt-1 leading-relaxed">
                    {{ currentLang === 'km' ? (rec.desc_km || rec.desc) : rec.desc }}
                  </p>
                </div>

                <div class="pt-1 flex items-center justify-end">
                  <Link
                    :href="rec.actionHref || '/student/my-courses/current'"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition-all shadow-xs"
                    :class="[
                      rec.type === 'next_lesson'
                        ? 'bg-[#7045F5] hover:bg-[#5b32e6] text-white'
                        : rec.type === 'weak_topic'
                          ? 'bg-amber-600 hover:bg-amber-700 text-white'
                          : 'bg-blue-600 hover:bg-blue-700 text-white'
                    ]"
                  >
                    <span>{{ currentLang === 'km' ? (rec.actionLabel_km || rec.actionLabel) : rec.actionLabel }}</span>
                    <ArrowRight class="w-3.5 h-3.5 shrink-0" />
                  </Link>
                </div>
              </div>
            </div>

            <!-- SPI AI Tutor 24/7 Interactive Assistance Drawer -->
            <div class="pt-2 border-t border-slate-100 dark:border-white/5 space-y-2">
              <div class="flex items-center gap-2">
                <button
                  @click="toggleAiTutor"
                  type="button"
                  class="flex-1 py-2.5 rounded-xl bg-gradient-to-r from-[#7045F5] to-[#5b32e6] hover:from-[#5f35e0] hover:to-[#4e27cc] text-white font-bold text-xs shadow-md shadow-purple-500/20 flex items-center justify-center gap-2 transition-all hover:scale-[1.01] active:scale-98 cursor-pointer"
                >
                  <Bot class="w-4 h-4 shrink-0" />
                  <span>{{ currentLang === 'km' ? 'សួរ SPI AI Tutor 24/7' : 'Ask SPI AI Tutor 24/7' }}</span>
                </button>
                <Link
                  href="/student/ai-tutor/chat"
                  :title="currentLang === 'km' ? 'បើកទំព័រ AI Tutor ពេញលេញ' : 'Open full AI Tutor'"
                  class="w-9 h-9 inline-flex items-center justify-center rounded-xl bg-slate-100 dark:bg-[#25272a] hover:bg-purple-50 dark:hover:bg-purple-950/30 text-slate-600 dark:text-slate-300 hover:text-[#7045F5] transition-all shrink-0"
                >
                  <ArrowUpRight class="w-4 h-4" />
                </Link>
              </div>

              <!-- Expanded AI Chat Stream and Input -->
              <div v-if="isAiChatExpanded" class="space-y-3 pt-2 animate-in fade-in duration-200">
                <div v-if="aiMessages.length > 1" class="flex items-center justify-end">
                  <button
                    @click="resetAiChat"
                    type="button"
                    class="inline-flex items-center gap-1 text-[10.5px] font-semibold text-slate-400 hover:text-[#7045F5] transition-colors cursor-pointer"
                  >
                    <RotateCcw class="w-3 h-3" />
                    <span>{{ currentLang === 'km' ? 'សម្អាតសារ' : 'Clear chat' }}</span>
                  </button>
                </div>
                <div ref="aiChatStreamRef" class="space-y-2 max-h-48 overflow-y-auto pr-1 text-xs">
                  <div
                    v-for="(msg, idx) in aiMessages"
                    :key="idx"
                    :class="[
                      msg.role === 'user'
                        ? 'bg-[#7045F5] text-white rounded-2xl rounded-tr-xs ml-4 p-2.5'
                        : 'bg-slate-50 dark:bg-[#25272a] text-slate-800 dark:text-slate-100 rounded-2xl rounded-tl-xs mr-2 p-3 border border-slate-200/60 dark:border-white/5',
                      'leading-relaxed'
                    ]"
                  >
                    <p class="whitespace-pre-wrap">{{ msg.text }}</p>
                  </div>

                  <div v-if="isAiTyping" class="p-2.5 rounded-2xl bg-purple-50 dark:bg-purple-950/30 text-[#7045F5] text-xs flex items-center gap-2">
                    <Loader2 class="w-3.5 h-3.5 animate-spin shrink-0" />
                    <span>{{ currentLang === 'km' ? 'AI Tutor កំពុងវិភាគចម្លើយ...' : 'AI Tutor is thinking...' }}</span>
                  </div>
                </div>

                <!-- Quick prompt chips -->
                <div class="grid grid-cols-2 gap-1.5 text-[11px]">
                  <button
                    @click="handleSendAiPrompt(currentLang === 'km' ? 'ពន្យល់មេរៀននេះ' : 'Explain this lesson')"
                    type="button"
                    class="py-1.5 px-2.5 rounded-lg bg-slate-50 dark:bg-[#25272a] hover:bg-purple-50 text-slate-700 dark:text-slate-200 border border-slate-200/80 dark:border-white/10 inline-flex items-center justify-center gap-1.5 font-medium truncate cursor-pointer"
                  >
                    <Lightbulb class="w-3.5 h-3.5 text-amber-500 shrink-0" />
                    <span class="truncate">{{ currentLang === 'km' ? 'ពន្យល់មេរៀននេះ' : 'Explain lesson' }}</span>
                  </button>
                  <button
                    @click="handleSendAiPrompt(currentLang === 'km' ? 'ផ្តល់ឧទាហរណ៍' : 'Give me an example')"
                    type="button"
                    class="py-1.5 px-2.5 rounded-lg bg-slate-50 dark:bg-[#25272a] hover:bg-purple-50 text-slate-700 dark:text-slate-200 border border-slate-200/80 dark:border-white/10 inline-flex items-center justify-center gap-1.5 font-medium truncate cursor-pointer"
                  >
                    <PenLine class="w-3.5 h-3.5 text-[#7045F5] shrink-0" />
                    <span class="truncate">{{ currentLang === 'km' ? 'ផ្តល់ឧទាហរណ៍' : 'Give example' }}</span>
                  </button>
                </div>

                <!-- Input Form -->
                <MessengerPillInput
                  v-model="aiPromptInput"
                  :placeholder="currentLang === 'km' ? 'Aa  សួរសំណួរទៅកាន់ AI Tutor...' : 'Aa  Ask AI Tutor a question...'"
                  :loading="isAiTyping"
                  :send-label="currentLang === 'km' ? 'ផ្ញើ' : 'Send'"
                  @submit="sendUserCustomAi"
                />
              </div>
            </div>
          </div>

        </div>

      </div>

    </div>
  </StudentLayout>
</template>

<style scoped>
.stat-card {
  animation: statCardEnter 360ms cubic-bezier(0.16, 1, 0.3, 1) both;
  will-change: transform;
}
.stat-card:hover {
  transform: translateY(-3px);
}
.stat-card:active {
  transform: translateY(-1px) scale(0.99);
}
.no-scrollbar::-webkit-scrollbar {
  display: none;
}
.no-scrollbar {
  -ms-overflow-style: none;
  scrollbar-width: none;
}
@keyframes statCardEnter {
  from {
    opacity: 0;
    transform: translateY(8px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}
@media (prefers-reduced-motion: reduce) {
  .stat-card {
    animation: none;
    transition: none;
  }
  .stat-card:hover {
    transform: none;
  }
}
</style>
