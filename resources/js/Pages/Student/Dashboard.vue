<script setup lang="ts">
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import { Link, usePage, router } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import TodaysGoalWidget from '@/Components/Student/TodaysGoalWidget.vue'
import CourseMark from '@/Components/Student/CourseMark.vue'
import { canInstall, installApp } from '@/offline/install'
import WeeklyChart from '@/Components/Student/WeeklyChart.vue'
import WorkRing from '@/Components/Student/WorkRing.vue'
import CourseColumns from '@/Components/Student/CourseColumns.vue'
import { canOpen } from '@/Components/Student/studentNav'
import DashSection from '@/Components/Student/DashSection.vue'
import { STATUSES, statusName, type Status, type Summary } from '@/Components/Attendance/attendance'
import { formatMoment } from '@/composables/cambodiaTime'
import GuideShow from '@/Components/Student/GuideShow.vue'
import type { DashIconName } from '@/Components/Student/dashIcons'
import { i18n } from '@/Services/i18n'
import {
  Play,
  RefreshCw,
  ArrowRight,
  Download,
} from 'lucide-vue-next'

const props = defineProps<{
  // true when the server showed its stored copy and is rebuilding it in the background
  dashboardStale?: boolean
  dashboardUnavailable?: boolean
  // when the database did not answer: the time of the stored numbers shown instead, and the parts without numbers
  dashboardOldAt?: number | null
  failedParts?: string[]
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
    submittedAssignments?: number
    weeks?: Array<{ start: string; lessons: number; work: number }>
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
}>()

const page = usePage<any>()
const user = computed(() => page.props.auth?.user || {})
const currentLang = computed(() => i18n.locale.value)

const loading = computed(() => !props.stats)
const isRefreshing = ref(false)
const refreshDashboard = () => {
  if (isRefreshing.value) return
  isRefreshing.value = true
  router.get('/student/dashboard', { refresh: 1 }, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    only: [
      'dashboardUnavailable',
      'dashboardOldAt',
      'failedParts',
      'dashboardStale',
      'studentProfile',
      'hasStudiedBefore',
      'stats',
      'overview',
      'continueCourse',
      'dbCourses',
      'upcomingEvents',
      'todayGoals',
      'skillPractice',
      'unreadAnnouncementsCount',
      'announcements',
      'attendance',
      'dashboardSentAt',
      'academicTerm',
    ],
    onSuccess: () => {
      // Keep ?refresh=1 out of the address: with it every later reload would skip the stored copy.
      router.replace({ url: '/student/dashboard', preserveState: true, preserveScroll: true })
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
  if (needsReload()) scheduleFreshReload()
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
// Also when the database did not answer: the page asks again by itself until the numbers are complete.
const troubled = computed(() => !!(props.dashboardUnavailable || props.dashboardOldAt || props.failedParts?.length))
const needsReload = () => !!props.dashboardStale || troubled.value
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
      onFinish: () => { if (needsReload()) scheduleFreshReload() },
    })
  }, FRESH_RELOAD_DELAYS[freshReloadAttempt])
}
onBeforeUnmount(() => {
  if (freshReloadTimer) clearTimeout(freshReloadTimer)
  freshReloadTimer = null
  freshReloadAttempt = FRESH_RELOAD_DELAYS.length
})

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

// Upcoming quizzes, assignments and live classes
const upcomingEvents = computed(() => {
  if (props.upcomingEvents && props.upcomingEvents.length > 0) {
    return props.upcomingEvents
  }
  return []
})

// Work that is late but still accepted. It comes before what is ahead.
const overdueTasks = computed(() => props.overview?.overdueTasks ?? [])
const overdueCount = computed(() => props.overview?.overdueAssignments ?? 0)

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
  alert?: string | null
}

// The headline numbers. Every value comes from the student's own records.
// The light on a card's edge has the colour of its icon (public/images/duo).
const EDGE: Record<string, string> = { courses: '#a78bff', progress: '#46c2b6', assignment: '#ff8a3d', score: '#ffb733', attendance: '#4d9bff', play: '#ff8a3d', ai: '#a78bff', lab: '#46c2b6', practice: '#ff8a3d' }
const edgeOf = (icon: string) => EDGE[icon.replace(/^.*\/|\.svg$/g, '')] ?? '#4d9bff'

