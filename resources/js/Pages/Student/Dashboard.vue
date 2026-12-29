<script setup lang="ts">
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import { Link, usePage, router } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import TodaysGoalWidget from '@/Components/Student/TodaysGoalWidget.vue'
import CourseStage from '@/Components/Student/CourseStage.vue'
import CourseMark from '@/Components/Student/CourseMark.vue'
import HeroScene from '@/Components/Student/HeroScene.vue'
import { canInstall, installApp } from '@/offline/install'
import CourseProgressChart from '@/Components/Student/CourseProgressChart.vue'
import { canOpen } from '@/Components/Student/studentNav'
import DashSection from '@/Components/Student/DashSection.vue'
import { STATUSES, day, statusName, type Status, type Summary } from '@/Components/Attendance/attendance'
import { formatMoment } from '@/composables/cambodiaTime'
import DashIcon from '@/Components/Student/DashIcon.vue'
import GuideShow from '@/Components/Student/GuideShow.vue'
import StudyTimePanel from '@/Components/Student/StudyTimePanel.vue'
import type { DashIconName } from '@/Components/Student/dashIcons'
import { i18n } from '@/Services/i18n'
import {
  GraduationCap,
  RefreshCw,
  Check,
  ArrowRight,
  Award,
  BookOpen,
  ClipboardList,
  Download,
  Play,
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
    published_at?: string | null
    href?: string
  }>
  unreadAnnouncementsCount?: number
  attendance?: (Summary & { classes: number; last: { date: string; status: Status; course: string; course_km: string } }) | null
  dashboardSentAt?: number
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
  overview?: {
    courses: number
    learningProgress: number
    pendingAssignments: number
    overdueAssignments: number
    overdueTasks?: Array<{ id: number; title: string; course: string; course_km: string; date: string; href: string }>
    averageScore: number | null
    scoredQuizzes: number
    gradedAssignments: number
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
    state?: string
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

const loading = computed(() => !props.stats)
const isRefreshing = ref(false)
const justSynced = ref(false)
let syncedTimer: ReturnType<typeof setTimeout> | null = null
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
      'overview',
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
      'attendance',
      'dashboardSentAt',
      'academicTerm',
    ],
    onSuccess: () => {
      // Keep ?refresh=1 out of the address: with it every later reload would skip the stored copy.
      router.replace({ url: '/student/dashboard', preserveState: true, preserveScroll: true })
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

// The page can come from a stored copy (hover prefetch, Back button) or stay open for hours.
// Ask the server again, quietly, whenever the numbers on screen are older than this.
const FRESH_FOR_MS = 20_000
let checkingAgain = false
const reloadIfOld = () => {
  if (checkingAgain || document.hidden || Math.abs(Date.now() - (props.dashboardSentAt ?? 0)) < FRESH_FOR_MS) return
  checkingAgain = true
  router.reload({ async: true, showProgress: false, preserveScroll: true, preserveState: true, onFinish: () => { checkingAgain = false } } as any)
}

onMounted(() => {
  if (props.dashboardStale) scheduleFreshReload()
  else reloadIfOld()
  document.addEventListener('visibilitychange', reloadIfOld)
})
onBeforeUnmount(() => document.removeEventListener('visibilitychange', reloadIfOld))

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

const activityIcon = (type?: string) =>
  type === 'quiz' || type === 'check' ? 'quiz' : type === 'assignment' || type === 'doc' ? 'assignment' : 'lesson'
// What came out of it: the score, "done", or how far the lesson got. A pass reads green.
const activityResult = (act: any): { text: string; good: boolean } => {
  const km = currentLang.value === 'km'
  if (act.score != null && act.score !== '') return { text: String(act.score), good: (parseFloat(act.score) || 0) >= 50 }
  if (act.type === 'assignment') return { text: km ? act.status_km || 'បានប្រគល់' : act.status || 'Submitted', good: false }
  if (act.type === 'quiz') return { text: `${act.progress}%`, good: act.progress >= 50 }
  return act.progress >= 100 ? { text: km ? 'រៀនចប់' : 'Done', good: true } : { text: `${act.progress}%`, good: false }
}

const itemTypeLabel = (type?: string) => {
  const km = currentLang.value === 'km'
  if (type === 'quiz' || type === 'check') return km ? 'កម្រងសំណួរ' : 'Quiz'
  if (type === 'assignment' || type === 'doc') return km ? 'កិច្ចការ' : 'Assignment'
  if (type === 'live') return km ? 'ម៉ោងរៀន' : 'Class'
  if (type === 'exam') return km ? 'ប្រឡង' : 'Exam'
  return km ? 'មេរៀន' : 'Lesson'
}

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

// Work that is late but still accepted. It comes before what is ahead.
const overdueTasks = computed(() => props.overview?.overdueTasks ?? [])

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
        ? ` ${['live', 'exam'].includes(item.type) ? 'ចាប់ផ្តើម' : 'ផុតកំណត់'}ម៉ោង ${to24h(item.time)}`
        : ` ${['live', 'exam'].includes(item.type) ? 'starts' : 'due'} at ${item.time.replace(/^0/, '')}`)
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
  icon: string
  bar: Array<{ pct: number; tone: string }>
  alert?: string | null
}

