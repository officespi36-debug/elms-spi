<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue'
import { Link } from '@inertiajs/vue3'
import { i18n } from '@/Services/i18n'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import {
  CalendarDays,
  ChevronLeft,
  ChevronRight,
  Video,
  FileCheck2,
  ClipboardList,
  GraduationCap,
  Clock,
  MapPin,
  ExternalLink,
  CheckCircle2,
  AlertCircle,
  BookOpen,
  Calendar as CalendarIcon,
  Search,
  Download,
  Bell,
  BellRing,
  LayoutGrid,
  List,
  Columns3,
  ArrowRight,
} from 'lucide-vue-next'

interface CourseOption {
  id: number
  title: string
  title_kh?: string
  code?: string | null
}

interface LiveScheduleItem {
  id: number
  type: string
  title: string
  description?: string | null
  course_id?: number | null
  course_title?: string | null
  course_title_kh?: string | null
  module_title?: string | null
  teacher_name?: string | null
  teacher_name_kh?: string | null
  start_at?: string | null
  end_at?: string | null
  date_key?: string | null
  date_label?: string
  time_label?: string
  location_type?: string
  location_label?: string
  room_number?: string | null
  meeting_link?: string | null
  capacity?: number | null
  status?: string
  is_ongoing?: boolean
  is_upcoming?: boolean
}

interface UpcomingQuizItem {
  id: number | string
  title: string
  type: string
  is_post_test?: boolean
  course_id?: number | null
  course_title?: string
  course_title_kh?: string
  module_title?: string | null
  questions_count?: number
  time_limit_minutes?: number | null
  passing_score?: number | null
  max_attempts?: number | null
  attempts_count?: number
  best_score?: number | null
  passed?: boolean
  attempt_status?: string
  due_at?: string | null
  date_key?: string | null
  due_label?: string | null
  due_date_formatted?: string | null
  start_href?: string
}

interface AssignmentDueItem {
  id: number | string
  quiz_id?: number | null
  course_id?: number | null
  course_title?: string
  course_title_kh?: string
  title: string
  due_at?: string | null
  date_key?: string | null
  due_label?: string | null
  due_date_formatted?: string | null
  is_overdue?: boolean
  grace_days?: number | null
  penalty_percent?: number | null
  message_kh?: string | null
  message_en?: string | null
  submission_status?: string
  submitted_score?: number | null
  action_href?: string
}

interface AcademicEventItem {
  id: string
  title: string
  title_kh?: string
  type: string
  type_kh?: string
  category?: string
  date: string
  date_key?: string | null
  location?: string
  location_kh?: string
  status?: string
  description?: string
  description_kh?: string
}

interface CalendarEventItem {
  id: string
  date: string
  type: 'live_class' | 'quiz' | 'assignment' | 'academic' | string
  title: string
  course_id?: number | null
  course_title?: string | null
  course_title_kh?: string | null
  time?: string
  status?: string
  href?: string
  meeting_link?: string | null
}

const props = withDefaults(defineProps<{
  activeTab?: string
  enrolledCourses?: CourseOption[]
  liveSchedules?: LiveScheduleItem[]
  upcomingQuizzes?: UpcomingQuizItem[]
  assignmentsDue?: AssignmentDueItem[]
  academicEvents?: AcademicEventItem[]
  calendarEvents?: CalendarEventItem[]
}>(), {
  activeTab: 'live-class',
  enrolledCourses: () => [],
  liveSchedules: () => [],
  upcomingQuizzes: () => [],
  assignmentsDue: () => [],
  academicEvents: () => [],
  calendarEvents: () => [],
})

const isKm = computed(() => i18n.locale.value === 'km')

const normalizeTab = (t?: string) => {
  if (!t) return 'live-class'
  if (t === 'live') return 'live-class'
  if (t === 'quiz') return 'upcoming-quiz'
  if (t === 'assignment') return 'assignment-due'
  if (t === 'academic') return 'academic-events'
  if (['live-class', 'upcoming-quiz', 'assignment-due', 'academic-events'].includes(t)) return t
  return 'live-class'
}

const currentTab = ref(normalizeTab(props.activeTab))
const viewMode = ref<'month' | 'week' | 'list'>('month')
const selectedCourseId = ref<string>('all')
const selectedStatus = ref<string>('all')
const searchQuery = ref<string>('')
const selectedDateKey = ref<string | null>(null)
const reminders = ref<Record<string, boolean>>({})

const REMINDER_KEY = 'elms_student_calendar_reminders_v1'

const toggleReminder = (id: string) => {
  const next = { ...reminders.value }
  if (next[id]) delete next[id]
  else next[id] = true
  reminders.value = next
  try {
    localStorage.setItem(REMINDER_KEY, JSON.stringify(next))
  } catch {
    // ignore storage errors
  }
}

const now = new Date()
const viewYear = ref(now.getFullYear())
const viewMonth = ref(now.getMonth()) // 0-11
const weekAnchor = ref(new Date(now.getFullYear(), now.getMonth(), now.getDate()))

const formatDateKey = (dt: Date) => {
  const y = dt.getFullYear()
  const m = String(dt.getMonth() + 1).padStart(2, '0')
  const d = String(dt.getDate()).padStart(2, '0')
  return `${y}-${m}-${d}`
}

const todayKey = computed(() => formatDateKey(now))

const khmerMonths = [
  'មករា', 'កុម្ភៈ', 'មីនា', 'មេសា', 'ឧសភា', 'មិថុនា',
  'កក្កដា', 'សីហា', 'កញ្ញា', 'តុលា', 'វិច្ឆិកា', 'ធ្នូ',
]
const englishMonths = [
  'January', 'February', 'March', 'April', 'May', 'June',
  'July', 'August', 'September', 'October', 'November', 'December',
]

const toKhmerDigits = (val: string | number) =>
  String(val).replace(/[0-9]/g, (d) => '០១២៣៤៥៦៧៨៩'[Number(d)])

const monthTitle = computed(() => {
  if (isKm.value) {
    return `ខែ${khmerMonths[viewMonth.value]} ${toKhmerDigits(viewYear.value)}`
  }
  return `${englishMonths[viewMonth.value]} ${viewYear.value}`
})