const kpiCards = computed<KpiCardData[]>(() => {
  const km = currentLang.value === 'km'
  const o = props.overview
  const enrolled = coursesToDisplay.value
  const inProgress = enrolled.filter((c) => c.status === 'in_progress').length
  const finished = enrolled.filter((c) => c.status === 'completed').length
  const count = (status: string) => enrolled.filter((c) => c.status === status).length
  // The parts add up to the number on the card.
  const courseParts = [
    [inProgress, 'កំពុងរៀន', 'in progress'],
    [finished, 'រៀនចប់', 'completed'],
    [count('not_started'), 'មិនទាន់ចាប់ផ្តើម', 'not started'],
    [count('no_content'), 'មិនទាន់មានមេរៀន', 'without lessons'],
  ].filter(([n]) => n).map(([n, kmName, enName]) => (km ? `${kmName} ${n}` : `${n} ${enName}`)).join(' · ')
  const scored = [
    o?.scoredQuizzes ? `Quiz ${o.scoredQuizzes}` : '',
    o?.gradedAssignments ? (km ? `កិច្ចការ ${o.gradedAssignments}` : `${o.gradedAssignments} assignments`) : '',
  ].filter(Boolean).join(' · ')
  const noWork = props.failedParts?.includes('work')
  const notRead = km ? 'ទាញទិន្នន័យមិនបាន' : 'Could not be loaded'
  const open = (o?.pendingAssignments ?? 0) + (o?.overdueAssignments ?? 0)
  const seen = props.attendance
  return [
    { key: 'enrolled', icon: 'courses', label: km ? 'វគ្គសិក្សារបស់ខ្ញុំ' : 'My courses', value: o?.courses ?? enrolled.length,
      caption: courseParts || (km ? 'មិនទាន់មានវគ្គ' : 'No courses yet'), href: '/student/my-courses/enrolled' },
    { key: 'in_progress', icon: 'progress', label: km ? 'វឌ្ឍនភាពសិក្សា' : 'Learning progress', value: `${o?.learningProgress ?? 0}%`,
      caption: km ? 'មធ្យមនៃវគ្គទាំងអស់' : 'Average of all courses', href: '/student/progress/learning-time' },
    { key: 'goals', icon: 'assignment', label: km ? 'កិច្ចការមិនទាន់ប្រគល់' : 'Pending work', value: noWork ? '–' : open,
      caption: noWork ? notRead : o?.overdueAssignments ? (km ? `ហួសកំណត់ ${o.overdueAssignments}` : `${o.overdueAssignments} overdue`) : (km ? 'គ្មានកិច្ចការហួសកំណត់' : 'Nothing overdue'),
      alert: o?.overdueAssignments ? 'overdue' : null, href: '/student/assignments' },
    { key: 'quiz', icon: 'score', label: km ? 'ពិន្ទុមធ្យម' : 'Average score', value: o?.averageScore == null ? '–' : `${o.averageScore}%`,
      caption: noWork ? notRead : scored || (km ? 'មិនទាន់មានពិន្ទុ' : 'Nothing scored yet'), href: '/student/quizzes/scores' },
    { key: 'calendar', icon: 'attendance', label: km ? 'វត្តមាន' : 'Attendance', value: seen?.rate == null ? '–' : `${seen.rate}%`,
      caption: seen ? STATUSES.filter((status) => seen[status]).map((status) => `${statusName(status)} ${seen[status]}`).join(' · ') : props.failedParts?.includes('attendance') ? notRead : (km ? 'មិនទាន់ស្រង់វត្តមាន' : 'Not recorded yet'), href: '/student/attendance' },
  ]
})

const km = computed(() => currentLang.value === 'km')
const noticeIcon = (title: string) =>
  /exam|quiz|ប្រឡង|សំណួរ/i.test(title) ? 'exam' : /semester|enrol|schedule|calendar|holiday|ឆមាស|ចុះឈ្មោះ|កាលវិភាគ|ឈប់សម្រាក/i.test(title) ? 'calendar' : 'announcement'