// The four headline numbers. Every value comes from the student's own records.
// The light on a card's edge has the colour of its icon (public/images/glyphs).
const EDGE: Record<string, string> = { courses: '#a78bff', progress: '#46c2b6', assignment: '#ff8a3d', score: '#ffb733', play: '#ff8a3d', ai: '#a78bff', lab: '#46c2b6' }
const edgeOf = (icon: string) => EDGE[icon.replace(/^.*\/|\.svg$/g, '')] ?? '#4d9bff'

const kpiCards = computed<KpiCardData[]>(() => {
  const km = currentLang.value === 'km'
  const o = props.overview
  const enrolled = coursesToDisplay.value
  const inProgress = enrolled.filter((c) => c.status === 'in_progress').length
  const finished = enrolled.filter((c) => c.status === 'completed').length
  const scored = [
    o?.scoredQuizzes ? `Quiz ${o.scoredQuizzes}` : '',
    o?.gradedAssignments ? (km ? `កិច្ចការ ${o.gradedAssignments}` : `${o.gradedAssignments} assignments`) : '',
  ].filter(Boolean).join(' · ')
  // The thin bar under each number shows what the number is made of.
  const part = (n: number, total: number, tone: string) => ({ pct: total > 0 ? (n / total) * 100 : 0, tone })
  const parts = (...list: Array<{ pct: number; tone: string }>) => list.filter((x) => x.pct > 0)
  const open = (o?.pendingAssignments ?? 0) + (o?.overdueAssignments ?? 0)
  const work = open + (o?.gradedAssignments ?? 0)
  return [
    { key: 'enrolled', icon: 'courses', bar: parts(part(finished, enrolled.length, 'bg-(--d-done)'), part(inProgress, enrolled.length, 'bg-(--d-accent)')), label: km ? 'វគ្គសិក្សារបស់ខ្ញុំ' : 'My courses', value: o?.courses ?? enrolled.length,
      caption: km ? `កំពុងរៀន ${inProgress} · រៀនចប់ ${finished}` : `${inProgress} in progress · ${finished} completed`, href: '/student/my-courses/enrolled' },
    { key: 'in_progress', icon: 'progress', bar: parts(part(o?.learningProgress ?? 0, 100, 'bg-(--d-accent)')), label: km ? 'វឌ្ឍនភាពសិក្សា' : 'Learning progress', value: `${o?.learningProgress ?? 0}%`,
      caption: km ? 'មធ្យមនៃវគ្គទាំងអស់' : 'Average of all courses', href: '/student/progress/learning-time' },
    { key: 'goals', icon: 'assignment', bar: parts(part(o?.gradedAssignments ?? 0, work, 'bg-(--d-done)'), part(o?.overdueAssignments ?? 0, work, 'bg-(--d-accent)')), label: km ? 'កិច្ចការមិនទាន់ប្រគល់' : 'Pending assignments', value: open,
      caption: o?.overdueAssignments ? (km ? `ហួសកំណត់ ${o.overdueAssignments}` : `${o.overdueAssignments} overdue`) : (km ? 'គ្មានកិច្ចការហួសកំណត់' : 'Nothing overdue'),
      alert: o?.overdueAssignments ? 'overdue' : null, href: '/student/assignments' },
    { key: 'quiz', icon: 'score', bar: parts(part(o?.averageScore ?? 0, 100, (o?.averageScore ?? 0) >= 50 ? 'bg-(--d-done)' : 'bg-(--d-accent)')), label: km ? 'ពិន្ទុមធ្យម' : 'Average score', value: o?.averageScore == null ? '–' : `${o.averageScore}%`,
      caption: scored || (km ? 'មិនទាន់មានពិន្ទុ' : 'Nothing scored yet'), href: '/student/quizzes/scores' },
  ]
})

const km = computed(() => currentLang.value === 'km')
const notices = computed(() => (props.announcements ?? []).slice(0, 3).map((a) => ({
  ...a,
  title: km.value ? a.title_kh || a.title_en : a.title_en || a.title_kh,
  body: km.value ? a.body_kh || a.body_en : a.body_en || a.body_kh,
  when: a.published_at ? formatMoment(a.published_at, km.value, false) : '',
})))
const notStartedYet = computed(() => continueCourseData.value?.state === 'not_started')