const weekDays = computed(() =>
  isKm.value
    ? ['អាទិត្យ', 'ច័ន្ទ', 'អង្គារ', 'ពុធ', 'ព្រហ', 'សុក្រ', 'សៅរ៍']
    : ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']
)

const prevPeriod = () => {
  if (viewMode.value === 'week') {
    const d = new Date(weekAnchor.value)
    d.setDate(d.getDate() - 7)
    weekAnchor.value = d
    viewYear.value = d.getFullYear()
    viewMonth.value = d.getMonth()
    return
  }
  if (viewMonth.value === 0) {
    viewMonth.value = 11
    viewYear.value -= 1
  } else {
    viewMonth.value -= 1
  }
}

const nextPeriod = () => {
  if (viewMode.value === 'week') {
    const d = new Date(weekAnchor.value)
    d.setDate(d.getDate() + 7)
    weekAnchor.value = d
    viewYear.value = d.getFullYear()
    viewMonth.value = d.getMonth()
    return
  }
  if (viewMonth.value === 11) {
    viewMonth.value = 0
    viewYear.value += 1
  } else {
    viewMonth.value += 1
  }
}

const goToday = () => {
  const t = new Date()
  viewYear.value = t.getFullYear()
  viewMonth.value = t.getMonth()
  weekAnchor.value = new Date(t.getFullYear(), t.getMonth(), t.getDate())
  selectedDateKey.value = todayKey.value
}

const matchesSearch = (texts: Array<string | null | undefined>) => {
  const q = searchQuery.value.trim().toLowerCase()
  if (!q) return true
  return texts.some((t) => (t || '').toLowerCase().includes(q))
}

const filteredCalendarEvents = computed(() => {
  return (props.calendarEvents || []).filter((ev) => {
    if (selectedCourseId.value !== 'all' && ev.course_id != null && String(ev.course_id) !== selectedCourseId.value) {
      return false
    }
    if (selectedStatus.value === 'upcoming' && ev.status === 'completed') return false
    if (selectedStatus.value === 'completed' && ev.status !== 'completed') return false
    if (!matchesSearch([ev.title, ev.course_title, ev.course_title_kh])) return false
    return true
  })
})

const eventsByDate = computed(() => {
  const map: Record<string, CalendarEventItem[]> = {}
  for (const ev of filteredCalendarEvents.value) {
    if (!ev.date) continue
    if (!map[ev.date]) map[ev.date] = []
    map[ev.date].push(ev)
  }
  return map
})

const calendarCells = computed(() => {
  const firstDay = new Date(viewYear.value, viewMonth.value, 1).getDay()
  const daysInMonth = new Date(viewYear.value, viewMonth.value + 1, 0).getDate()
  const cells: Array<{ day: number | null; dateKey: string | null }> = []

  for (let i = 0; i < firstDay; i++) {
    cells.push({ day: null, dateKey: null })
  }
  for (let d = 1; d <= daysInMonth; d++) {
    const m = String(viewMonth.value + 1).padStart(2, '0')
    const dd = String(d).padStart(2, '0')
    cells.push({ day: d, dateKey: `${viewYear.value}-${m}-${dd}` })
  }
  return cells
})

const weekCells = computed(() => {
  const anchor = new Date(weekAnchor.value)
  const start = new Date(anchor)
  start.setDate(anchor.getDate() - anchor.getDay())
  const days: Array<{ day: number; label: string; dateKey: string; monthLabel: string }> = []
  for (let i = 0; i < 7; i++) {
    const d = new Date(start)
    d.setDate(start.getDate() + i)
    days.push({
      day: d.getDate(),
      label: weekDays.value[i],
      dateKey: formatDateKey(d),
      monthLabel: isKm.value ? khmerMonths[d.getMonth()] : englishMonths[d.getMonth()].slice(0, 3),
    })
  }
  return days
})

const sortedListEvents = computed(() => {
  return [...filteredCalendarEvents.value].sort((a, b) => (a.date || '').localeCompare(b.date || ''))
})

const selectedDayEvents = computed(() => {
  if (!selectedDateKey.value) return []
  return eventsByDate.value[selectedDateKey.value] || []
})

const filteredLiveSchedules = computed(() => {
  return (props.liveSchedules || []).filter((s) => {
    if (selectedCourseId.value !== 'all' && String(s.course_id ?? '') !== selectedCourseId.value) return false
    if (selectedStatus.value === 'upcoming' && !s.is_upcoming) return false
    if (selectedStatus.value === 'completed' && s.is_upcoming) return false
    if (selectedDateKey.value && s.date_key && s.date_key !== selectedDateKey.value) return false
    if (!matchesSearch([s.title, s.course_title, s.course_title_kh, s.teacher_name, s.teacher_name_kh])) return false
    return true
  })
})

const filteredQuizzes = computed(() => {
  return (props.upcomingQuizzes || []).filter((q) => {
    if (selectedCourseId.value !== 'all' && String(q.course_id ?? '') !== selectedCourseId.value) return false
    if (selectedStatus.value === 'upcoming' && q.passed) return false
    if (selectedStatus.value === 'completed' && !q.passed) return false
    if (selectedDateKey.value && q.date_key && q.date_key !== selectedDateKey.value) return false
    if (!matchesSearch([q.title, q.course_title, q.course_title_kh, q.module_title])) return false
    return true
  })
})

const filteredAssignments = computed(() => {
  return (props.assignmentsDue || []).filter((a) => {
    if (selectedCourseId.value !== 'all' && String(a.course_id ?? '') !== selectedCourseId.value) return false
    const isDone = a.submission_status === 'submitted' || a.submission_status === 'graded'
    if (selectedStatus.value === 'upcoming' && isDone) return false
    if (selectedStatus.value === 'completed' && !isDone) return false
    if (selectedDateKey.value && a.date_key && a.date_key !== selectedDateKey.value) return false
    if (!matchesSearch([a.title, a.course_title, a.course_title_kh])) return false
    return true
  })
})

const filteredAcademicEvents = computed(() => {
  return (props.academicEvents || []).filter((ev) => {
    if (selectedDateKey.value && ev.date_key && ev.date_key !== selectedDateKey.value) return false
    if (!matchesSearch([ev.title, ev.title_kh, ev.type, ev.type_kh, ev.description, ev.description_kh])) return false
    return true
  })
})