const notices = computed(() => (props.announcements ?? []).slice(0, 3).map((a) => ({
  ...a,
  title: km.value ? a.title_kh || a.title_en : a.title_en || a.title_kh,
  body: km.value ? a.body_kh || a.body_en : a.body_en || a.body_kh,
  when: a.published_at ? formatMoment(a.published_at, km.value, false) : '',
  icon: noticeIcon(`${a.title_en} ${a.title_kh}`),
})))
const oldTime = computed(() => props.dashboardOldAt ? new Intl.DateTimeFormat('en-GB', { hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Phnom_Penh' }).format(props.dashboardOldAt) : '')
const notStartedYet = computed(() => continueCourseData.value?.state === 'not_started')

const chartCourses = computed(() =>
  coursesToDisplay.value.filter((c) => c.status !== 'no_content').slice(0, 8).map((c) => ({
    id: c.id,
    title: c.title,
    type: c.iconType,
    name: km.value ? c.title_kh || c.title : c.title,
    progress: Math.round(Number(c.progress) || 0),
    // A course the school closed as completed can have lessons added later: no "1/3" next to 100 %.
    done: c.progress === 100 ? c.lessons_total ?? 0 : c.lessons_done ?? 0,
    total: c.lessons_total ?? 0,
    href: c.overview_url || c.href,
  }))
)
const workParts = computed(() => {
  const o = props.overview
  return [
    { key: 'graded', name: km.value ? 'មានពិន្ទុហើយ' : 'Marked', count: o?.gradedAssignments ?? 0, colour: 'var(--c-green)' },
    { key: 'submitted', name: km.value ? 'រង់ចាំពិន្ទុ' : 'Waiting for marks', count: o?.submittedAssignments ?? 0, colour: 'var(--c-violet)' },
    { key: 'open', name: km.value ? 'ត្រូវធ្វើ' : 'To do', count: o?.pendingAssignments ?? 0, colour: 'var(--c-grey)' },
    { key: 'overdue', name: km.value ? 'ហួសកំណត់' : 'Overdue', count: o?.overdueAssignments ?? 0, colour: 'var(--c-orange)' },
  ]
})
// One plain sentence over each chart, so nobody has to work the picture out.
const workLeft = computed(() => (props.overview?.pendingAssignments ?? 0) + overdueCount.value)
const workDone = computed(() => (props.overview?.gradedAssignments ?? 0) + (props.overview?.submittedAssignments ?? 0))
const finishedCourses = computed(() => chartCourses.value.filter((c) => c.progress === 100).length)
const STATUS_NAMES: Record<string, [string, string]> = {
  completed: ['រៀនចប់', 'Completed'],
  in_progress: ['កំពុងរៀន', 'In progress'],
  not_started: ['មិនទាន់ចាប់ផ្តើម', 'Not started'],
  no_content: ['មិនទាន់មានមេរៀន', 'No lessons yet'],
}
const courseRows = computed(() => coursesToDisplay.value.slice(0, 8).map((c) => ({
  id: c.id,
  title: c.title,
  type: c.iconType,
  status: c.status,
  name: km.value ? c.title_kh || c.title : c.title,
  teacher: (km.value ? c.teacher_kh || c.teacher : c.teacher) || '',
  progress: Math.round(Number(c.progress) || 0),
  lessons: c.status === 'no_content' ? '–' : `${c.progress === 100 ? c.lessons_total ?? 0 : c.lessons_done ?? 0}/${c.lessons_total ?? 0}`,
  state: STATUS_NAMES[c.status]?.[km.value ? 0 : 1] ?? c.statusLabel,
  last: (km.value ? c.last_accessed_km || c.last_accessed : c.last_accessed) || '–',
  href: c.overview_url || c.href,
})))
// Pages the Admin closed for students are left out, as in the sidebar.
const quickAccess = computed(() => {
  const saved = (page.props as any)?.student_permissions
  const allowed = Array.isArray(saved) ? saved : null
  const practice = props.skillPractice
  return [
    { image: '/images/duo/ai.svg', title: km.value ? 'ជំនួយការ AI' : 'AI Assistant', note: km.value ? 'សួរសំណួរអំពីមេរៀន' : 'Ask about your lessons', href: '/student/ai-tutor/chat' },
    { image: '/images/duo/lab.svg', title: km.value ? 'បន្ទប់ពិសោធន៍' : 'Virtual Lab', note: km.value ? 'អនុវត្តតាមជំនាញ' : 'Practise by major', href: '/student/practice-lab' },
    ...(practice?.total ? [{ image: '/images/duo/practice.svg', title: km.value ? 'អនុវត្តជំនាញ' : 'Skill practice', note: km.value ? `បានបញ្ចប់ ${practice.total - practice.remaining}/${practice.total}` : `${practice.total - practice.remaining}/${practice.total} completed`, href: practice.href || '/student/skill-practice' }] : []),
  ]
    .filter((q) => canOpen(q.href, allowed))
    .map((q) => ({ ...q, install: false }))
    // Only while the browser really offers to install the app.
    .concat(canInstall.value ? [{ image: '/images/duo/install.svg', title: km.value ? 'ដំឡើង App' : 'Install the app', note: km.value ? 'បើក E-LMS ពីអេក្រង់ដើម' : 'Open E-LMS from your home screen', href: '#install', install: true }] : [])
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

      <!-- GREETING + CONTINUE LEARNING, the one next step -->
      <header class="grid items-center gap-4 pb-4 sm:pb-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)] lg:gap-6">
        <div class="min-w-0">
          <h1 class="text-[22px] font-light leading-[1.5] text-(color:--d-ink) [overflow-wrap:anywhere] sm:text-[26px]">
            {{ greeting }} <span class="text-(color:--d-accent)">{{ studentName }}</span>
          </h1>
          <p class="mt-1 flex flex-wrap items-center gap-x-3 text-sm leading-relaxed text-(color:--d-muted)">
            <span class="tabular-nums">{{ studentCode }}</span>
            <span v-if="majorName">{{ majorName }}</span>
            <Link
              v-if="props.academicTerm?.en || props.academicTerm?.km"
              href="/student/calendar?show=term"
              prefetch="hover"
              cache-for="3m"
              class="inline-flex min-h-11 items-center underline decoration-(--d-line-strong) underline-offset-4 hover:text-(color:--d-ink) sm:min-h-6"
              :title="km ? 'មើលប្រតិទិនឆ្នាំសិក្សា និងឆមាស' : 'View academic calendar'"
            >{{ km ? latinDigits(props.academicTerm.km || props.academicTerm.en) : (props.academicTerm.en || props.academicTerm.km) }}</Link>
          </p>
        </div>
        <section v-if="continueCourseData" data-continue :aria-label="km ? 'បន្តការសិក្សា' : 'Continue learning'" class="dash-glow flex min-w-0 flex-col gap-3 rounded-[24px] p-4 sm:flex-row sm:items-center sm:gap-4">
          <div class="flex min-w-0 flex-1 items-center gap-3.5">
            <span class="grid size-11 shrink-0 place-items-center rounded-full border border-(color:--d-line-strong)">
              <CourseMark :title="continueCourseData.title || ''" :type="continueIcon" class="size-6" />
            </span>
            <div class="min-w-0 flex-1">
              <h2 class="line-clamp-2 text-[15px] font-normal leading-relaxed text-(color:--d-ink) sm:line-clamp-1" :title="continueTitle">{{ continueTitle }}</h2>
              <p class="line-clamp-2 text-sm leading-relaxed text-(color:--d-muted) sm:line-clamp-1">
                {{ continueCourseData.progress === 100 ? (km ? 'មេរៀនចុងក្រោយ' : 'Last lesson') : notStartedYet ? (km ? 'មេរៀនដំបូង' : 'First lesson') : (km ? 'មេរៀនបន្ទាប់' : 'Next lesson') }}:
                {{ km ? (continueCourseData.lastLesson_kh || continueCourseData.lastLesson) : continueCourseData.lastLesson }}
              </p>
            </div>
          </div>
          <Link :href="continueCourseData.href" class="dash-solid h-11 shrink-0 pl-2.5 pr-5 text-sm">
            <span class="dash-play" aria-hidden="true"><Play class="size-3 translate-x-px fill-current" /></span>
            {{ continueCourseData.progress === 100 ? (km ? 'ពិនិត្យវគ្គឡើងវិញ' : 'Review course') : notStartedYet ? (km ? 'ចាប់ផ្តើមរៀន' : 'Start learning') : (km ? 'រៀនបន្ត' : 'Continue learning') }}
          </Link>
        </section>
        <section v-else-if="totalCoursesCount" class="dash-glow flex flex-col items-start gap-3 rounded-[24px] p-4 sm:flex-row sm:items-center sm:justify-between">
          <h2 class="text-[15px] font-normal leading-relaxed text-(color:--d-ink)">{{ km ? 'មិនទាន់មានវគ្គសិក្សាកំពុងរៀននៅឡើយទេ។' : 'No active courses in progress yet.' }}</h2>
          <Link href="/student/browse" prefetch cache-for="30s" class="dash-solid h-11 shrink-0 px-5 text-sm">{{ km ? 'ស្វែងរកវគ្គសិក្សា' : 'Browse courses' }}</Link>
        </section>
      </header>

      <div v-if="dashboardUnavailable" role="alert" class="flex flex-wrap items-center justify-between gap-4 rounded-[28px] border border-amber-400/40 bg-amber-50 p-5 text-amber-900 dark:bg-amber-400/10 dark:text-amber-100">
        <p>{{ km ? 'មិនអាចទាញទិន្នន័យសិក្សាបានទេ។ សូមចុច «ផ្ទុកឡើងវិញ»។' : 'Your learning data could not be loaded. Please select Refresh.' }}</p>
        <button type="button" :disabled="isRefreshing" class="dash-outline h-11 px-5 text-sm" @click="refreshDashboard">
          <RefreshCw class="size-4" :class="{ 'animate-spin': isRefreshing }" aria-hidden="true" />
          <span aria-live="polite">{{ isRefreshing ? (km ? 'កំពុងផ្ទុក...' : 'Syncing...') : (km ? 'ផ្ទុកឡើងវិញ' : 'Refresh') }}</span>
        </button>
      </div>
      <div v-else class="space-y-3 sm:space-y-4">
        <div v-if="troubled" role="status" data-old-numbers class="flex flex-wrap items-center justify-between gap-3 rounded-[24px] border border-amber-400/40 bg-amber-50 px-5 py-3 text-sm leading-relaxed text-amber-900 dark:bg-amber-400/10 dark:text-amber-100">
          <p v-if="props.dashboardOldAt">{{ km ? `Database ឆ្លើយមិនទាន់។ លេខទាំងនេះពីម៉ោង ${oldTime} ហើយនឹងប្តូរដោយខ្លួនឯង។` : `The database is slow to answer. These numbers are from ${oldTime} and will update by themselves.` }}</p>
          <p v-else>{{ km ? 'ទិន្នន័យខ្លះទាញមិនបាន។ ទំព័រកំពុងព្យាយាមម្តងទៀត។' : 'Some data could not be loaded. The page is trying again.' }}</p>
          <button type="button" :disabled="isRefreshing" class="dash-outline h-11 px-4 text-sm sm:h-10" @click="refreshDashboard">
            <RefreshCw class="size-4" :class="{ 'animate-spin': isRefreshing }" aria-hidden="true" />{{ km ? 'ផ្ទុកឡើងវិញ' : 'Refresh' }}
          </button>
        </div>

        <!-- NUMBERS -->
        <section :aria-busy="loading" :aria-label="km ? 'ស្ថិតិសិក្សា' : 'Learning statistics'" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-5">
          <Link
            v-for="card in kpiCards"
            :key="card.key"
            :href="card.href"
            :prefetch="canPrefetch(card.href)"
            cache-for="3m"
            class="edge-light dash-glow dash-kpi nav-motion flex min-w-0 flex-col rounded-[24px] p-4 last:col-span-2 lg:last:col-span-1"
            :style="{ '--edge': edgeOf(card.icon) }"
          >
            <span class="flex items-center gap-2 sm:gap-3">
              <img :src="`/images/duo/${card.icon}.svg`" alt="" class="size-10 shrink-0 sm:size-11" />
              <span class="edge-title nav-motion min-w-0 text-sm leading-normal [overflow-wrap:anywhere] text-(color:--d-muted)">{{ card.label }}</span>
            </span>
            <span class="mt-auto flex items-baseline whitespace-nowrap pt-2 text-[32px] font-light leading-[1.15] tabular-nums text-(color:--d-ink) sm:text-[36px]">
              <span v-if="loading" class="text-(color:--d-muted)">–</span>
              <template v-else>
                <span v-for="(part, i) in valueParts(card.value)" :key="i">{{ part.n }}<span v-if="part.u" class="ml-1 text-lg text-(color:--d-muted)">{{ part.u }}</span></span>
              </template>
            </span>
            <span class="mt-1 text-sm leading-relaxed" :class="card.alert ? 'text-(color:--d-accent)' : 'text-(color:--d-muted)'">{{ card.caption }}</span>
          </Link>
        </section>

        <!-- HOW E-LMS WORKS: only until the student has a first course -->
        <GuideShow v-if="!loading && !totalCoursesCount" :km="km" :course="guideCourse" :allowed="mayOpen" />

        <template v-if="totalCoursesCount">
          <!-- THREE CHARTS -->
          <div class="grid grid-cols-1 gap-3 sm:gap-4 md:grid-cols-2 xl:grid-cols-3">
            <DashSection class="md:col-span-2 xl:col-span-1" :title="km ? 'ការរៀនក្នុង 8 សប្តាហ៍' : 'My last 8 weeks'">
              <p v-if="props.failedParts?.includes('work')" class="flex flex-1 items-center justify-center py-10 text-sm text-(color:--d-muted)">{{ km ? 'ទាញទិន្នន័យមិនបាន' : 'Could not be loaded' }}</p>
              <WeeklyChart v-else :weeks="props.overview?.weeks ?? []" :km="km" />
            </DashSection>
            <DashSection :title="km ? 'កិច្ចការទាំងអស់' : 'All assignments'">
              <p v-if="workLeft + workDone && !props.failedParts?.includes('work')" class="mb-4 text-[15px] leading-relaxed text-(color:--d-ink)">
                <template v-if="workLeft">{{ km ? `នៅសល់ ${workLeft} ត្រូវប្រគល់` : `${workLeft} left to hand in` }}<span v-if="overdueCount" class="text-(color:--d-accent)">{{ km ? ` ហួសកំណត់ ${overdueCount}` : `, ${overdueCount} overdue` }}</span></template>
                <template v-else>{{ km ? 'ប្រគល់អស់ហើយ ល្អណាស់' : 'All handed in, well done' }}</template>
              </p>
              <WorkRing :parts="props.failedParts?.includes('work') ? [] : workParts" :done="props.failedParts?.includes('work') ? null : workDone" :centre="km ? 'ប្រគល់រួច' : 'handed in'" :empty="props.failedParts?.includes('work') ? (km ? 'ទាញទិន្នន័យមិនបាន' : 'Could not be loaded') : (km ? 'មិនទាន់មានកិច្ចការទេ' : 'No assignments yet')" />
            </DashSection>
            <DashSection :title="km ? 'វឌ្ឍនភាពតាមវគ្គ' : 'Progress per course'">
              <p v-if="chartCourses.length" class="mb-4 text-[15px] leading-relaxed text-(color:--d-ink)">{{ km ? `រៀនចប់ ${finishedCourses} ក្នុង ${chartCourses.length} វគ្គ` : `${finishedCourses} of ${chartCourses.length} courses finished` }}</p>
              <CourseColumns v-if="chartCourses.length" :courses="chartCourses" :km="km" />
              <p v-else class="flex flex-1 items-center justify-center py-10 text-center text-sm leading-relaxed text-(color:--d-muted)">{{ km ? 'វគ្គរបស់អ្នកមិនទាន់មានមេរៀនទេ' : 'Your courses have no lessons yet' }}</p>
            </DashSection>
          </div>

          <!-- COURSES IN DETAIL + DEADLINES -->
          <div class="grid grid-cols-1 gap-3 sm:gap-4 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
            <DashSection :title="km ? 'វគ្គសិក្សាលម្អិត' : 'Courses in detail'" href="/student/my-courses/enrolled" :href-label="km ? 'វគ្គទាំងអស់' : 'All courses'">
              <table class="w-full table-fixed text-left text-sm leading-relaxed" data-course-table>
                <thead class="text-(color:--d-muted)">
                  <tr class="border-b border-(color:--d-line)">
                    <th scope="col" class="pb-2 pr-3 font-normal">{{ km ? 'វគ្គ' : 'Course' }}</th>
                    <th scope="col" class="hidden w-18 pb-2 pr-3 font-normal sm:table-cell">{{ km ? 'មេរៀន' : 'Lessons' }}</th>
                    <th scope="col" class="w-24 pb-2 font-normal sm:w-36 sm:pr-4">{{ km ? 'វឌ្ឍនភាព' : 'Progress' }}</th>
                    <th scope="col" class="hidden w-32 pb-2 pr-3 font-normal sm:table-cell">{{ km ? 'ស្ថានភាព' : 'Status' }}</th>
                    <th scope="col" class="hidden w-26 pb-2 font-normal lg:table-cell xl:hidden min-[87.5rem]:table-cell">{{ km ? 'រៀនចុងក្រោយ' : 'Last studied' }}</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="c in courseRows" :key="c.id" class="group relative border-b border-(color:--d-line) last:border-0 hover:bg-[color-mix(in_srgb,var(--d-raised)_50%,transparent)]">
                    <th scope="row" class="py-2 pr-3 font-normal">
                      <span class="flex items-center gap-3">
                        <CourseMark :title="c.title" :type="c.type" class="size-7 shrink-0" />
                        <span class="min-w-0">
                          <Link :href="c.href" class="line-clamp-2 text-[15px] text-(color:--d-ink) after:absolute after:inset-0 after:content-[''] group-hover:text-(color:--d-accent) " :title="c.name">{{ c.name }}</Link>
                          <span class="block truncate text-(color:--d-muted)">{{ c.teacher }}</span>
                        </span>
                      </span>
                    </th>
                    <td class="hidden pr-3 tabular-nums text-(color:--d-ink) sm:table-cell">{{ c.lessons }}</td>
                    <td class="sm:pr-4">
                      <span class="flex items-center gap-2.5">
                        <span class="h-1.5 min-w-0 flex-1 overflow-hidden rounded-full bg-(--d-raised)" aria-hidden="true"><span class="block h-full rounded-full" :style="{ width: c.progress + '%', background: c.progress === 100 ? 'var(--c-green)' : 'var(--c-orange)' }"></span></span>
                        <span class="w-10 text-right tabular-nums text-(color:--d-ink)">{{ c.progress }}%</span>
                      </span>
                    </td>
                    <td class="hidden pr-3 text-(color:--d-muted) sm:table-cell">
                      <span class="flex items-center gap-2"><span class="size-2 shrink-0 rounded-full" :style="{ background: c.status === 'completed' ? 'var(--c-green)' : c.status === 'in_progress' ? 'var(--c-orange)' : 'var(--c-grey)' }" aria-hidden="true"></span>{{ c.state }}</span>
                    </td>
                    <td class="hidden text-(color:--d-muted) lg:table-cell xl:hidden min-[87.5rem]:table-cell">{{ c.last }}</td>
                  </tr>
                </tbody>
              </table>
            </DashSection>
            <DashSection :title="overdueTasks.length ? (km ? 'កាលកំណត់' : 'Deadlines') : (km ? 'កាលកំណត់ខាងមុខ' : 'Coming up')" href="/student/calendar" :href-label="km ? 'ប្រតិទិន' : 'Calendar'">
              <ul v-if="upcomingEvents.length || overdueTasks.length" class="space-y-2.5">
                <li v-for="task in overdueTasks" :key="`late-${task.id}`" data-overdue>
                  <Link :href="task.href" class="dash-row nav-motion group flex items-center gap-4">
                    <span class="dash-date text-(color:--d-accent)">
                      <span class="block text-lg leading-none tabular-nums">{{ eventDay(task.date)?.day }}</span>
                      <span class="mt-0.5 block text-xs leading-normal">{{ eventDay(task.date)?.month }}</span>
                    </span>
                    <span class="min-w-0 flex-1">
                      <span class="nav-motion block text-[15px] leading-relaxed text-(color:--d-ink) line-clamp-2 transition-colors group-hover:text-(color:--d-accent)">{{ task.title }}</span>
                      <span class="mt-0.5 block text-sm leading-relaxed text-(color:--d-accent)">{{ km ? 'ហួសកំណត់ នៅអាចប្រគល់បាន' : 'Overdue, you can still hand it in' }}</span>
                      <span class="block truncate text-sm leading-relaxed text-(color:--d-muted)">{{ km ? task.course_km : task.course }}</span>
                    </span>
                  </Link>
                </li>
                <li v-for="item in upcomingEvents.slice(0, Math.max(2, 4 - overdueTasks.length))" :key="item.id">
                  <Link :href="item.href" class="dash-row nav-motion group flex items-center gap-4">
                    <span class="dash-date" :class="item.status === 'urgent' || item.status === 'due_soon' ? 'text-(color:--d-accent)' : 'text-(color:--d-ink)'">
                      <template v-if="eventDay(item.date)">
                        <span class="block text-lg leading-none tabular-nums">{{ eventDay(item.date)?.day }}</span>
                        <span class="mt-0.5 block text-xs leading-normal">{{ eventDay(item.date)?.month }}</span>
                      </template>
                      <img v-else :src="'/images/duo/quiz.svg'" alt="" class="size-7" />
                    </span>
                    <span class="min-w-0 flex-1">
                      <span class="nav-motion block text-[15px] leading-relaxed text-(color:--d-ink) line-clamp-2 transition-colors group-hover:text-(color:--d-accent)">{{ km ? (item.title_km || item.title) : item.title }}</span>
                      <span class="mt-0.5 block text-sm leading-relaxed text-(color:--d-muted)">{{ eventMeta(item).when }}</span>
                      <span class="block truncate text-sm leading-relaxed text-(color:--d-muted)">{{ eventMeta(item).course }}</span>
                    </span>
                  </Link>
                </li>
              </ul>
              <Link v-if="overdueCount > overdueTasks.length" href="/student/assignments" class="dash-outline mt-3 h-11 w-full px-4 text-sm sm:h-10" data-all-overdue>{{ km ? `មើលកិច្ចការហួសកំណត់ទាំង ${overdueCount}` : `See all ${overdueCount} overdue assignments` }}</Link>
              <p v-if="!upcomingEvents.length && !overdueTasks.length" class="flex flex-1 items-center py-10 text-[15px] leading-relaxed text-(color:--d-muted)">{{ props.failedParts?.includes('deadlines') ? (km ? 'ទាញទិន្នន័យមិនបាន' : 'Could not be loaded') : (km ? 'មិនទាន់មានកាលកំណត់ ឬថ្នាក់រៀនខាងមុខទេ។' : 'No upcoming deadlines or classes.') }}</p>
            </DashSection>
          </div>
        </template>

        <!-- TODAY'S GOALS + QUICK ACCESS -->
        <div class="grid grid-cols-1 gap-3 sm:gap-4 xl:grid-cols-2">
          <TodaysGoalWidget
            :initial-goals="props.todayGoals"
            :suggestions="goalSuggestions"
            :user-id="user?.id"
            :current-lang="currentLang"
            :is-loading="loading"
          />
          <DashSection :title="km ? 'ចូលប្រើរហ័ស' : 'Quick access'">
            <ul class="flex flex-1 flex-col gap-2.5">
              <li v-for="q in quickAccess" :key="q.href" class="flex flex-1">
                <component :is="q.install ? 'button' : Link" v-bind="q.install ? { type: 'button', onClick: installApp } : { href: q.href }" class="edge-light is-row dash-row nav-motion group flex min-h-16 w-full items-center gap-3 text-left" :style="{ '--edge': edgeOf(q.image) }">
                  <span class="grid size-11 shrink-0 place-items-center">
                    <img :src="q.image" alt="" decoding="async" class="size-10 object-contain" />
                  </span>
                  <span class="min-w-0 flex-1">
                    <span class="edge-title nav-motion block text-[15px] leading-relaxed text-(color:--d-ink)">{{ q.title }}</span>
                    <span class="block truncate text-sm leading-relaxed text-(color:--d-muted)">{{ q.note }}</span>
                  </span>
                  <span class="dash-disc nav-motion" aria-hidden="true"><component :is="q.install ? Download : ArrowRight" class="size-[18px]" :stroke-width="2.25" /></span>
                </component>
              </li>
            </ul>
          </DashSection>
        </div>

        <!-- NOTICES: shown once the school has written some -->
        <DashSection v-if="notices.length" :title="km ? 'សេចក្តីប្រកាស' : 'Notices'" href="/student/notifications?tab=announcements" :href-label="km ? 'មើលទាំងអស់' : 'View all'">
          <ul class="space-y-2.5">
            <li v-for="a in notices" :key="a.id">
              <Link :href="a.href || '/student/notifications?tab=announcements'" class="dash-row nav-motion group flex items-start gap-3.5 sm:gap-4">
                <img :src="`/images/duo/${a.icon}.svg`" alt="" decoding="async" class="mt-1 size-10 shrink-0" />
                <span class="min-w-0 flex-1">
                <span class="flex items-start justify-between gap-4">
                  <span class="nav-motion min-w-0 text-[15px] leading-relaxed text-(color:--d-ink) line-clamp-2 transition-colors group-hover:text-(color:--d-accent)">{{ a.title }}</span>
                  <span v-if="!a.is_read" class="shrink-0 rounded-full bg-(--d-accent-fill) px-2.5 py-0.5 text-xs leading-relaxed text-(color:--d-on-accent)">{{ km ? 'ថ្មី' : 'New' }}</span>
                </span>
                <span class="mt-1 block text-sm leading-relaxed text-(color:--d-muted) line-clamp-2">{{ a.body }}</span>
                <span class="mt-1 block text-sm leading-relaxed text-(color:--d-muted)">{{ a.when }}</span>
                </span>
              </Link>
            </li>
          </ul>
        </DashSection>
      </div>
    </div>
  </StudentLayout>
</template>

<style scoped>
@media (prefers-reduced-motion: reduce) {
  .student-dashboard :deep(*:not(.nav-motion)) {
    transition-duration: 0.01ms !important;
    animation-duration: 0.01ms !important;
    animation-iteration-count: 1 !important;
  }
}
</style>