const chartCourses = computed(() =>
  coursesToDisplay.value.filter((c) => c.status !== 'no_content').slice(0, 8).map((c) => ({
    id: c.id,
    name: km.value ? c.title_kh || c.title : c.title,
    progress: Math.round(Number(c.progress) || 0),
    // A course the school closed as completed can have lessons added later: no "1/3" next to 100 %.
    done: c.progress === 100 ? c.lessons_total ?? 0 : c.lessons_done ?? 0,
    total: c.lessons_total ?? 0,
    href: c.overview_url || c.href,
  }))
)
// Pages the Admin closed for students are left out, as in the sidebar.
const quickAccess = computed(() => {
  const saved = (page.props as any)?.student_permissions
  const allowed = Array.isArray(saved) ? saved : null
  const c = continueCourseData.value
  return [
    { image: '/images/glyphs/play.svg', title: !c || notStartedYet.value ? (km.value ? 'ចាប់ផ្តើមរៀន' : 'Start learning') : km.value ? 'រៀនបន្ត' : 'Continue learning', note: c ? continueTitle.value : (km.value ? 'ស្វែងរកវគ្គសិក្សា' : 'Browse courses'), href: c?.href || '/student/browse' },
    { image: '/images/glyphs/ai.svg', title: km.value ? 'ជំនួយការ AI' : 'AI Assistant', note: km.value ? 'សួរសំណួរអំពីមេរៀន' : 'Ask about your lessons', href: '/student/ai-tutor/chat' },
    { image: '/images/glyphs/lab.svg', title: km.value ? 'បន្ទប់ពិសោធន៍' : 'Virtual Lab', note: km.value ? 'អនុវត្តតាមជំនាញ' : 'Practise by major', href: '/student/practice-lab' },
    { image: '/images/glyphs/results.svg', title: km.value ? 'លទ្ធផលរបស់ខ្ញុំ' : 'My Results', note: km.value ? 'ពិន្ទុ Quiz និងការប្រឡង' : 'Quiz and exam scores', href: '/student/quizzes/scores' },
  ]
    .filter((q) => canOpen(q.href, allowed))
    .map((q) => ({ ...q, install: false }))
    // Only while the browser really offers to install the app.
    .concat(canInstall.value ? [{ image: '/images/glyphs/install.svg', title: km.value ? 'ដំឡើង App' : 'Install the app', note: km.value ? 'បើក E-LMS ពីអេក្រង់ដើម' : 'Open E-LMS from your home screen', href: '#install', install: true }] : [])
})

// Goals offered while the list is empty: the student's own next lesson and nearest deadlines.
// A goal that points at one lesson or quiz is ticked by the server once that work is done.
const goalSuggestions = computed(() => {
  const out: Array<{ kind: 'lesson' | 'task' | 'practice'; en: string; km: string; note?: string; href: string }> = []
  const c = continueCourseData.value
  if (c && c.progress < 100 && c.href.includes('/lessons/')) {
    out.push({ kind: 'lesson', en: `Finish: ${c.lastLesson}`, km: `បញ្ចប់ ${c.lastLesson_kh || c.lastLesson}`, note: continueTitle.value, href: c.href })
  }
  for (const task of overdueTasks.value.slice(0, 1)) {
    out.push({ kind: 'task', en: `Hand in: ${task.title}`, km: `ប្រគល់ ${task.title}`, note: km.value ? 'ហួសកំណត់' : 'Overdue', href: task.href })
  }
  for (const e of upcomingEvents.value) {
    if (out.length >= 3) break
    if (e.type === 'live' || e.type === 'exam') continue
    out.push({ kind: 'task', en: `Do: ${e.title}`, km: `ធ្វើ ${e.title_km || e.title}`, note: eventMeta(e).when, href: e.href })
  }
  out.push(totalCoursesCount.value
    ? { kind: 'practice', en: 'Practice 1 course quiz', km: 'អនុវត្ត Quiz 1 វគ្គ', href: '/student/quizzes/practice' }
    : { kind: 'lesson', en: 'Enrol in a course', km: 'ចុះឈ្មោះវគ្គមួយ', href: '/student/browse' })
  return out
})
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
const latinDigits = (text: string) => text.replace(/[\u17E0-\u17E9]/g, (d) => String(d.charCodeAt(0) - 0x17e0))

// Beside the greeting: the next lesson and the nearest dated deadline.
const nextLesson = computed(() => {
  const c = continueCourseData.value
  if (!c) return { label: km.value ? 'ចាប់ផ្តើម' : 'Get started', title: km.value ? 'ស្វែងរកវគ្គសិក្សា' : 'Browse courses', note: km.value ? 'ចុះឈ្មោះវគ្គដំបូងរបស់អ្នក' : 'Enrol in your first course', href: '/student/browse' }
  return {
    label: c.progress === 100 ? (km.value ? 'ពិនិត្យឡើងវិញ' : 'Review') : km.value ? 'មេរៀនបន្ទាប់' : 'Next lesson',
    title: (km.value ? c.lastLesson_kh || c.lastLesson : c.lastLesson) || continueTitle.value,
    note: continueTitle.value,
    href: c.href,
  }
})
const nextDeadline = computed(() => {
  const e = upcomingEvents.value.find((x) => !['live', 'exam'].includes(x.type) && eventDay(x.date))
  const day = e && eventDay(e.date)
  if (!e || !day) {
    const late = overdueTasks.value[0]
    const was = late && eventDay(late.date)
    return late && was ? { label: km.value ? 'ហួសកំណត់' : 'Overdue', title: late.title, note: `${was.day} ${was.month} · ${km.value ? 'នៅអាចប្រគល់បាន' : 'You can still hand it in'}`, href: late.href, urgent: true } : null
  }
  return {
    label: km.value ? 'កាលកំណត់ជិតបំផុត' : 'Nearest deadline',
    title: km.value ? e.title_km || e.title : e.title,
    note: `${day.day} ${day.month}${e.time ? ` · ${km.value ? to24h(e.time) : e.time.replace(/^0/, '')}` : ''}`,
    href: e.href,
    urgent: e.status === 'urgent' || e.status === 'due_soon',
  }
})
// Ticked from the student's own records.
const learningPath = computed(() => {
  const list = coursesToDisplay.value
  const o = props.overview
  return [
    { icon: BookOpen, label: km.value ? 'ចុះឈ្មោះ' : 'Enrol', done: list.length > 0 },
    { icon: Play, label: km.value ? 'រៀន' : 'Learn', done: list.some((c) => (c.lessons_done ?? 0) > 0) },
    { icon: ClipboardList, label: km.value ? 'ធ្វើតេស្ត' : 'Test', done: (o?.scoredQuizzes ?? 0) + (o?.gradedAssignments ?? 0) > 0 },
    { icon: Award, label: km.value ? 'វិញ្ញាបនបត្រ' : 'Certificate', done: (props.stats?.certificatesCount ?? 0) > 0 },
  ]
})