const eventChipClass = (type: string) => {
  switch (type) {
    case 'live_class':
      return 'bg-blue-500/15 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300 border-blue-500/30'
    case 'quiz':
      return 'bg-emerald-500/15 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300 border-emerald-500/30'
    case 'assignment':
      return 'bg-amber-500/15 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300 border-amber-500/30'
    default:
      return 'bg-purple-500/15 text-purple-700 dark:bg-purple-500/20 dark:text-purple-300 border-purple-500/30'
  }
}

const exportIcs = () => {
  const escapeIcs = (str: string) =>
    str.replace(/\\/g, '\\\\').replace(/;/g, '\\;').replace(/,/g, '\\,').replace(/\n/g, '\\n')

  const lines = [
    'BEGIN:VCALENDAR',
    'VERSION:2.0',
    'PRODID:-//SPILMS//Student Learning Calendar//EN',
    'CALSCALE:GREGORIAN',
  ]

  for (const ev of filteredCalendarEvents.value) {
    if (!ev.date) continue
    const ymd = ev.date.replace(/-/g, '')
    lines.push('BEGIN:VEVENT')
    lines.push(`UID:${ev.id}@spilms.tech`)
    lines.push(`DTSTART;VALUE=DATE:${ymd}`)
    lines.push(`SUMMARY:${escapeIcs(ev.title || 'SPILMS Event')}`)
    if (ev.course_title) {
      lines.push(`DESCRIPTION:${escapeIcs(ev.course_title)}`)
    }
    lines.push('END:VEVENT')
  }

  lines.push('END:VCALENDAR')

  const blob = new Blob([lines.join('\r\n')], { type: 'text/calendar;charset=utf-8' })
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = `spilms-calendar-${viewYear.value}-${String(viewMonth.value + 1).padStart(2, '0')}.ics`
  document.body.appendChild(a)
  a.click()
  document.body.removeChild(a)
  URL.revokeObjectURL(url)
}

onMounted(() => {
  try {
    const saved = localStorage.getItem(REMINDER_KEY)
    if (saved) reminders.value = JSON.parse(saved)
  } catch {
    // ignore
  }
  const urlParams = new URLSearchParams(window.location.search)
  const tabParam = urlParams.get('tab')
  if (tabParam) {
    currentTab.value = normalizeTab(tabParam)
  }
})

watch(() => props.activeTab, (newTab) => {
  if (newTab) currentTab.value = normalizeTab(newTab)
})
</script>

<template>
  <StudentLayout :title="isKm ? 'ប្រតិទិនសិក្សា' : 'Learning Calendar'">
    <div class="space-y-6 pb-8">
      <!-- SUMMARY STAT CARDS -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
        <button
          type="button"
          @click="currentTab = 'live-class'"
          :class="[
            currentTab === 'live-class' ? 'border-blue-500 ring-1 ring-blue-500/30' : 'border-slate-200 dark:border-student-line',
            'rounded-2xl border bg-white dark:bg-student-panel p-4 text-left shadow-sm hover:border-blue-500/60 transition flex items-center justify-between gap-3',
          ]"
        >
          <div>
            <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">{{ isKm ? 'ថ្នាក់រៀនផ្ទាល់' : 'Live Classes' }}</p>
            <p class="text-2xl font-bold text-slate-900 dark:text-white mt-0.5">{{ liveSchedules.length }}</p>
          </div>
          <div class="w-10 h-10 rounded-xl bg-blue-500/12 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
            <Video class="w-5 h-5" />
          </div>
        </button>

        <button
          type="button"
          @click="currentTab = 'upcoming-quiz'"
          :class="[
            currentTab === 'upcoming-quiz' ? 'border-emerald-500 ring-1 ring-emerald-500/30' : 'border-slate-200 dark:border-student-line',
            'rounded-2xl border bg-white dark:bg-student-panel p-4 text-left shadow-sm hover:border-emerald-500/60 transition flex items-center justify-between gap-3',
          ]"
        >
          <div>
            <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">{{ isKm ? 'តេស្តខាងមុខ' : 'Upcoming Quizzes' }}</p>
            <p class="text-2xl font-bold text-slate-900 dark:text-white mt-0.5">{{ upcomingQuizzes.length }}</p>
          </div>
          <div class="w-10 h-10 rounded-xl bg-emerald-500/12 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
            <FileCheck2 class="w-5 h-5" />
          </div>
        </button>

        <button
          type="button"
          @click="currentTab = 'assignment-due'"
          :class="[
            currentTab === 'assignment-due' ? 'border-amber-500 ring-1 ring-amber-500/30' : 'border-slate-200 dark:border-student-line',
            'rounded-2xl border bg-white dark:bg-student-panel p-4 text-left shadow-sm hover:border-amber-500/60 transition flex items-center justify-between gap-3',
          ]"
        >
          <div>
            <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">{{ isKm ? 'កិច្ចការដល់កំណត់' : 'Assignments Due' }}</p>
            <p class="text-2xl font-bold text-slate-900 dark:text-white mt-0.5">{{ assignmentsDue.length }}</p>
          </div>
          <div class="w-10 h-10 rounded-xl bg-amber-500/12 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
            <ClipboardList class="w-5 h-5" />
          </div>
        </button>

        <button
          type="button"
          @click="currentTab = 'academic-events'"
          :class="[
            currentTab === 'academic-events' ? 'border-[#7045F5] ring-1 ring-[#7045F5]/30' : 'border-slate-200 dark:border-student-line',
            'rounded-2xl border bg-white dark:bg-student-panel p-4 text-left shadow-sm hover:border-[#7045F5]/60 transition flex items-center justify-between gap-3',
          ]"
        >
          <div>
            <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">{{ isKm ? 'ព្រឹត្តិការណ៍សិក្សា' : 'Academic Events' }}</p>
            <p class="text-2xl font-bold text-slate-900 dark:text-white mt-0.5">{{ academicEvents.length }}</p>
          </div>
          <div class="w-10 h-10 rounded-xl bg-[#7045F5]/12 text-[#7045F5] dark:text-[#b49bff] flex items-center justify-center shrink-0">
            <GraduationCap class="w-5 h-5" />
          </div>
        </button>
      </div>

      <!-- HEADER & CONTROLS CARD -->
      <div class="rounded-3xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-5 md:p-6 shadow-sm space-y-5">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-slate-200/80 dark:border-student-line pb-4">
          <div class="flex items-start gap-3.5">
            <div class="w-11 h-11 rounded-2xl bg-[#7045F5]/12 dark:bg-[#7045F5]/20 text-[#7045F5] dark:text-[#a88bff] flex items-center justify-center shrink-0">
              <CalendarDays class="w-6 h-6" />
            </div>
            <div>
              <h1 class="text-xl md:text-2xl font-bold text-slate-900 dark:text-white tracking-tight">
                {{ isKm ? 'ប្រតិទិនសិក្សា និងកាលកំណត់' : 'My Learning Calendar' }}
              </h1>
              <p class="text-xs md:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                {{ isKm ? 'តាមដានថ្នាក់ផ្ទាល់ កាលវិភាគប្រឡង កិច្ចការ និងព្រឹត្តិការណ៍សិក្សាទាំងអស់' : 'Track live classes, quizzes, assignment deadlines, and academic milestones' }}
              </p>
            </div>
          </div>

          <!-- View Switcher + Month Nav + Export -->
          <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex rounded-xl border border-slate-200 dark:border-student-line bg-slate-50 dark:bg-student-raised p-0.5">
              <button
                type="button"
                @click="viewMode = 'month'"
                :class="[viewMode === 'month' ? 'bg-[#7045F5] text-white shadow-sm' : 'text-slate-600 dark:text-slate-300', 'inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold transition']"
              >
                <LayoutGrid class="w-3.5 h-3.5" />
                <span>{{ isKm ? 'ខែ' : 'Month' }}</span>
              </button>
              <button
                type="button"
                @click="viewMode = 'week'"
                :class="[viewMode === 'week' ? 'bg-[#7045F5] text-white shadow-sm' : 'text-slate-600 dark:text-slate-300', 'inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold transition']"
              >
                <Columns3 class="w-3.5 h-3.5" />
                <span>{{ isKm ? 'សប្តាហ៍' : 'Week' }}</span>
              </button>
              <button
                type="button"
                @click="viewMode = 'list'"
                :class="[viewMode === 'list' ? 'bg-[#7045F5] text-white shadow-sm' : 'text-slate-600 dark:text-slate-300', 'inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold transition']"
              >
                <List class="w-3.5 h-3.5" />
                <span>{{ isKm ? 'បញ្ជី' : 'List' }}</span>
              </button>
            </div>

            <div class="flex items-center gap-1.5">
              <button
                type="button"
                @click="prevPeriod"
                class="p-2 rounded-xl border border-slate-200 dark:border-student-line bg-slate-50 dark:bg-student-raised text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-[#313338] transition"
                :aria-label="isKm ? 'មុន' : 'Previous'"
              >
                <ChevronLeft class="w-4 h-4" />
              </button>
              <div class="min-w-[132px] text-center text-sm font-bold text-slate-900 dark:text-white px-1">
                {{ monthTitle }}
              </div>
              <button
                type="button"
                @click="nextPeriod"
                class="p-2 rounded-xl border border-slate-200 dark:border-student-line bg-slate-50 dark:bg-student-raised text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-[#313338] transition"
                :aria-label="isKm ? 'បន្ទាប់' : 'Next'"
              >
                <ChevronRight class="w-4 h-4" />
              </button>
              <button
                type="button"
                @click="goToday"
                class="px-3 py-2 rounded-xl bg-[#7045F5] hover:bg-[#5e34e0] text-white text-xs font-semibold transition shadow-sm"
              >
                {{ isKm ? 'ថ្ងៃនេះ' : 'Today' }}
              </button>
            </div>

            <button
              type="button"
              @click="exportIcs"
              class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 dark:border-student-line bg-slate-50 dark:bg-student-raised text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-[#313338] text-xs font-semibold transition"
              :title="isKm ? 'ទាញយកឯកសារប្រតិទិន .ics' : 'Export .ics calendar'"
            >
              <Download class="w-3.5 h-3.5" />
              <span class="hidden sm:inline">.ICS</span>
            </button>
          </div>
        </div>

        <!-- Filters, Search & Legend -->
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div class="flex flex-wrap items-center gap-2">
            <div class="relative">
              <Search class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
              <input :aria-label="isKm ? 'ស្វែងរកព្រឹត្តិការណ៍' : 'Search events'"
                v-model="searchQuery"
                type="text"
                :placeholder="isKm ? 'ស្វែងរកព្រឹត្តិការណ៍...' : 'Search events...'"
                class="pl-8 pr-3 py-2 w-44 sm:w-56 rounded-xl border border-slate-200 dark:border-student-line bg-slate-50 dark:bg-student-raised text-xs text-slate-800 dark:text-slate-200 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#7045F5]/40"
              />
            </div>

            <select :aria-label="isKm ? 'វគ្គសិក្សា' : 'Course'"
              v-model="selectedCourseId"
              class="rounded-xl border border-slate-200 dark:border-student-line bg-slate-50 dark:bg-student-raised px-3 py-2 text-xs font-medium text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-[#7045F5]/40"
            >
              <option value="all">{{ isKm ? 'វគ្គសិក្សាទាំងអស់' : 'All Courses' }}</option>
              <option v-for="c in enrolledCourses" :key="c.id" :value="String(c.id)">
                {{ isKm ? (c.title_kh || c.title) : c.title }}
              </option>
            </select>

            <select :aria-label="isKm ? 'ស្ថានភាព' : 'Status'"
              v-model="selectedStatus"
              class="rounded-xl border border-slate-200 dark:border-student-line bg-slate-50 dark:bg-student-raised px-3 py-2 text-xs font-medium text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-[#7045F5]/40"
            >
              <option value="all">{{ isKm ? 'ស្ថានភាព៖ ទាំងអស់' : 'Status: All' }}</option>
              <option value="upcoming">{{ isKm ? 'ខាងមុខ' : 'Upcoming' }}</option>
              <option value="completed">{{ isKm ? 'បានបញ្ចប់' : 'Completed' }}</option>
            </select>

            <button
              v-if="selectedDateKey"
              type="button"
              @click="selectedDateKey = null"
              class="px-3 py-2 rounded-xl border border-[#7045F5]/30 bg-[#7045F5]/10 text-[#7045F5] dark:text-[#b49bff] text-xs font-semibold hover:bg-[#7045F5]/20 transition"
            >
              {{ selectedDateKey }} ✕
            </button>
          </div>

          <div class="flex flex-wrap items-center gap-3 text-xs font-medium text-slate-600 dark:text-slate-300">
            <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span>{{ isKm ? 'ថ្នាក់ផ្ទាល់' : 'Live Class' }}</span>
            <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>{{ isKm ? 'តេស្ត' : 'Quiz' }}</span>
            <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>{{ isKm ? 'កិច្ចការ' : 'Assignment' }}</span>
            <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-purple-500"></span>{{ isKm ? 'សិក្សា' : 'Academic' }}</span>
          </div>
        </div>
      </div>

      <!-- CALENDAR DISPLAY: MONTH / WEEK / LIST -->
      <div class="rounded-3xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-4 md:p-6 shadow-sm">
        <!-- MONTH VIEW -->
        <template v-if="viewMode === 'month'">
          <div class="grid grid-cols-7 gap-1.5 md:gap-2 text-center text-xs font-semibold text-slate-500 dark:text-slate-400 mb-2">
            <div v-for="wd in weekDays" :key="wd" class="py-1.5">{{ wd }}</div>
          </div>

          <div class="grid grid-cols-7 gap-1.5 md:gap-2">
            <div
              v-for="(cell, idx) in calendarCells"
              :key="idx"
              @click="cell.dateKey && (selectedDateKey = selectedDateKey === cell.dateKey ? null : cell.dateKey)"
              :class="[
                'min-h-[72px] md:min-h-[92px] rounded-2xl border p-1.5 md:p-2 transition text-left flex flex-col gap-1',
                !cell.day
                  ? 'border-transparent bg-transparent pointer-events-none'
                  : cell.dateKey === selectedDateKey
                    ? 'border-[#7045F5] bg-[#7045F5]/8 dark:bg-[#7045F5]/15 cursor-pointer ring-1 ring-[#7045F5]/40'
                    : cell.dateKey === todayKey
                      ? 'border-[#7045F5]/50 bg-[#7045F5]/5 dark:bg-[#7045F5]/10 cursor-pointer'
                      : 'border-slate-200/80 dark:border-student-line bg-slate-50/60 dark:bg-student-panel hover:border-slate-300 dark:hover:border-slate-600 cursor-pointer',
              ]"
            >
              <div v-if="cell.day" class="flex items-center justify-between">
                <span
                  :class="[
                    'inline-flex items-center justify-center w-6 h-6 rounded-full text-xs font-bold',
                    cell.dateKey === todayKey
                      ? 'bg-[#7045F5] text-white'
                      : 'text-slate-700 dark:text-slate-200',
                  ]"
                >
                  {{ isKm ? toKhmerDigits(cell.day) : cell.day }}
                </span>
                <span
                  v-if="cell.dateKey && (eventsByDate[cell.dateKey]?.length || 0) > 2"
                  class="text-[10px] font-semibold text-slate-400"
                >
                  +{{ (eventsByDate[cell.dateKey]?.length || 0) - 2 }}
                </span>
              </div>

              <div v-if="cell.dateKey && eventsByDate[cell.dateKey]?.length" class="space-y-1 overflow-hidden">
                <div
                  v-for="ev in eventsByDate[cell.dateKey].slice(0, 2)"
                  :key="ev.id"
                  :class="[eventChipClass(ev.type), 'px-1.5 py-0.5 rounded-md border text-[10px] font-semibold truncate']"
                  :title="ev.title"
                >
                  {{ ev.title }}
                </div>
              </div>
            </div>
          </div>
        </template>

        <!-- WEEK VIEW -->
        <template v-else-if="viewMode === 'week'">
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-2.5">
            <div
              v-for="day in weekCells"
              :key="day.dateKey"
              @click="selectedDateKey = selectedDateKey === day.dateKey ? null : day.dateKey"
              :class="[
                'rounded-2xl border p-3 min-h-[150px] flex flex-col gap-2 cursor-pointer transition',
                day.dateKey === selectedDateKey
                  ? 'border-[#7045F5] bg-[#7045F5]/8 dark:bg-[#7045F5]/15'
                  : day.dateKey === todayKey
                    ? 'border-[#7045F5]/50 bg-[#7045F5]/5 dark:bg-[#7045F5]/10'
                    : 'border-slate-200 dark:border-student-line bg-slate-50/60 dark:bg-student-panel',
              ]"
            >
              <div class="flex items-center justify-between border-b border-slate-200/70 dark:border-student-line pb-2">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ day.label }}</span>
                <span
                  :class="[
                    day.dateKey === todayKey ? 'bg-[#7045F5] text-white' : 'text-slate-800 dark:text-slate-200',
                    'px-2 py-0.5 rounded-full text-xs font-bold',
                  ]"
                >
                  {{ isKm ? toKhmerDigits(day.day) : day.day }} {{ day.monthLabel }}
                </span>
              </div>

              <div v-if="!eventsByDate[day.dateKey]?.length" class="text-[11px] text-slate-400 my-auto text-center">
                {{ isKm ? 'ទំនេរ' : 'No events' }}
              </div>
              <div v-else class="space-y-1.5">
                <Link
                  v-for="ev in eventsByDate[day.dateKey]"
                  :key="ev.id"
                  :href="ev.href || '/student/calendar'"
                  @click.stop
                  :class="[eventChipClass(ev.type), 'block px-2 py-1.5 rounded-xl border text-[11px] font-semibold']"
                >
                  <div class="truncate">{{ ev.title }}</div>
                  <div class="text-[10px] opacity-80 mt-0.5">{{ ev.time || '—' }}</div>
                </Link>
              </div>
            </div>
          </div>
        </template>

        <!-- LIST VIEW -->
        <template v-else>
          <div v-if="sortedListEvents.length === 0" class="py-10 text-center text-sm text-slate-500 dark:text-slate-400">
            {{ isKm ? 'មិនមានព្រឹត្តិការណ៍ត្រូវនឹងការស្វែងរកទេ។' : 'No calendar events match your filters.' }}
          </div>
          <div v-else class="divide-y divide-slate-100 dark:divide-student-line">
            <Link
              v-for="ev in sortedListEvents"
              :key="ev.id"
              :href="ev.href || '/student/calendar'"
              class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 py-3 px-2 rounded-xl hover:bg-slate-50 dark:hover:bg-student-raised transition"
            >
              <div class="flex items-center gap-3 min-w-0">
                <span class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-student-raised text-xs font-mono font-semibold text-slate-700 dark:text-slate-300 shrink-0">
                  {{ ev.date }}
                </span>
                <div class="min-w-0">
                  <p class="text-sm font-bold text-slate-900 dark:text-white truncate">{{ ev.title }}</p>
                  <p class="text-xs text-slate-500 dark:text-slate-400 truncate">
                    {{ (isKm ? (ev.course_title_kh || ev.course_title) : ev.course_title) || 'SPI E-LMS' }} · {{ ev.time || '—' }}
                  </p>
                </div>
              </div>
              <span :class="[eventChipClass(ev.type), 'px-2.5 py-0.5 rounded-full border text-[11px] font-semibold self-start sm:self-center shrink-0']">
                {{ ev.type }}
              </span>
            </Link>
          </div>
        </template>

        <!-- Selected Day Detail Strip -->
        <div
          v-if="selectedDateKey && viewMode !== 'list'"
          class="mt-4 pt-4 border-t border-slate-200 dark:border-student-line space-y-2"
        >
          <div class="flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2">
              <CalendarIcon class="w-4 h-4 text-[#7045F5]" />
              <span>{{ isKm ? `ព្រឹត្តិការណ៍ថ្ងៃ ${selectedDateKey}` : `Events on ${selectedDateKey}` }}</span>
            </h3>
            <span class="text-xs text-slate-500 dark:text-slate-400">
              {{ selectedDayEvents.length }} {{ isKm ? 'ព្រឹត្តិការណ៍' : 'events' }}
            </span>
          </div>

          <div v-if="selectedDayEvents.length === 0" class="text-xs text-slate-500 dark:text-slate-400 py-2">
            {{ isKm ? 'មិនមានព្រឹត្តិការណ៍នៅថ្ងៃនេះទេ។' : 'No scheduled events on this date.' }}
          </div>
          <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
            <Link
              v-for="ev in selectedDayEvents"
              :key="ev.id"
              :href="ev.href || '/student/calendar'"
              class="flex items-center justify-between gap-3 p-3 rounded-2xl border border-slate-200 dark:border-student-line bg-slate-50 dark:bg-student-raised hover:border-[#7045F5]/50 transition"
            >
              <div class="min-w-0">
                <p class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ ev.title }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                  {{ (isKm ? (ev.course_title_kh || ev.course_title) : ev.course_title) || 'SPI E-LMS' }} · {{ ev.time || '—' }}
                </p>
              </div>
              <span :class="[eventChipClass(ev.type), 'px-2 py-0.5 rounded-full border text-[10px] font-semibold shrink-0']">
                {{ ev.type }}
              </span>
            </Link>
          </div>
        </div>
      </div>

      <!-- TABS + QUICK LINKS TO DEDICATED PAGES -->
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
          <button
            type="button"
            @click="currentTab = 'live-class'"
            :class="[
              currentTab === 'live-class'
                ? 'bg-[#7045F5] text-white shadow-sm'
                : 'bg-white dark:bg-student-panel text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-student-line hover:bg-slate-50 dark:hover:bg-student-raised',
              'inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl text-xs font-semibold transition',
            ]"
          >
            <Video class="w-4 h-4" />
            <span>{{ isKm ? 'ថ្នាក់រៀនផ្ទាល់' : 'Live Classes' }}</span>
            <span class="px-1.5 py-0.5 rounded-full bg-black/10 dark:bg-white/15 text-[10px]">{{ filteredLiveSchedules.length }}</span>
          </button>

          <button
            type="button"
            @click="currentTab = 'upcoming-quiz'"
            :class="[
              currentTab === 'upcoming-quiz'
                ? 'bg-[#7045F5] text-white shadow-sm'
                : 'bg-white dark:bg-student-panel text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-student-line hover:bg-slate-50 dark:hover:bg-student-raised',
              'inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl text-xs font-semibold transition',
            ]"
          >
            <FileCheck2 class="w-4 h-4" />
            <span>{{ isKm ? 'តេស្តខាងមុខ' : 'Upcoming Quizzes' }}</span>
            <span class="px-1.5 py-0.5 rounded-full bg-black/10 dark:bg-white/15 text-[10px]">{{ filteredQuizzes.length }}</span>
          </button>

          <button
            type="button"
            @click="currentTab = 'assignment-due'"
            :class="[
              currentTab === 'assignment-due'
                ? 'bg-[#7045F5] text-white shadow-sm'
                : 'bg-white dark:bg-student-panel text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-student-line hover:bg-slate-50 dark:hover:bg-student-raised',
              'inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl text-xs font-semibold transition',
            ]"
          >
            <ClipboardList class="w-4 h-4" />
            <span>{{ isKm ? 'កិច្ចការដល់កំណត់' : 'Assignments Due' }}</span>
            <span class="px-1.5 py-0.5 rounded-full bg-black/10 dark:bg-white/15 text-[10px]">{{ filteredAssignments.length }}</span>
          </button>

          <button
            type="button"
            @click="currentTab = 'academic-events'"
            :class="[
              currentTab === 'academic-events'
                ? 'bg-[#7045F5] text-white shadow-sm'
                : 'bg-white dark:bg-student-panel text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-student-line hover:bg-slate-50 dark:hover:bg-student-raised',
              'inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl text-xs font-semibold transition',
            ]"
          >
            <GraduationCap class="w-4 h-4" />
            <span>{{ isKm ? 'ព្រឹត្តិការណ៍សិក្សា' : 'Academic Events' }}</span>
            <span class="px-1.5 py-0.5 rounded-full bg-black/10 dark:bg-white/15 text-[10px]">{{ filteredAcademicEvents.length }}</span>
          </button>
        </div>

        <Link
          :href="currentTab === 'live-class' ? '/student/calendar/live-class' : currentTab === 'upcoming-quiz' ? '/student/calendar/upcoming-quiz' : currentTab === 'assignment-due' ? '/student/calendar/assignment-due' : '/student/calendar/academic-events'"
          class="inline-flex items-center gap-1 text-xs font-semibold text-[#7045F5] dark:text-[#b49bff] hover:underline"
        >
          <span>{{ isKm ? 'បើកទំព័រពេញ' : 'Open full view' }}</span>
          <ArrowRight class="w-3.5 h-3.5" />
        </Link>
      </div>

      <!-- TAB 1: LIVE CLASSES -->
      <div v-if="currentTab === 'live-class'" class="space-y-3">
        <div
          v-if="filteredLiveSchedules.length === 0"
          class="rounded-3xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-10 text-center"
        >
          <Video class="w-10 h-10 mx-auto text-slate-300 dark:text-slate-600 mb-3" />
          <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">
            {{ isKm ? 'មិនទាន់មានកាលវិភាគថ្នាក់ផ្ទាល់នៅឡើយទេ' : 'No live class schedules found' }}
          </p>
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div
            v-for="sched in filteredLiveSchedules"
            :key="sched.id"
            class="rounded-3xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-5 shadow-sm flex flex-col justify-between gap-4"
          >
            <div class="space-y-2">
              <div class="flex items-center justify-between gap-2">
                <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-blue-500/12 text-blue-600 dark:text-blue-300">
                  {{ sched.is_ongoing ? (isKm ? 'កំពុងផ្សាយផ្ទាល់' : 'Live Now') : (sched.is_upcoming ? (isKm ? 'ខាងមុខ' : 'Upcoming') : (isKm ? 'បានបញ្ចប់' : 'Completed')) }}
                </span>
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ sched.date_label }}</span>
              </div>
              <h3 class="text-base font-bold text-slate-900 dark:text-white">{{ sched.title }}</h3>
              <p v-if="sched.course_title" class="text-xs text-slate-600 dark:text-slate-400 flex items-center gap-1.5">
                <BookOpen class="w-3.5 h-3.5 shrink-0" />
                <span>{{ isKm ? (sched.course_title_kh || sched.course_title) : sched.course_title }}</span>
              </p>
              <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 dark:text-slate-400 pt-1">
                <span class="inline-flex items-center gap-1"><Clock class="w-3.5 h-3.5" /> {{ sched.time_label }}</span>
                <span class="inline-flex items-center gap-1"><MapPin class="w-3.5 h-3.5" /> {{ sched.location_label }}</span>
              </div>
            </div>

            <div class="flex items-center justify-between gap-2 pt-3 border-t border-slate-100 dark:border-student-line">
              <button
                type="button"
                @click="toggleReminder('sched_' + sched.id)"
                :class="[
                  reminders['sched_' + sched.id]
                    ? 'bg-[#7045F5]/12 text-[#7045F5] dark:text-[#b49bff] border-[#7045F5]/30'
                    : 'bg-slate-50 dark:bg-student-raised text-slate-600 dark:text-slate-300 border-slate-200 dark:border-student-line',
                  'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-semibold transition',
                ]"
              >
                <BellRing v-if="reminders['sched_' + sched.id]" class="w-3.5 h-3.5" />
                <Bell v-else class="w-3.5 h-3.5" />
                <span>{{ reminders['sched_' + sched.id] ? (isKm ? 'បានដាស់តឿន' : 'Reminded') : (isKm ? 'ដាស់តឿន' : 'Remind me') }}</span>
              </button>

              <a
                v-if="sched.meeting_link"
                :href="sched.meeting_link"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-semibold transition"
              >
                <span>{{ isKm ? 'ចូលរួមផ្ទាល់' : 'Join Live' }}</span>
                <ExternalLink class="w-3.5 h-3.5" />
              </a>
            </div>
          </div>
        </div>
      </div>

      <!-- TAB 2: UPCOMING QUIZZES -->
      <div v-else-if="currentTab === 'upcoming-quiz'" class="space-y-3">
        <div
          v-if="filteredQuizzes.length === 0"
          class="rounded-3xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-10 text-center"
        >
          <FileCheck2 class="w-10 h-10 mx-auto text-slate-300 dark:text-slate-600 mb-3" />
          <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">
            {{ isKm ? 'មិនទាន់មានតេស្តខាងមុខនៅឡើយទេ' : 'No upcoming quizzes found' }}
          </p>
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div
            v-for="q in filteredQuizzes"
            :key="q.id"
            class="rounded-3xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-5 shadow-sm flex flex-col justify-between gap-4"
          >
            <div class="space-y-2">
              <div class="flex items-center justify-between gap-2">
                <span
                  :class="[
                    q.passed
                      ? 'bg-emerald-500/12 text-emerald-600 dark:text-emerald-300'
                      : 'bg-purple-500/12 text-[#7045F5] dark:text-[#b49bff]',
                    'px-2.5 py-1 rounded-full text-[11px] font-semibold inline-flex items-center gap-1',
                  ]"
                >
                  <CheckCircle2 v-if="q.passed" class="w-3 h-3" />
                  <span>{{ q.passed ? (isKm ? 'បានជាប់' : 'Passed') : (q.due_label || (isKm ? 'អាចធ្វើបាន' : 'Available')) }}</span>
                </span>
                <span v-if="q.due_date_formatted" class="text-xs text-slate-500 dark:text-slate-400">{{ q.due_date_formatted }}</span>
              </div>
              <h3 class="text-base font-bold text-slate-900 dark:text-white">{{ q.title }}</h3>
              <p class="text-xs text-slate-600 dark:text-slate-400">
                {{ isKm ? (q.course_title_kh || q.course_title) : q.course_title }}
              </p>
              <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 dark:text-slate-400">
                <span v-if="q.questions_count">{{ q.questions_count }} {{ isKm ? 'សំណួរ' : 'questions' }}</span>
                <span v-if="q.time_limit_minutes">{{ q.time_limit_minutes }} {{ isKm ? 'នាទី' : 'min' }}</span>
                <span v-if="q.best_score != null">{{ isKm ? 'ពិន្ទុខ្ពស់បំផុត៖' : 'Best:' }} {{ q.best_score }}%</span>
              </div>
            </div>

            <div class="flex items-center justify-between gap-2 pt-3 border-t border-slate-100 dark:border-student-line">
              <button
                type="button"
                @click="toggleReminder('quiz_' + q.id)"
                :class="[
                  reminders['quiz_' + q.id]
                    ? 'bg-[#7045F5]/12 text-[#7045F5] dark:text-[#b49bff] border-[#7045F5]/30'
                    : 'bg-slate-50 dark:bg-student-raised text-slate-600 dark:text-slate-300 border-slate-200 dark:border-student-line',
                  'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-semibold transition',
                ]"
              >
                <BellRing v-if="reminders['quiz_' + q.id]" class="w-3.5 h-3.5" />
                <Bell v-else class="w-3.5 h-3.5" />
                <span>{{ reminders['quiz_' + q.id] ? (isKm ? 'បានដាស់តឿន' : 'Reminded') : (isKm ? 'ដាស់តឿន' : 'Remind me') }}</span>
              </button>

              <Link
                :href="q.start_href || '/student/quizzes/practice'"
                class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold transition"
              >
                {{ q.passed ? (isKm ? 'មើលលទ្ធផល' : 'Review Quiz') : (isKm ? 'ចាប់ផ្តើមធ្វើតេស្ត' : 'Start Quiz') }}
              </Link>
            </div>
          </div>
        </div>
      </div>

      <!-- TAB 3: ASSIGNMENTS DUE -->
      <div v-else-if="currentTab === 'assignment-due'" class="space-y-3">
        <div
          v-if="filteredAssignments.length === 0"
          class="rounded-3xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-10 text-center"
        >
          <ClipboardList class="w-10 h-10 mx-auto text-slate-300 dark:text-slate-600 mb-3" />
          <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">
            {{ isKm ? 'មិនទាន់មានកិច្ចការត្រូវបញ្ជូននៅឡើយទេ' : 'No assignments due' }}
          </p>
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div
            v-for="a in filteredAssignments"
            :key="a.id"
            class="rounded-3xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-5 shadow-sm flex flex-col justify-between gap-4"
          >
            <div class="space-y-2">
              <div class="flex items-center justify-between gap-2">
                <span
                  :class="[
                    a.is_overdue
                      ? 'bg-rose-500/12 text-rose-600 dark:text-rose-300'
                      : a.submission_status === 'submitted' || a.submission_status === 'graded'
                        ? 'bg-emerald-500/12 text-emerald-600 dark:text-emerald-300'
                        : 'bg-amber-500/12 text-amber-600 dark:text-amber-300',
                    'px-2.5 py-1 rounded-full text-[11px] font-semibold inline-flex items-center gap-1',
                  ]"
                >
                  <AlertCircle v-if="a.is_overdue" class="w-3 h-3" />
                  <span>{{ a.due_label || a.submission_status }}</span>
                </span>
                <span v-if="a.due_date_formatted" class="text-xs text-slate-500 dark:text-slate-400">{{ a.due_date_formatted }}</span>
              </div>
              <h3 class="text-base font-bold text-slate-900 dark:text-white">{{ a.title }}</h3>
              <p class="text-xs text-slate-600 dark:text-slate-400">
                {{ isKm ? (a.course_title_kh || a.course_title) : a.course_title }}
              </p>
            </div>

            <div class="flex items-center justify-between gap-2 pt-3 border-t border-slate-100 dark:border-student-line">
              <button
                type="button"
                @click="toggleReminder('assign_' + a.id)"
                :class="[
                  reminders['assign_' + a.id]
                    ? 'bg-[#7045F5]/12 text-[#7045F5] dark:text-[#b49bff] border-[#7045F5]/30'
                    : 'bg-slate-50 dark:bg-student-raised text-slate-600 dark:text-slate-300 border-slate-200 dark:border-student-line',
                  'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-semibold transition',
                ]"
              >
                <BellRing v-if="reminders['assign_' + a.id]" class="w-3.5 h-3.5" />
                <Bell v-else class="w-3.5 h-3.5" />
                <span>{{ reminders['assign_' + a.id] ? (isKm ? 'បានដាស់តឿន' : 'Reminded') : (isKm ? 'ដាស់តឿន' : 'Remind me') }}</span>
              </button>

              <Link
                :href="a.action_href || '/student/assignments'"
                class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 text-white text-xs font-semibold transition"
              >
                {{ isKm ? 'បើកកិច្ចការ' : 'Open Assignment' }}
              </Link>
            </div>
          </div>
        </div>
      </div>

      <!-- TAB 4: ACADEMIC EVENTS -->
      <div v-else class="space-y-3">
        <div
          v-if="filteredAcademicEvents.length === 0"
          class="rounded-3xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-10 text-center"
        >
          <GraduationCap class="w-10 h-10 mx-auto text-slate-300 dark:text-slate-600 mb-3" />
          <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">
            {{ isKm ? 'មិនទាន់មានព្រឹត្តិការណ៍សិក្សានៅឡើយទេ' : 'No academic events scheduled' }}
          </p>
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div
            v-for="ev in filteredAcademicEvents"
            :key="ev.id"
            class="rounded-3xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-5 shadow-sm space-y-2.5"
          >
            <div class="flex items-center justify-between gap-2">
              <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-purple-500/12 text-[#7045F5] dark:text-[#b49bff]">
                {{ isKm ? (ev.type_kh || ev.type) : ev.type }}
              </span>
              <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ ev.status }}</span>
            </div>
            <h3 class="text-base font-bold text-slate-900 dark:text-white">
              {{ isKm ? (ev.title_kh || ev.title) : ev.title }}
            </h3>
            <p class="text-xs text-slate-600 dark:text-slate-400">
              {{ isKm ? (ev.description_kh || ev.description) : ev.description }}
            </p>
            <div class="flex flex-wrap items-center gap-3 pt-2 border-t border-slate-100 dark:border-student-line text-xs text-slate-500 dark:text-slate-400">
              <span class="inline-flex items-center gap-1"><CalendarDays class="w-3.5 h-3.5" /> {{ ev.date }}</span>
              <span v-if="ev.location" class="inline-flex items-center gap-1"><MapPin class="w-3.5 h-3.5" /> {{ isKm ? (ev.location_kh || ev.location) : ev.location }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </StudentLayout>
</template>