const continueIcon = computed(() => coursesToDisplay.value.find((c) => c.id === continueCourseData.value?.id)?.iconType)
const continueTitle = computed(() => {
  const c = continueCourseData.value
  return (km.value ? c?.title_kh || c?.title : c?.title) || ''
})
const guideCourse = computed(() => {
  const c = continueCourseData.value
  return c ? { title: continueTitle.value, lesson: (km.value ? c.lastLesson_kh || c.lastLesson : c.lastLesson) || '', href: c.href, progress: Math.round(Number(c.progress) || 0) } : null
})
const mayOpen = (href: string) => canOpen(href, (page.props as any)?.student_permissions ?? null)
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
      <header class="grid items-center gap-12 pb-12 pt-4 sm:pb-16 sm:pt-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)]">
        <div class="flex min-w-0 flex-col items-start">
          <p class="flex flex-wrap items-center gap-x-3 rounded-full border border-(color:--d-line-strong) px-4 py-1.5 text-sm leading-relaxed text-(color:--d-muted)">
            <span class="size-1.5 rounded-full bg-(--d-accent)" aria-hidden="true"></span>
            <span class="tabular-nums">{{ studentCode }}</span>
            <span v-if="majorName" class="border-l border-(color:--d-line-strong) pl-3">{{ majorName }}</span>
          </p>
          <h1 class="mt-6 max-w-full text-[38px] font-light leading-[1.4] text-(color:--d-ink) sm:text-6xl sm:leading-[1.4]">
            {{ greeting }}
            <span class="hero-name block w-fit max-w-full pb-2 text-(color:--d-accent)">{{ studentName }}</span>
          </h1>
          <ol class="mt-8 flex w-full max-w-[440px]" :aria-label="km ? 'ផ្លូវសិក្សារបស់អ្នក' : 'Your learning path'">
            <li v-for="(step, i) in learningPath" :key="step.label" class="relative flex flex-1 flex-col items-center gap-2.5 text-center">
              <span v-if="i" class="absolute right-1/2 top-6 mr-7 h-px w-[calc(100%-3.5rem)]" :class="step.done ? 'bg-(--d-done)' : 'bg-(--d-line-strong)'" aria-hidden="true"></span>
              <span class="relative grid size-12 place-items-center rounded-full border" :class="step.done ? 'border-(--d-done) text-(color:--d-done)' : 'border-(--d-line-strong) text-(color:--d-muted)'">
                <component :is="step.icon" class="size-5" :stroke-width="1.6" aria-hidden="true" />
                <span v-if="step.done" class="absolute -bottom-0.5 -right-0.5 grid size-[18px] place-items-center rounded-full bg-(--d-done) text-(color:--d-canvas)"><Check class="size-3" :stroke-width="3" aria-hidden="true" /></span>
              </span>
              <span class="text-[13px] leading-relaxed" :class="step.done ? 'text-(color:--d-ink)' : 'text-(color:--d-muted)'">{{ step.label }}<span v-if="step.done" class="sr-only"> {{ km ? 'រួចរាល់' : 'done' }}</span></span>
            </li>
          </ol>
        <div class="mt-9 flex min-w-0 max-w-full flex-wrap items-center gap-2.5">
          <Link
            v-if="props.academicTerm?.en || props.academicTerm?.km"
            href="/student/calendar?show=term"
            prefetch="hover"
            cache-for="3m"
            class="dash-outline h-11 min-w-0 px-5 text-[13px]"
            :title="km ? 'មើលប្រតិទិនឆ្នាំសិក្សា និងឆមាស' : 'View academic calendar'"
          ><span class="truncate">{{ km ? latinDigits(props.academicTerm.km || props.academicTerm.en) : (props.academicTerm.en || props.academicTerm.km) }}</span></Link>
          <Link
            v-if="(props.unreadAnnouncementsCount ?? 0) > 0"
            href="/student/notifications?tab=announcements"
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
        </div>
        <HeroScene class="hidden xl:block" :heading="km ? 'ត្រូវធ្វើបន្ទាប់' : 'Up next'" :lesson="nextLesson" :deadline="nextDeadline" :no-deadline="km ? 'មិនមានកាលកំណត់ជិតៗទេ។' : 'No deadlines coming up.'" />
      </header>

      <p v-if="dashboardUnavailable" role="alert" class="rounded-[14px] border border-amber-400/40 bg-amber-50 p-5 text-amber-900 dark:bg-amber-400/10 dark:text-amber-100">
        {{ km ? 'មិនអាចទាញទិន្នន័យសិក្សាបានទេ។ សូមចុច «ផ្ទុកឡើងវិញ»។' : 'Your learning data could not be loaded. Please select Refresh.' }}
      </p>
      <div v-else class="space-y-5 sm:space-y-6">

        <!-- NUMBERS -->
        <section :aria-busy="loading" :aria-label="km ? 'ស្ថិតិសិក្សា' : 'Learning statistics'" class="grid grid-cols-2 gap-3 sm:gap-5 xl:grid-cols-4">
          <Link
            v-for="card in kpiCards"
            :key="card.key"
            :href="card.href"
            :prefetch="canPrefetch(card.href)"
            cache-for="3m"
            class="edge-light dash-glow nav-motion flex min-w-0 flex-col rounded-[18px] p-4 sm:p-6"
            :style="{ '--edge': edgeOf(card.icon) }"
          >
            <span class="flex items-start justify-between gap-2">
              <span class="edge-title nav-motion min-w-0 pt-1 text-[13px] leading-relaxed text-(color:--d-muted) sm:text-sm">{{ card.label }}</span>
              <img :src="`/images/glyphs/${card.icon}.svg`" alt="" class="size-8 shrink-0 sm:size-10" />
            </span>
            <span class="mt-3 flex items-baseline whitespace-nowrap text-[42px] font-light leading-[1.1] tabular-nums text-(color:--d-ink) sm:mt-4 sm:text-6xl">
              <span v-if="loading" class="text-(color:--d-muted)">–</span>
              <template v-else>
                <span v-for="(part, i) in valueParts(card.value)" :key="i">{{ part.n }}<span v-if="part.u" class="ml-1 text-xl text-(color:--d-accent) sm:text-2xl">{{ part.u }}</span></span>
              </template>
            </span>
            <span class="mt-5 flex h-1.5 gap-1 overflow-hidden rounded-full bg-(--d-raised)" aria-hidden="true">
              <span v-for="(seg, i) in card.bar" :key="i" class="h-full rounded-full" :class="seg.tone" :style="{ width: seg.pct + '%' }"></span>
            </span>
            <span class="mt-3 text-[13px] leading-relaxed" :class="card.alert ? 'text-(color:--d-accent)' : 'text-(color:--d-muted)'">{{ card.caption }}</span>
          </Link>
        </section>

        <!-- HOW E-LMS WORKS: up here for a new student, lower down for everyone else -->
        <GuideShow v-if="!loading && !totalCoursesCount" :km="km" :course="guideCourse" :allowed="mayOpen" />

        <!-- PROGRESS PER COURSE + QUICK ACCESS -->
        <div class="grid grid-cols-1 gap-5 sm:gap-6 xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
          <DashSection :title="km ? 'វឌ្ឍនភាពតាមវគ្គ' : 'Learning progress'" :href="totalCoursesCount ? '/student/my-courses/enrolled' : undefined" :href-label="km ? 'វគ្គទាំងអស់' : 'All courses'">
            <CourseProgressChart v-if="chartCourses.length" :courses="chartCourses" :lang="currentLang === 'km' ? 'km' : 'en'" />
            <div v-else class="flex flex-1 flex-col items-start justify-center gap-6 py-6">
              <p class="max-w-md text-xl font-light leading-[1.7] text-(color:--d-ink) sm:text-2xl sm:leading-[1.7]">{{ km ? 'ចុះឈ្មោះវគ្គមួយ ដើម្បីមើលវឌ្ឍនភាពនៅទីនេះ។' : 'Enrol in a course to see your progress here.' }}</p>
              <Link href="/student/browse" prefetch cache-for="30s" class="dash-solid h-12 px-7 text-[15px]">{{ km ? 'ស្វែងរកវគ្គសិក្សា' : 'Browse courses' }}</Link>
            </div>
          </DashSection>
          <DashSection :title="km ? 'ចូលប្រើរហ័ស' : 'Quick access'">
            <ul class="flex flex-1 flex-col divide-y divide-(--d-line)">
              <li v-for="q in quickAccess" :key="q.href" class="flex flex-1">
                <component :is="q.install ? 'button' : Link" v-bind="q.install ? { type: 'button', onClick: installApp } : { href: q.href }" class="edge-light is-row group flex min-h-[4.25rem] w-full items-center gap-4 rounded-md py-3 text-left" :style="{ '--edge': edgeOf(q.image) }">
                  <span class="grid size-11 shrink-0 place-items-center">
                    <img :src="q.image" alt="" decoding="async" class="size-8 object-contain" />
                  </span>
                  <span class="min-w-0 flex-1">
                    <span class="edge-title nav-motion block text-[15px] leading-relaxed text-(color:--d-ink)">{{ q.title }}</span>
                    <span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ q.note }}</span>
                  </span>
                  <component :is="q.install ? Download : ArrowRight" class="edge-arrow nav-motion size-4 shrink-0 text-(color:--d-muted)" :class="q.install && 'is-down'" aria-hidden="true" />
                </component>
              </li>
            </ul>
          </DashSection>
        </div>

        <!-- CONTINUE LEARNING -->
        <section v-if="continueCourseData" :aria-label="km ? 'បន្តការសិក្សា' : 'Continue learning'" class="grid items-center gap-10 py-10 sm:py-16 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.05fr)] lg:gap-14">
          <div class="order-2 min-w-0 lg:order-1">
            <span class="hidden size-[72px] place-items-center rounded-[18px] border border-(color:--d-line-strong) bg-(--d-panel) text-(color:--d-ink) lg:grid">
              <CourseMark :title="continueCourseData.title || ''" :type="continueIcon" class="size-9" />
            </span>
            <h2 class="text-[30px] font-light leading-[1.5] text-(color:--d-ink) sm:text-[42px] sm:leading-[1.45] lg:mt-8">{{ continueTitle }}</h2>
            <div class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-3 text-sm text-(color:--d-muted)">
              <span class="inline-flex h-11 items-center gap-2.5 rounded-full border border-(color:--d-line-strong) pl-1.5 pr-4 text-(color:--d-ink)">
                <span class="grid size-8 place-items-center rounded-full bg-(--d-raised)"><GraduationCap class="size-4" aria-hidden="true" /></span>
                {{ km ? (continueCourseData.teacher_kh || continueCourseData.teacher) : continueCourseData.teacher }}
              </span>
              <span>{{ km ? `${continueCourseData.lessons_total || 0} មេរៀន` : `${continueCourseData.lessons_total || 0} lessons` }}<template v-if="notStartedYet"> · {{ km ? 'មិនទាន់ចាប់ផ្តើម' : 'Not started yet' }}</template><template v-else-if="continueCourseData.last_accessed"> · {{ km ? (continueCourseData.last_accessed_km || continueCourseData.last_accessed) : continueCourseData.last_accessed }}</template></span>
            </div>
            <p class="mt-6 text-[15px] leading-relaxed text-(color:--d-muted)">
              {{ continueCourseData.progress === 100 ? (km ? 'មេរៀនចុងក្រោយ' : 'Last lesson') : notStartedYet ? (km ? 'មេរៀនដំបូង' : 'First lesson') : (km ? 'មេរៀនបន្ទាប់' : 'Up next') }}
              <span class="ml-2 text-(color:--d-ink)">{{ km ? (continueCourseData.lastLesson_kh || continueCourseData.lastLesson) : continueCourseData.lastLesson }}</span>
            </p>
            <div class="mt-6 flex flex-wrap items-center gap-3">
              <Link :href="continueCourseData.href" prefetch cache-for="30s" class="dash-solid h-13 px-8 text-base">
                {{ continueCourseData.progress === 100 ? (km ? 'ពិនិត្យវគ្គឡើងវិញ' : 'Review course') : notStartedYet ? (km ? 'ចាប់ផ្តើមរៀន' : 'Start learning') : (km ? 'រៀនបន្ត' : 'Continue') }}
              </Link>
              <Link v-if="continueCourseData.overviewHref" :href="continueCourseData.overviewHref" prefetch cache-for="30s" class="dash-outline h-13 px-6 text-[15px]">{{ km ? 'ព័ត៌មានវគ្គ' : 'About this course' }}</Link>
            </div>
            <div class="mt-8 flex flex-wrap items-end gap-x-8 gap-y-5">
              <div class="min-w-0 max-w-[260px]">
                <p class="text-4xl font-light leading-tight tabular-nums text-(color:--d-ink)">{{ continueCourseData.progress }}<span class="ml-1 text-xl text-(color:--d-accent)">%</span></p>
                <p class="mt-2 text-sm leading-relaxed text-(color:--d-ink)">{{ km ? `រៀនបាន ${continueCourseData.lessons_done || 0} នៃ ${continueCourseData.lessons_total || 0} មេរៀន` : `${continueCourseData.lessons_done || 0} of ${continueCourseData.lessons_total || 0} lessons done` }}</p>
                <p v-if="continueCourseData.progress < 100" class="mt-1 text-sm leading-relaxed text-(color:--d-muted)">{{ km ? 'បញ្ចប់មេរៀនទាំងអស់ ដើម្បីទទួលបានវិញ្ញាបនបត្រ។' : 'Finish every lesson to earn the certificate.' }}</p>
              </div>
            </div>
          </div>
          <CourseStage class="order-1 lg:order-2" :title="continueTitle" :image="continueCourseData.thumbnail" :href="continueCourseData.href" :progress="continueCourseData.progress" :done="continueCourseData.lessons_done || 0" :total="continueCourseData.lessons_total || 0" :lang="currentLang" />
        </section>
        <section v-else-if="totalCoursesCount" class="flex flex-col items-start gap-6 rounded-[14px] border border-(color:--d-line) bg-(--d-panel) p-7 sm:p-10">
          <h2 class="max-w-md text-2xl font-light leading-[1.5] text-(color:--d-ink) sm:text-[28px]">{{ km ? 'មិនទាន់មានវគ្គសិក្សាកំពុងរៀននៅឡើយទេ។' : 'No active courses in progress yet.' }}</h2>
          <Link href="/student/browse" prefetch cache-for="30s" class="dash-solid h-12 px-7 text-[15px]">{{ km ? 'ស្វែងរកវគ្គសិក្សា' : 'Browse courses' }}</Link>
        </section>

        <!-- TODAY'S GOALS + DEADLINES -->
        <div class="grid grid-cols-1 gap-5 sm:gap-6 xl:grid-cols-2" :class="{ 'items-start': upcomingEvents.length + overdueTasks.length < 3 }">
          <TodaysGoalWidget
            :initial-goals="props.todayGoals"
            :suggestions="goalSuggestions"
            :user-id="user?.id"
            :current-lang="currentLang"
            :is-loading="loading"
          />
          <DashSection :title="km ? 'កាលកំណត់ខាងមុខ' : 'Coming up'" href="/student/calendar" :href-label="km ? 'ប្រតិទិន' : 'Calendar'">
            <ul v-if="upcomingEvents.length || overdueTasks.length" class="divide-y divide-(--d-line)">
              <li v-for="task in overdueTasks" :key="`late-${task.id}`" data-overdue>
                <Link :href="task.href" class="group flex items-start gap-5 rounded-md py-4">
                  <span class="w-11 shrink-0 text-center text-(color:--d-accent)">
                    <span class="block text-3xl font-light leading-none tabular-nums">{{ eventDay(task.date)?.day }}</span>
                    <span class="mt-2 block text-sm leading-normal">{{ eventDay(task.date)?.month }}</span>
                  </span>
                  <span class="min-w-0 flex-1">
                    <span class="nav-motion block text-[15px] leading-relaxed text-(color:--d-ink) line-clamp-2 transition-colors group-hover:text-(color:--d-accent)">{{ task.title }}</span>
                    <span class="mt-0.5 block text-[13px] leading-relaxed text-(color:--d-accent)">{{ km ? 'ហួសកំណត់ នៅអាចប្រគល់បាន' : 'Overdue, you can still hand it in' }}</span>
                    <span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ km ? task.course_km : task.course }}</span>
                  </span>
                </Link>
              </li>
              <li v-for="item in upcomingEvents.slice(0, Math.max(2, 4 - overdueTasks.length))" :key="item.id">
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

        <!-- NOTICES + ATTENDANCE: shown once the school has written some -->
        <div v-if="notices.length || props.attendance" class="grid grid-cols-1 items-start gap-5 sm:gap-6" :class="{ 'xl:grid-cols-2': notices.length && props.attendance }">
          <DashSection v-if="notices.length" :title="km ? 'សេចក្តីប្រកាស' : 'Notices'" href="/student/notifications?tab=announcements" :href-label="km ? 'មើលទាំងអស់' : 'View all'">
            <ul class="divide-y divide-(--d-line)">
              <li v-for="a in notices" :key="a.id">
                <Link :href="a.href || '/student/notifications?tab=announcements'" class="group block rounded-md py-4">
                  <span class="flex items-start justify-between gap-4">
                    <span class="nav-motion min-w-0 text-[15px] leading-relaxed text-(color:--d-ink) line-clamp-2 transition-colors group-hover:text-(color:--d-accent)">{{ a.title }}</span>
                    <span v-if="!a.is_read" class="shrink-0 rounded-full border border-(--d-accent) px-2.5 py-0.5 text-xs leading-relaxed text-(color:--d-accent)">{{ km ? 'ថ្មី' : 'New' }}</span>
                  </span>
                  <span class="mt-1 block text-[13px] leading-relaxed text-(color:--d-muted) line-clamp-2">{{ a.body }}</span>
                  <span class="mt-1 block text-[13px] leading-relaxed text-(color:--d-muted)">{{ a.when }}</span>
                </Link>
              </li>
            </ul>
          </DashSection>
          <DashSection v-if="props.attendance" :title="km ? 'វត្តមាន' : 'Attendance'" href="/student/attendance" :href-label="km ? 'មើលទាំងអស់' : 'View all'">
            <p class="text-[42px] font-light leading-[1.1] tabular-nums text-(color:--d-ink) sm:text-6xl">
              <template v-if="props.attendance.rate !== null">{{ props.attendance.rate }}<span class="ml-1 text-xl text-(color:--d-accent) sm:text-2xl">%</span></template>
              <template v-else>–</template>
            </p>
            <p class="mt-3 text-[13px] leading-relaxed text-(color:--d-muted)">{{ km ? `ស្រង់វត្តមាន ${props.attendance.classes} លើក` : `${props.attendance.classes} classes recorded` }}</p>
            <dl class="mt-5 grid grid-cols-4 gap-3 border-t border-(color:--d-line) pt-5">
              <div v-for="s in STATUSES" :key="s">
                <dt class="text-[13px] leading-relaxed text-(color:--d-muted)">{{ statusName(s) }}</dt>
                <dd class="mt-1 text-2xl font-light tabular-nums text-(color:--d-ink)">{{ props.attendance[s] }}</dd>
              </div>
            </dl>
            <p class="mt-5 text-[13px] leading-relaxed text-(color:--d-muted)">{{ km ? 'ចុងក្រោយ' : 'Latest' }} {{ day(props.attendance.last.date) }}, {{ km ? props.attendance.last.course_km : props.attendance.last.course }}: <span class="text-(color:--d-ink)">{{ statusName(props.attendance.last.status) }}</span></p>
          </DashSection>
        </div>

        <!-- OTHER COURSES -->
        <section v-if="courseProgressList.length" class="py-14 sm:py-20">
          <header class="text-center">
            <p class="text-sm leading-relaxed text-(color:--d-muted)">{{ km ? `វគ្គសិក្សារបស់អ្នក រៀនបានមធ្យម ${props.overview?.learningProgress ?? 0}%` : `Your courses, ${props.overview?.learningProgress ?? 0}% done on average` }}</p>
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
                    <CourseMark :title="course.title" :type="course.iconType" class="size-7" />
                  </span>
                  <span class="mt-5 text-lg font-medium leading-[1.65] text-(color:--d-ink) line-clamp-2">{{ km ? (course.title_kh || course.title) : course.title }}</span>
                  <span class="mb-6 mt-1 text-sm leading-relaxed text-(color:--d-muted) line-clamp-1">{{ km ? (course.major_kh || course.major_name) : course.major_name }}</span>
                  <span class="mt-auto flex items-baseline justify-between gap-3 border-t border-(color:--d-line) pt-4 text-[13px] leading-relaxed text-(color:--d-muted)">
                    <span class="min-w-0 truncate">{{ course.progress === 100 ? '' : `${course.lessons_done ?? 0}/` }}{{ course.lessons_total ?? 0 }} {{ km ? 'មេរៀន' : 'lessons' }} · {{ km ? (course.teacher_kh || course.teacher) : course.teacher }}</span>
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

        <GuideShow v-if="totalCoursesCount" :km="km" :course="guideCourse" :allowed="mayOpen" />

        <!-- SKILL PRACTICE -->
        <section v-if="props.skillPractice?.total" class="flex flex-col gap-6 rounded-[14px] border border-(color:--d-line) bg-(--d-panel) p-5 sm:p-7 lg:flex-row lg:items-center lg:gap-10">
          <div class="min-w-0 flex-1">
            <h2 class="text-xl font-normal leading-normal text-(color:--d-ink) sm:text-2xl">{{ km ? 'អនុវត្តជំនាញ' : 'Skill practice' }}</h2>
            <p class="mt-1 text-sm leading-relaxed text-(color:--d-muted)">
              {{ km ? (props.skillPractice?.majorNameKh || props.skillPractice?.majorName || '') : (props.skillPractice?.majorNameEn || '') }}<template v-if="props.skillPractice?.newCount">{{ km ? ` មានលំហាត់ថ្មី ${props.skillPractice.newCount}` : `, ${props.skillPractice.newCount} new` }}</template><template v-else-if="props.skillPractice?.streak">{{ km ? ` ${props.skillPractice.streak} ថ្ងៃជាប់គ្នា` : `, ${props.skillPractice.streak}-day streak` }}</template>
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

        <!-- RECENT ACTIVITY -->
          <DashSection :title="km ? 'សកម្មភាពថ្មីៗ' : 'Recent activity'" href="/student/progress/learning-time" :href-label="km ? 'មើលទាំងអស់' : 'View all'">
            <ul v-if="allRecentActivities.length" class="-mx-2 sm:-mx-3">
              <li v-for="act in allRecentActivities.slice(0, 5)" :key="act.id">
                <Link :href="act.href" class="nav-motion group flex items-center gap-4 rounded-[14px] px-2 py-3 transition-colors hover:bg-(--d-raised) sm:px-3">
                  <span class="grid size-11 shrink-0 place-items-center"><img :src="`/images/glyphs/${activityIcon(act.type)}.svg`" alt="" class="size-8" /></span>
                  <span class="min-w-0 flex-1">
                    <span class="block truncate text-[15px] leading-relaxed text-(color:--d-ink) sm:text-base">{{ act.cleanTitle }}</span>
                    <span class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ itemTypeLabel(act.type) }} · {{ km ? (act.course_km || act.course) : act.course }}</span>
                  </span>
                  <span class="shrink-0 text-right">
                    <span class="inline-flex h-7 items-center rounded-full border px-3 text-[13px] tabular-nums" :class="activityResult(act).good ? 'border-(--d-done)/40 bg-(--d-done)/10 text-(color:--d-done)' : 'border-(--d-line-strong) text-(color:--d-ink)'">{{ activityResult(act).text }}</span>
                    <span class="mt-1 block text-xs leading-relaxed text-(color:--d-muted)">{{ km ? (act.time_km || act.time) : act.time }}</span>
                  </span>
                </Link>
              </li>
            </ul>
            <p v-else class="py-8 text-[15px] leading-relaxed text-(color:--d-muted)">{{ km ? 'មិនទាន់មានសកម្មភាពថ្មីៗនៅឡើយទេ។' : 'No recent learning activity yet.' }}</p>
          </DashSection>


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
.hero-name { background: linear-gradient(to right, var(--d-accent), transparent) left bottom / 100% 2px no-repeat; overflow-wrap: anywhere; }
</style>
