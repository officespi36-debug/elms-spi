<script setup lang="ts">
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { useLanguage } from '@/Services/i18n'
import {
  Activity,
  AlertCircle,
  BarChart3,
  BookOpen,
  CalendarDays,
  CheckCircle2,
  ChevronDown,
  Clock,
  Code2,
  Download,
  FileCheck2,
  Flame,
  GraduationCap,
  Play,
  Printer,
  RefreshCw,
  RotateCcw,
  Table2,
  TrendingUp,
  X,
} from 'lucide-vue-next'

const { isKhmer } = useLanguage()

interface ActivityItem {
  id: string | number
  course_id?: number | null
  title: string
  title_kh?: string
  description: string
  description_kh?: string
  course: string
  course_kh?: string
  type: string
  duration: string
  seconds?: number
  time: string
  time_kh?: string
  progress: number
  icon: string
  icon_bg: string
  progress_color: string
  href?: string
}

interface CourseProgressItem {
  course_id: number
  title: string
  title_kh?: string
  code?: string | null
  learning_seconds: number
  learning_time: string
  all_time_seconds: number
  all_time_formatted: string
  completed_lessons: number
  total_lessons: number
  progress_percent: number
  last_accessed: string
  last_accessed_kh?: string
  last_accessed_ts?: number
  status: 'not_started' | 'in_progress' | 'completed'
  href: string
  continue_href?: string
  start_href?: string
  review_href?: string
  current_lesson_id?: number | null
  current_lesson_title?: string | null
  current_lesson_title_kh?: string | null
  current_unit_index?: number | null
  current_unit_title?: string | null
  current_unit_title_kh?: string | null
}

interface CourseOption {
  id: number
  title: string
  title_kh?: string
  code?: string | null
}

interface ChartPoint {
  x: number
  y: number
  date: string
  label: string
  hours: number
  seconds?: number
  duration: string
}

interface HeatmapCell {
  day: string
  date: string
  iso_date?: string
  is_today?: boolean
  hours: number
  seconds?: number
  duration?: string
  level: number
  sessions: number
}

interface OverallStats {
  completed_lessons: number
  total_lessons: number
  completed_courses: number
  enrolled_courses: number
}

const props = defineProps<{
  analytics?: {
    summary: {
      date_range_label?: string
      today_seconds?: number
      today_study_time?: string
      this_week_seconds?: number
      this_week_study_time?: string
      this_week_trend?: string
      this_week_trend_kh?: string
      this_week_positive?: boolean
      all_time_seconds?: number
      all_time_study_time?: string
      total_study_time: string
      total_seconds: number
      time_trend: string
      time_trend_kh?: string
      time_trend_positive?: boolean
      daily_average: string
      daily_avg_trend: string
      daily_avg_trend_kh?: string
      daily_avg_positive?: boolean
      total_sessions?: number
      study_sessions: number
      sessions_trend: string
      sessions_trend_kh?: string
      sessions_positive?: boolean
      active_days: string
      active_days_count?: number
      window_days?: number
      active_days_note: string
      active_days_note_kh?: string
      peak_day?: string
      longest_session: string
      longest_session_date: string
      completed_lessons?: number
      quizzes_taken?: number
      enrolled_courses?: number
      timezone?: string
    }
    overall?: OverallStats
    trend_chart: {
      granularity: string
      max_hours?: number
      peak_point?: {
        index: number
        date: string
        label: string
        hours: number
        duration: string
      } | null
      points: Array<{
        date: string
        label: string
        hours: number
        seconds?: number
        duration: string
      }>
    }
    activity_breakdown: Array<{
      id: number
      key?: string
      name: string
      name_kh?: string
      seconds?: number
      percentage: number
      duration: string
      color: string
      bg_class: string
      code: string
    }>
    calendar_heatmap: {
      days: string[]
      weeks: Array<{
        label: string
        cells: HeatmapCell[]
      }>
    }
    course_progress?: CourseProgressItem[]
    course_options?: CourseOption[]
    recent_activities: ActivityItem[]
    this_week_overview: {
      date_range: string
      metrics: Array<{
        label: string
        label_kh?: string
        value: string
        trend: string
        trend_kh?: string
        is_positive: boolean
      }>
    }
    learning_streak: {
      current_streak: number
      best_streak: number
      best_streak_date: string
      days: Array<{
        label: string
        day_name?: string
        date: string
        active: boolean
      }>
    }
    recent_achievements: Array<{
      id: string | number
      title: string
      title_kh?: string
      description: string
      description_kh?: string
      date: string
      icon: string
      icon_bg: string
    }>
  }
  filters?: {
    range: string
    granularity?: string
    course_id?: number | null
  }
}>()

const emptySummary = {
  date_range_label: '—',
  today_seconds: 0,
  today_study_time: '0h 00m',
  this_week_seconds: 0,
  this_week_study_time: '0h 00m',
  this_week_trend: '0% vs last week',
  this_week_trend_kh: '0% ធៀបនឹងសប្តាហ៍មុន',
  this_week_positive: true,
  all_time_seconds: 0,
  all_time_study_time: '0h 00m',
  total_study_time: '0h 00m',
  total_seconds: 0,
  time_trend: '0% vs prior period',
  time_trend_kh: '0% ធៀបនឹងរយៈពេលមុន',
  time_trend_positive: true,
  daily_average: '0h 00m',
  daily_avg_trend: '0% vs prior period',
  daily_avg_trend_kh: '0% ធៀបនឹងរយៈពេលមុន',
  daily_avg_positive: true,
  total_sessions: 0,
  study_sessions: 0,
  sessions_trend: '0 vs prior period',
  sessions_trend_kh: '0 ធៀបនឹងរយៈពេលមុន',
  sessions_positive: true,
  active_days: '0 / 7',
  active_days_count: 0,
  window_days: 7,
  active_days_note: 'No activity yet',
  active_days_note_kh: 'មិនទាន់មានសកម្មភាព',
  peak_day: '0h 00m',
  longest_session: '0h 00m',
  longest_session_date: '—',
  completed_lessons: 0,
  quizzes_taken: 0,
  enrolled_courses: 0,
  timezone: 'Asia/Phnom_Penh',
}

const emptyOverall: OverallStats = {
  completed_lessons: 0,
  total_lessons: 0,
  completed_courses: 0,
  enrolled_courses: 0,
}

const summary = computed(() => props.analytics?.summary || emptySummary)
const overall = computed<OverallStats>(() => props.analytics?.overall || emptyOverall)
const trendPoints = computed(() => props.analytics?.trend_chart?.points || [])
const maxAxisHours = computed(() => {
  const raw = Math.max(2, props.analytics?.trend_chart?.max_hours || 4)
  if (raw <= 4) return 4
  return Math.ceil(raw / 4) * 4
})
const activityBreakdown = computed(() => props.analytics?.activity_breakdown || [])
const calendarHeatmap = computed(() => props.analytics?.calendar_heatmap || { days: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'], weeks: [] })
const courseProgressList = computed(() => props.analytics?.course_progress || [])
const courseOptions = computed(() => props.analytics?.course_options || [])
const recentActivities = computed(() => props.analytics?.recent_activities || [])
const learningStreak = computed(() => props.analytics?.learning_streak || { current_streak: 0, best_streak: 0, best_streak_date: '—', days: [] })

const latestActivities = computed(() => recentActivities.value.slice(0, 5))
const hasAnyStudyTime = computed(() => (summary.value.total_seconds || 0) > 0)

const rangeOptions = [
  { key: '7d', labelKm: '៧ ថ្ងៃចុងក្រោយ', labelEn: 'Last 7 days', shortKm: '៧ ថ្ងៃ', shortEn: 'the last 7 days' },
  { key: '30d', labelKm: '៣០ ថ្ងៃចុងក្រោយ', labelEn: 'Last 30 days', shortKm: '៣០ ថ្ងៃ', shortEn: 'the last 30 days' },
  { key: '90d', labelKm: '៩០ ថ្ងៃចុងក្រោយ', labelEn: 'Last 90 days', shortKm: '៩០ ថ្ងៃ', shortEn: 'the last 90 days' },
  { key: 'this_month', labelKm: 'ខែនេះ', labelEn: 'This month', shortKm: 'ខែនេះ', shortEn: 'this month' },
  { key: 'all', labelKm: 'ទាំងអស់', labelEn: 'All time', shortKm: 'គ្រប់ពេល', shortEn: 'all time' },
]

const khDayMap: Record<string, string> = {
  Mon: 'ច',
  Tue: 'អ',
  Wed: 'ព',
  Thu: 'ព្រ',
  Fri: 'សុ',
  Sat: 'ស',
  Sun: 'អា',
}

const selectedRange = ref(props.filters?.range || '7d')
const selectedCourseId = ref<string>(
  props.filters?.course_id ? String(props.filters.course_id) : 'all'
)
const isFiltering = ref(false)
const loadError = ref<string | null>(null)
const isDetailsOpen = ref(false)
const isAllActivitiesOpen = ref(false)
const hoveredChartIndex = ref<number | null>(null)
const hoveredBreakdownKey = ref<string | null>(null)
const hoveredHeatmapCell = ref<HeatmapCell | null>(null)

watch(() => props.filters, (f) => {
  if (!f) return
  selectedRange.value = f.range || '7d'
  selectedCourseId.value = f.course_id ? String(f.course_id) : 'all'
}, { deep: true })

const KH_DIGITS = '០១២៣៤៥៦៧៨៩'
const toKhmerDigits = (value: string | number) => String(value).replace(/\d/g, (d) => KH_DIGITS[Number(d)])
const fmtNum = (value: string | number) => (isKhmer.value ? toKhmerDigits(value) : String(value))

const formatStudyDuration = (seconds: number | undefined | null) => {
  const sec = Math.max(0, Math.floor(Number(seconds) || 0))
  const totalMinutes = Math.round(sec / 60)
  if (sec > 0 && totalMinutes === 0) {
    return isKhmer.value ? `${toKhmerDigits(sec)} វិនាទី` : `${sec}s`
  }
  const h = Math.floor(totalMinutes / 60)
  const m = totalMinutes % 60
  if (isKhmer.value) {
    return `${toKhmerDigits(h)} ម៉ោង ${toKhmerDigits(m)} នាទី`
  }
  return `${h}h ${m}m`
}

const compactDuration = (seconds: number | undefined | null) => {
  const sec = Math.max(0, Math.round(Number(seconds) || 0))
  if (sec <= 0) return ''
  if (sec >= 3600) return `${fmtNum(Math.round(sec / 3600))}h`
  if (sec >= 60) return `${fmtNum(Math.round(sec / 60))}m`
  return `${fmtNum(sec)}s`
}

const currentRangeOption = computed(() => rangeOptions.find(r => r.key === selectedRange.value) || rangeOptions[0])

const studyHoursCardTitle = computed(() =>
  isKhmer.value
    ? `ម៉ោងសិក្សាក្នុង ${currentRangeOption.value.shortKm}`
    : `Study hours in ${currentRangeOption.value.shortEn}`
)

const studyHoursLabel = computed(() => formatStudyDuration(summary.value.total_seconds || 0))
const todayLabel = computed(() => formatStudyDuration(summary.value.today_seconds || 0))
const thisWeekLabel = computed(() => formatStudyDuration(summary.value.this_week_seconds || 0))
const allTimeLabel = computed(() => formatStudyDuration(summary.value.all_time_seconds || 0))
const dailyAverageLabel = computed(() => {
  const days = Math.max(1, Number(summary.value.window_days) || 1)
  return formatStudyDuration(Math.round((summary.value.total_seconds || 0) / days))
})
const activeDaysLabel = computed(() => fmtNum(summary.value.active_days || '0'))
const studyTrendLabel = computed(() => (isKhmer.value ? (summary.value.time_trend_kh || summary.value.time_trend) : summary.value.time_trend))

const overallScopeNote = computed(() => {
  if (selectedCourseId.value !== 'all') {
    return isKhmer.value ? 'ក្នុងវគ្គដែលបានជ្រើស · មិនប្ដូរតាមរយៈពេល' : 'Selected course · unaffected by period'
  }
  return isKhmer.value ? 'គ្រប់វគ្គដែលបានចុះឈ្មោះ · មិនប្ដូរតាមរយៈពេល' : 'All enrolled courses · unaffected by period'
})

const buildQueryParams = (range: string, courseId: string) => {
  const params: Record<string, string> = { range, granularity: 'daily' }
  if (courseId && courseId !== 'all') {
    params.course_id = courseId
  }
  return params
}

const prefetchFilter = (range: string, courseId = selectedCourseId.value) => {
  try {
    router.prefetch('/student/progress/learning-time', {
      data: buildQueryParams(range, courseId),
      only: ['analytics', 'filters'],
    }, { cacheFor: '2m' })
  } catch {}
}

const applyFilters = (range: string, courseId: string) => {
  selectedRange.value = range
  selectedCourseId.value = courseId
  hoveredChartIndex.value = null
  loadError.value = null
  isFiltering.value = true

  router.get('/student/progress/learning-time', buildQueryParams(range, courseId), {
    only: ['analytics', 'filters'],
    preserveScroll: true,
    preserveState: true,
    replace: true,
    onError: () => {
      loadError.value = isKhmer.value
        ? 'មិនអាចផ្ទុកទិន្នន័យវឌ្ឍនភាពសិក្សាបានទេ។ សូមព្យាយាមម្តងទៀត។'
        : 'Unable to load learning progress data. Please try again.'
    },
    onFinish: () => {
      isFiltering.value = false
    },
  })
}

const setRange = (range: string) => {
  if (selectedRange.value === range && !loadError.value) return
  applyFilters(range, selectedCourseId.value)
}

const setCourse = (courseId: string) => {
  if (selectedCourseId.value === courseId && !loadError.value) return
  applyFilters(selectedRange.value, courseId)
}

const handleCourseFilterChange = (event: Event) => {
  const val = (event.target as HTMLSelectElement).value || 'all'
  setCourse(val)
}

const handleRangeFilterChange = (event: Event) => {
  const val = (event.target as HTMLSelectElement).value || '7d'
  setRange(val)
}

const resetFilters = () => {
  applyFilters('7d', 'all')
}

const retryLoad = () => {
  applyFilters(selectedRange.value, selectedCourseId.value)
}

const isEmptyPeriod = computed(() => !hasAnyStudyTime.value)
const suggestedLongerRange = computed(() => (selectedRange.value === '7d' ? '30d' : 'all'))
const suggestedLongerRangeLabel = computed(() => {
  const opt = rangeOptions.find(r => r.key === suggestedLongerRange.value)
  return opt ? (isKhmer.value ? opt.labelKm : opt.labelEn) : ''
})

const chartAriaLabel = computed(() => {
  const rangeTxt = summary.value.date_range_label || selectedRange.value
  const totalTxt = studyHoursLabel.value
  return isKhmer.value
    ? `ក្រាហ្វម៉ោងសិក្សាតាមថ្ងៃសម្រាប់ ${rangeTxt} សរុប ${totalTxt}`
    : `Daily study hours chart for ${rangeTxt}, total ${totalTxt}`
})

const yAxisLabels = computed(() => {
  const m = maxAxisHours.value
  return [
    `${m}h`,
    `${+(m * 0.75).toFixed(1)}h`,
    `${+(m * 0.5).toFixed(1)}h`,
    `${+(m * 0.25).toFixed(1)}h`,
    '0h',
  ]
})

const xAxisLabels = computed(() => {
  const pts = trendPoints.value
  if (!pts.length) return []
  if (pts.length <= 7) return pts.map(p => p.label)
  const step = (pts.length - 1) / 6
  const labels: string[] = []
  for (let i = 0; i < 7; i++) {
    const idx = Math.min(pts.length - 1, Math.round(i * step))
    labels.push(pts[idx].label)
  }
  return labels
})

// SVG Area/Line Chart Geometry
const CHART_W = 520
const CHART_H = 176
const CHART_PAD_X = 12
const CHART_PAD_Y = 12
const CHART_BASE_Y = CHART_H - CHART_PAD_Y

const chartSvgPoints = computed<ChartPoint[]>(() => {
  const pts = trendPoints.value
  if (!pts || pts.length === 0) return []
  const usableW = CHART_W - CHART_PAD_X * 2
  const usableH = CHART_BASE_Y - CHART_PAD_Y
  const maxH = maxAxisHours.value
  const stepX = pts.length === 1 ? 0 : usableW / (pts.length - 1)

  return pts.map((p, idx) => {
    const x = pts.length === 1 ? CHART_W / 2 : CHART_PAD_X + idx * stepX
    const ratio = Math.min(1, Math.max(0, (p.hours || 0) / maxH))
    const y = CHART_PAD_Y + (1 - ratio) * usableH
    return { ...p, x, y }
  })
})

const chartGridLines = computed(() =>
  [0, 0.25, 0.5, 0.75, 1].map((ratio) => CHART_PAD_Y + (1 - ratio) * (CHART_BASE_Y - CHART_PAD_Y))
)

const chartSvgPath = computed<string>(() => {
  const pts = chartSvgPoints.value
  if (!pts || pts.length === 0) return ''
  if (pts.length === 1) {
    return `M ${CHART_PAD_X},${pts[0].y} L ${CHART_W - CHART_PAD_X},${pts[0].y}`
  }
  let path = `M ${pts[0].x},${pts[0].y}`
  for (let i = 0; i < pts.length - 1; i++) {
    const p0 = pts[i]
    const p1 = pts[i + 1]
    const cpX = (p0.x + p1.x) / 2
    path += ` C ${cpX},${p0.y} ${cpX},${p1.y} ${p1.x},${p1.y}`
  }
  return path
})

const chartSvgAreaPath = computed<string>(() => {
  const pts = chartSvgPoints.value
  if (!pts || pts.length === 0) return ''
  if (pts.length === 1) {
    return `M ${CHART_PAD_X},${pts[0].y} L ${CHART_W - CHART_PAD_X},${pts[0].y} L ${CHART_W - CHART_PAD_X},${CHART_BASE_Y} L ${CHART_PAD_X},${CHART_BASE_Y} Z`
  }
  return `${chartSvgPath.value} L ${pts[pts.length - 1].x},${CHART_BASE_Y} L ${pts[0].x},${CHART_BASE_Y} Z`
})

const showChartDots = computed(() => chartSvgPoints.value.length > 0 && chartSvgPoints.value.length <= 31)

const hoverRectWidth = computed(() => {
  const n = chartSvgPoints.value.length
  if (n <= 1) return CHART_W
  return Math.max(6, (CHART_W - CHART_PAD_X * 2) / (n - 1))
})

const hoverRectX = (idx: number) => {
  const pt = chartSvgPoints.value[idx]
  if (!pt) return 0
  const w = hoverRectWidth.value
  return Math.min(CHART_W - w, Math.max(0, pt.x - w / 2))
}

const hoveredChartPoint = computed<ChartPoint | null>(() => {
  if (hoveredChartIndex.value === null) return null
  return chartSvgPoints.value[hoveredChartIndex.value] || null
})

const tooltipLeftPct = computed(() => {
  const pt = hoveredChartPoint.value
  if (!pt) return 50
  return Math.min(88, Math.max(12, (pt.x / CHART_W) * 100))
})

const pointDuration = (p: { seconds?: number; hours: number }) =>
  formatStudyDuration(p.seconds !== undefined ? p.seconds : Math.round((p.hours || 0) * 3600))

// Donut Segments (circumference = 100 for r = 15.915)
const donutSegments = computed(() => {
  if (!hasAnyStudyTime.value) return []
  let offset = 0
  return activityBreakdown.value
    .filter(item => item.percentage > 0)
    .map(item => {
      const seg = {
        ...item,
        dashArray: `${item.percentage} ${Math.max(0, 100 - item.percentage)}`,
        dashOffset: -offset,
      }
      offset += item.percentage
      return seg
    })
})

const activeDonutItem = computed(() => {
  if (!hoveredBreakdownKey.value) return null
  return activityBreakdown.value.find(a => (a.key || String(a.id)) === hoveredBreakdownKey.value) || null
})

const topActivityItem = computed(() => {
  if (!hasAnyStudyTime.value || !activityBreakdown.value.length) return null
  return [...activityBreakdown.value].sort((a, b) => b.percentage - a.percentage)[0]
})

const breakdownName = (item: { name: string; name_kh?: string }) =>
  isKhmer.value ? (item.name_kh || item.name) : item.name

const getHeatmapColor = (level: number) => {
  switch (level) {
    case 4:
      return 'bg-emerald-500 border-emerald-400/80 text-white shadow-[0_2px_8px_rgba(16,185,129,0.3)]'
    case 3:
      return 'bg-teal-500 border-teal-400/80 text-white'
    case 2:
      return 'bg-emerald-400/85 dark:bg-teal-600/85 border-emerald-400/70 dark:border-teal-500/70 text-white'
    case 1:
      return 'bg-emerald-100 dark:bg-emerald-900/75 border-emerald-200 dark:border-emerald-700/80 text-emerald-700 dark:text-emerald-200'
    default:
      return 'bg-slate-100/90 dark:bg-[#25272a] border-slate-200/70 dark:border-[#323539] text-slate-400 dark:text-slate-600'
  }
}

// Heatmap rows: one row per weekday, one column per week
const heatmapRows = computed(() => {
  const days = calendarHeatmap.value.days || []
  return days.map((day, dayIdx) => ({
    day,
    dayKh: khDayMap[day] || day,
    cells: (calendarHeatmap.value.weeks || []).map(w => w.cells[dayIdx]).filter(Boolean),
  }))
})

// Course table helpers
const courseTitle = (c: CourseProgressItem) => (isKhmer.value ? (c.title_kh || c.title) : c.title)

const courseStatusLabel = (status: string) => {
  if (status === 'completed') return isKhmer.value ? 'បានបញ្ចប់' : 'Completed'
  if (status === 'in_progress') return isKhmer.value ? 'កំពុងសិក្សា' : 'In Progress'
  return isKhmer.value ? 'មិនទាន់ចាប់ផ្តើម' : 'Not Started'
}

const courseStatusClass = (status: string) => {
  if (status === 'completed') {
    return 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200/70 dark:border-emerald-800/50'
  }
  if (status === 'in_progress') {
    return 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border-indigo-200/70 dark:border-indigo-800/50'
  }
  return 'bg-slate-100 dark:bg-[#25272a] text-slate-600 dark:text-slate-400 border-slate-200/80 dark:border-[#34373a]'
}

const courseProgressLabel = (c: CourseProgressItem) => {
  const count = `${fmtNum(c.completed_lessons)}/${fmtNum(c.total_lessons)}`
  return isKhmer.value
    ? `${count} មេរៀន · ${fmtNum(c.progress_percent)}%`
    : `${count} lessons · ${fmtNum(c.progress_percent)}%`
}

const coursePeriodLabel = (c: CourseProgressItem) => {
  const duration = formatStudyDuration(c.learning_seconds || 0)
  return isKhmer.value ? `ក្នុងរយៈពេលនេះ ${duration}` : `${duration} this period`
}

const currentLessonCaption = (c: CourseProgressItem) => {
  if (c.status !== 'in_progress') return ''
  const lessonTitle = isKhmer.value ? (c.current_lesson_title_kh || c.current_lesson_title) : c.current_lesson_title
  const prefix = isKhmer.value ? 'មេរៀនបន្ត' : 'Up next'
  if (c.current_unit_index && !lessonTitle) {
    return `${prefix}: ${isKhmer.value ? 'យូនីត' : 'Unit'} ${fmtNum(c.current_unit_index)}`
  }
  return lessonTitle ? `${prefix}: ${lessonTitle}` : ''
}

// Activity helpers
const activityIcon = (type: string) => {
  if (type === 'Quiz') return FileCheck2
  if (type === 'Practice') return Code2
  if (type === 'Lesson') return BookOpen
  return Activity
}

const activityIconBg = (type: string) => {
  if (type === 'Quiz') return 'bg-blue-50 text-blue-600 dark:bg-blue-950/60 dark:text-blue-300'
  if (type === 'Practice') return 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-300'
  if (type === 'Lesson') return 'bg-indigo-50 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-300'
  return 'bg-slate-100 text-slate-600 dark:bg-[#25272a] dark:text-slate-300'
}

const activityTitle = (item: ActivityItem) => (isKhmer.value ? (item.title_kh || item.title) : item.title)
const activityDescription = (item: ActivityItem) => (isKhmer.value ? (item.description_kh || item.description) : item.description)
const activityCourse = (item: ActivityItem) => (isKhmer.value ? (item.course_kh || item.course) : item.course)
const activityTime = (item: ActivityItem) => (isKhmer.value ? (item.time_kh || item.time) : item.time)
const activityDuration = (item: ActivityItem) =>
  item.seconds !== undefined ? formatStudyDuration(item.seconds) : item.duration

const exportReportCsv = () => {
  const rows: string[][] = [
    ['My Learning Progress', summary.value.date_range_label || ''],
    ['Study Time (Selected Period)', studyHoursLabel.value],
    ['Completed Lessons (Overall)', `${overall.value.completed_lessons} / ${overall.value.total_lessons}`],
    ['Completed Courses (Overall)', `${overall.value.completed_courses} / ${overall.value.enrolled_courses}`],
    ['Today', todayLabel.value],
    ['This Week', thisWeekLabel.value],
    ['All Time', allTimeLabel.value],
    ['Learning Streak (Days)', String(learningStreak.value.current_streak)],
    [],
    ['Course', 'Learning Time (Selected Period)', 'Completed/Total Lessons', 'Progress %', 'Last Accessed', 'Status'],
    ...courseProgressList.value.map(c => [
      c.title,
      String(c.learning_seconds),
      `${c.completed_lessons}/${c.total_lessons}`,
      `${c.progress_percent}%`,
      c.last_accessed,
      c.status,
    ]),
    [],
    ['Date', 'Study Seconds', 'Hours', 'Duration'],
    ...trendPoints.value.map(p => [p.label, String(p.seconds || 0), String(p.hours), p.duration]),
  ]

  const csv = rows
    .map(r => r.map(v => `"${String(v ?? '').replace(/"/g, '""')}"`).join(','))
    .join('\n')

  const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' })
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = `learning-progress-${selectedRange.value}.csv`
  link.click()
  URL.revokeObjectURL(url)
}

const printReport = () => {
  if (typeof window !== 'undefined') window.print()
}

const handleKeydown = (event: KeyboardEvent) => {
  if (event.key === 'Escape') {
    isDetailsOpen.value = false
    isAllActivitiesOpen.value = false
  }
}

onMounted(() => {
  if (typeof window !== 'undefined') window.addEventListener('keydown', handleKeydown)
})

onBeforeUnmount(() => {
  if (typeof window !== 'undefined') window.removeEventListener('keydown', handleKeydown)
})
</script>

<template>
  <StudentLayout :title="isKhmer ? 'វឌ្ឍនភាពសិក្សារបស់ខ្ញុំ' : 'My Learning Progress'">
    <div class="space-y-6 max-w-7xl mx-auto pb-12">

      <!-- ================= HEADER & FILTERS ================= -->
      <div class="relative overflow-hidden rounded-[24px] bg-gradient-to-br from-white via-white to-indigo-50/45 dark:from-[#1e1f20] dark:via-[#1e1f20] dark:to-indigo-950/25 border border-slate-200/80 dark:border-[#2d2f31] p-5 sm:p-6 shadow-[0_8px_30px_rgba(15,23,42,0.04)] dark:shadow-[0_8px_30px_rgba(0,0,0,0.28)] space-y-4">
        <div class="pointer-events-none absolute inset-x-0 top-0 h-[3px] bg-gradient-to-r from-[#6366f1] via-[#8b5cf6] to-[#10b981] opacity-85"></div>
        <div class="pointer-events-none absolute -top-20 -right-20 w-56 h-56 rounded-full bg-indigo-500/8 dark:bg-indigo-500/12 blur-3xl"></div>

        <div class="relative flex flex-col lg:flex-row lg:items-center justify-between gap-4">
          <div class="flex items-start gap-3.5 min-w-0">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-[#6366f1] to-[#7c3aed] text-white flex items-center justify-center shadow-[0_8px_22px_rgba(99,102,241,0.34)] ring-4 ring-indigo-500/10 dark:ring-indigo-400/15 shrink-0">
              <TrendingUp class="w-6 h-6" />
            </div>
            <div class="min-w-0">
              <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                {{ isKhmer ? 'វឌ្ឍនភាពសិក្សារបស់ខ្ញុំ' : 'My Learning Progress' }}
              </h1>
              <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                {{ isKhmer ? 'តាមដានម៉ោងសិក្សា វឌ្ឍនភាពមេរៀន និងសកម្មភាពថ្មីៗរបស់អ្នក។' : 'Track your study hours, lesson progress, and latest activity.' }}
              </p>
            </div>
          </div>

          <div class="flex flex-wrap items-center gap-2.5">
            <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-orange-50 dark:bg-orange-950/60 border border-orange-200/70 dark:border-orange-800/50 text-xs font-bold text-orange-600 dark:text-orange-400 tabular-nums">
              <Flame class="w-3.5 h-3.5" />
              <span>{{ fmtNum(learningStreak.current_streak) }} {{ isKhmer ? 'ថ្ងៃជាប់គ្នា' : 'day streak' }}</span>
            </div>
            <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-slate-50 dark:bg-[#151618] border border-slate-200/80 dark:border-[#2d2f31] text-xs font-semibold text-slate-700 dark:text-slate-300 tabular-nums">
              <CalendarDays class="w-3.5 h-3.5 text-indigo-500 dark:text-indigo-400" />
              <span>{{ summary.date_range_label || '—' }}</span>
            </div>
          </div>
        </div>

        <!-- Filter pills: course dropdown + period dropdown -->
        <div class="relative pt-3.5 border-t border-slate-100 dark:border-[#2d2f31] flex flex-wrap items-center gap-2.5">
          <label for="progress-course-filter" class="sr-only">
            {{ isKhmer ? 'ជ្រើសរើសវគ្គសិក្សា' : 'Filter by course' }}
          </label>
          <div class="relative">
            <select
              id="progress-course-filter"
              :value="selectedCourseId"
              @change="handleCourseFilterChange"
              class="appearance-none pl-4 pr-9 py-2 rounded-full bg-white dark:bg-[#25272a] border border-slate-200/90 dark:border-[#34373a] hover:border-indigo-300 dark:hover:border-indigo-500/60 text-xs font-bold text-slate-700 dark:text-slate-100 focus:outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/15 transition-all cursor-pointer max-w-[240px]"
            >
              <option value="all" class="bg-white dark:bg-[#1e1f20] text-slate-900 dark:text-slate-100">
                {{ isKhmer ? 'វគ្គទាំងអស់' : 'All courses' }}
              </option>
              <option
                v-for="c in courseOptions"
                :key="c.id"
                :value="String(c.id)"
                class="bg-white dark:bg-[#1e1f20] text-slate-900 dark:text-slate-100"
              >
                {{ isKhmer && c.title_kh ? c.title_kh : c.title }}
              </option>
            </select>
            <ChevronDown class="w-3.5 h-3.5 text-slate-500 dark:text-slate-300 absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
          </div>

          <label for="progress-range-filter" class="sr-only">
            {{ isKhmer ? 'ជ្រើសរើសរយៈពេល' : 'Filter by period' }}
          </label>
          <div class="relative">
            <select
              id="progress-range-filter"
              :value="selectedRange"
              @change="handleRangeFilterChange"
              @focus="prefetchFilter(selectedRange)"
              class="appearance-none pl-4 pr-9 py-2 rounded-full bg-white dark:bg-[#25272a] border border-slate-200/90 dark:border-[#34373a] hover:border-indigo-300 dark:hover:border-indigo-500/60 text-xs font-bold text-slate-700 dark:text-slate-100 focus:outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/15 transition-all cursor-pointer"
            >
              <option
                v-for="r in rangeOptions"
                :key="r.key"
                :value="r.key"
                class="bg-white dark:bg-[#1e1f20] text-slate-900 dark:text-slate-100"
              >
                {{ isKhmer ? r.labelKm : r.labelEn }}
              </option>
            </select>
            <ChevronDown class="w-3.5 h-3.5 text-slate-500 dark:text-slate-300 absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
          </div>

          <button
            v-if="selectedCourseId !== 'all' || selectedRange !== '7d'"
            type="button"
            @click="resetFilters"
            class="px-3 py-2 rounded-full text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-950/50 transition-colors cursor-pointer"
          >
            {{ isKhmer ? 'កំណត់ឡើងវិញ' : 'Reset' }}
          </button>

          <span v-if="isFiltering" class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-600 dark:text-indigo-300">
            <RefreshCw class="w-3.5 h-3.5 animate-spin" />
            {{ isKhmer ? 'កំពុងផ្ទុក...' : 'Updating...' }}
          </span>
        </div>
      </div>

      <!-- ================= ERROR STATE ================= -->
      <div
        v-if="loadError"
        role="alert"
        class="rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 p-4 flex flex-wrap items-center justify-between gap-3"
      >
        <div class="flex items-center gap-2.5 text-rose-700 dark:text-rose-300 text-xs font-semibold">
          <AlertCircle class="w-4 h-4 shrink-0" />
          <span>{{ loadError }}</span>
        </div>
        <button
          type="button"
          @click="retryLoad"
          class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition-colors cursor-pointer"
        >
          <RefreshCw class="w-3.5 h-3.5" />
          <span>{{ isKhmer ? 'ព្យាយាមម្តងទៀត' : 'Retry' }}</span>
        </button>
      </div>

      <!-- ================= LOADING SKELETON ================= -->
      <div v-if="isFiltering && !analytics" class="space-y-4 animate-pulse">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
          <div v-for="i in 3" :key="i" class="h-28 rounded-2xl bg-slate-100 dark:bg-[#25272a]"></div>
        </div>
        <div class="h-56 rounded-2xl bg-slate-100 dark:bg-[#25272a]"></div>
        <div class="h-64 rounded-2xl bg-slate-100 dark:bg-[#25272a]"></div>
      </div>

      <template v-else>
        <!-- ================= SUMMARY CARDS ================= -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
          <!-- Study hours in selected period -->
          <div class="rounded-2xl bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] p-5 shadow-[0_4px_20px_rgba(15,23,42,0.03)] dark:shadow-[0_4px_20px_rgba(0,0,0,0.22)]">
            <div class="flex items-center justify-between gap-2">
              <span class="w-10 h-10 rounded-2xl bg-gradient-to-br from-[#6366f1] to-[#7c3aed] text-white flex items-center justify-center shadow-[0_6px_18px_rgba(99,102,241,0.32)] shrink-0">
                <Clock class="w-5 h-5" />
              </span>
              <span v-if="studyTrendLabel && hasAnyStudyTime" class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">
                {{ studyTrendLabel }}
              </span>
            </div>
            <p class="mt-3 text-xs font-semibold text-slate-500 dark:text-slate-400">
              {{ studyHoursCardTitle }}
            </p>
            <p class="mt-1 text-2xl font-extrabold text-slate-900 dark:text-white tabular-nums tracking-tight">
              {{ studyHoursLabel }}
            </p>
            <p class="mt-1.5 text-[11px] text-slate-400 dark:text-slate-500">
              {{ isKhmer ? 'ស្មើនឹងផលបូកម៉ោងក្នុងតារាងវគ្គខាងក្រោម' : 'Matches the course table total below' }}
            </p>
          </div>

          <!-- Completed lessons (overall, unaffected by period) -->
          <div class="rounded-2xl bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] p-5 shadow-[0_4px_20px_rgba(15,23,42,0.03)] dark:shadow-[0_4px_20px_rgba(0,0,0,0.22)]">
            <span class="w-10 h-10 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center border border-emerald-100 dark:border-emerald-800/50 shrink-0">
              <CheckCircle2 class="w-5 h-5" />
            </span>
            <p class="mt-3 text-xs font-semibold text-slate-500 dark:text-slate-400">
              {{ isKhmer ? 'មេរៀនបានបញ្ចប់សរុប' : 'Completed lessons (overall)' }}
            </p>
            <p class="mt-1 text-2xl font-extrabold text-slate-900 dark:text-white tabular-nums tracking-tight">
              {{ fmtNum(overall.completed_lessons) }} / {{ fmtNum(overall.total_lessons) }}
              <span class="text-xs font-bold text-slate-400 dark:text-slate-500 ml-1">{{ isKhmer ? 'មេរៀន' : 'lessons' }}</span>
            </p>
            <p class="mt-1.5 text-[11px] text-slate-400 dark:text-slate-500">
              {{ overallScopeNote }}
            </p>
          </div>

          <!-- Completed courses (overall, unaffected by period) -->
          <div class="rounded-2xl bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] p-5 shadow-[0_4px_20px_rgba(15,23,42,0.03)] dark:shadow-[0_4px_20px_rgba(0,0,0,0.22)]">
            <span class="w-10 h-10 rounded-2xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center border border-amber-100 dark:border-amber-800/50 shrink-0">
              <GraduationCap class="w-5 h-5" />
            </span>
            <p class="mt-3 text-xs font-semibold text-slate-500 dark:text-slate-400">
              {{ isKhmer ? 'វគ្គបានបញ្ចប់សរុប' : 'Completed courses (overall)' }}
            </p>
            <p class="mt-1 text-2xl font-extrabold text-slate-900 dark:text-white tabular-nums tracking-tight">
              {{ fmtNum(overall.completed_courses) }} / {{ fmtNum(overall.enrolled_courses) }}
              <span class="text-xs font-bold text-slate-400 dark:text-slate-500 ml-1">{{ isKhmer ? 'វគ្គ' : 'courses' }}</span>
            </p>
            <p class="mt-1.5 text-[11px] text-slate-400 dark:text-slate-500">
              {{ overallScopeNote }}
            </p>
          </div>
        </div>

        <!-- ================= COURSE PROGRESS TABLE ================= -->
        <section class="rounded-2xl bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] overflow-hidden shadow-[0_4px_20px_rgba(15,23,42,0.03)] dark:shadow-[0_4px_20px_rgba(0,0,0,0.22)]">
          <div class="px-5 py-4 border-b border-slate-100 dark:border-[#2d2f31] flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
              <span class="w-8 h-8 rounded-full bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                <BookOpen class="w-4 h-4" />
              </span>
              <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">
                {{ isKhmer ? 'វឌ្ឍនភាពតាមវគ្គ' : 'Progress by course' }}
              </h2>
            </div>
            <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500">
              {{ isKhmer ? 'វឌ្ឍនភាពមេរៀនបង្ហាញគ្រប់មេរៀនដែលបានបញ្ចប់រួច' : 'Lesson counts include every completed lesson' }}
            </span>
          </div>

          <div v-if="courseProgressList.length === 0" class="p-8 text-center">
            <div class="w-12 h-12 mx-auto rounded-2xl bg-slate-100 dark:bg-[#25272a] text-slate-400 flex items-center justify-center">
              <BookOpen class="w-6 h-6" />
            </div>
            <p class="mt-3 text-sm font-bold text-slate-700 dark:text-slate-200">
              {{ isKhmer ? 'មិនទាន់មានវគ្គសិក្សានៅឡើយទេ' : 'No courses yet' }}
            </p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
              {{ isKhmer ? 'ចុះឈ្មោះវគ្គសិក្សាដើម្បីចាប់ផ្តើមតាមដានវឌ្ឍនភាពរបស់អ្នក។' : 'Enroll in a course to start tracking your progress.' }}
            </p>
          </div>

          <div v-else class="overflow-x-auto custom-scrollbar">
            <table class="w-full min-w-[620px] text-left border-collapse">
              <thead>
                <tr class="bg-slate-50/80 dark:bg-[#18191b] text-[11px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                  <th class="px-5 py-3">{{ isKhmer ? 'វគ្គសិក្សា' : 'Course' }}</th>
                  <th class="px-5 py-3">{{ isKhmer ? 'វឌ្ឍនភាព' : 'Progress' }}</th>
                  <th class="px-5 py-3 text-right">{{ isKhmer ? 'សកម្មភាព' : 'Action' }}</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 dark:divide-[#2d2f31]">
                <tr
                  v-for="c in courseProgressList"
                  :key="c.course_id"
                  class="hover:bg-slate-50/60 dark:hover:bg-[#232527]/60 transition-colors"
                >
                  <td class="px-5 py-4 align-middle">
                    <div class="flex items-center gap-3 min-w-0">
                      <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500/10 to-purple-500/10 dark:from-indigo-500/20 dark:to-purple-500/20 text-indigo-600 dark:text-indigo-300 flex items-center justify-center shrink-0">
                        <BookOpen class="w-4 h-4" />
                      </div>
                      <div class="min-w-0">
                        <p class="text-sm font-bold text-slate-900 dark:text-white truncate max-w-[260px]" :title="courseTitle(c)">
                          {{ courseTitle(c) }}
                        </p>
                        <div class="mt-0.5 flex items-center gap-1.5">
                          <span :class="['inline-flex items-center px-2 py-0.5 rounded-full border text-[10px] font-bold', courseStatusClass(c.status)]">
                            {{ courseStatusLabel(c.status) }}
                          </span>
                          <span v-if="c.code" class="text-[11px] text-slate-400 font-medium">{{ c.code }}</span>
                        </div>
                      </div>
                    </div>
                  </td>
                  <td class="px-5 py-4 align-middle min-w-[200px]">
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                      <span class="text-xs font-bold text-slate-700 dark:text-slate-200 tabular-nums">
                        {{ courseProgressLabel(c) }}
                      </span>
                      <span class="text-[11px] text-slate-400 dark:text-slate-500 tabular-nums whitespace-nowrap">
                        {{ coursePeriodLabel(c) }}
                      </span>
                    </div>
                    <div class="h-2 rounded-full bg-slate-100 dark:bg-[#2a2c2f] overflow-hidden">
                      <div
                        class="h-full rounded-full transition-all duration-500"
                        :class="c.status === 'completed' ? 'bg-emerald-500' : 'bg-gradient-to-r from-[#6366f1] to-[#7c3aed]'"
                        :style="{ width: `${Math.max(0, Math.min(100, c.progress_percent))}%` }"
                      ></div>
                    </div>
                    <p
                      v-if="currentLessonCaption(c)"
                      class="mt-1.5 text-[11px] font-medium text-indigo-600 dark:text-indigo-300 truncate max-w-[280px]"
                      :title="currentLessonCaption(c)"
                    >
                      {{ currentLessonCaption(c) }}
                    </p>
                  </td>
                  <td class="px-5 py-4 align-middle text-right whitespace-nowrap">
                    <Link
                      v-if="c.status === 'completed'"
                      :href="c.review_href || `/student/courses/${c.course_id}/overview`"
                      prefetch
                      cache-for="30s"
                      class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-emerald-50 dark:bg-emerald-950/60 hover:bg-emerald-100 dark:hover:bg-emerald-950/80 border border-emerald-200/70 dark:border-emerald-800/50 text-xs font-bold text-emerald-700 dark:text-emerald-300 transition-all active:scale-95"
                    >
                      <RotateCcw class="w-3.5 h-3.5" />
                      <span>{{ isKhmer ? 'មើលឡើងវិញ' : 'Review' }}</span>
                    </Link>
                    <Link
                      v-else-if="c.status === 'in_progress'"
                      :href="c.continue_href || c.href"
                      prefetch
                      cache-for="30s"
                      class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-gradient-to-r from-[#6366f1] to-[#7c3aed] hover:opacity-95 text-white text-xs font-bold shadow-[0_4px_14px_rgba(99,102,241,0.32)] transition-all active:scale-95"
                    >
                      <Play class="w-3.5 h-3.5" />
                      <span>{{ isKhmer ? 'បន្តរៀន' : 'Continue' }}</span>
                    </Link>
                    <Link
                      v-else
                      :href="c.start_href || c.href"
                      prefetch
                      cache-for="30s"
                      class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-indigo-50 dark:bg-indigo-950/60 hover:bg-indigo-100 dark:hover:bg-indigo-950/80 border border-indigo-200/70 dark:border-indigo-800/50 text-xs font-bold text-indigo-700 dark:text-indigo-300 transition-all active:scale-95"
                    >
                      <Play class="w-3.5 h-3.5" />
                      <span>{{ isKhmer ? 'ចាប់ផ្តើមរៀន' : 'Start' }}</span>
                    </Link>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>

        <!-- ================= DAILY STUDY HOURS CHART ================= -->
        <section class="rounded-2xl bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] p-5 shadow-[0_4px_20px_rgba(15,23,42,0.03)] dark:shadow-[0_4px_20px_rgba(0,0,0,0.22)]">
          <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
            <div>
              <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                <BarChart3 class="w-4 h-4 text-indigo-500 dark:text-indigo-400" />
                <span>{{ isKhmer ? 'ម៉ោងសិក្សាតាមថ្ងៃ' : 'Study hours by day' }}</span>
              </h2>
              <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                {{ summary.date_range_label }}
                <span class="mx-1">·</span>
                {{ isKhmer ? 'សរុប' : 'Total' }} <span class="font-bold text-slate-700 dark:text-slate-200">{{ studyHoursLabel }}</span>
              </p>
            </div>
            <button
              type="button"
              @click="isDetailsOpen = true"
              class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white dark:bg-[#25272a] hover:bg-indigo-50 dark:hover:bg-indigo-950/50 border border-slate-200/90 dark:border-[#34373a] hover:border-indigo-200 dark:hover:border-indigo-700/60 text-xs font-bold text-slate-700 dark:text-slate-200 hover:text-indigo-700 dark:hover:text-indigo-300 transition-all active:scale-95 cursor-pointer"
            >
              <BarChart3 class="w-3.5 h-3.5 text-indigo-500 dark:text-indigo-400" />
              <span>{{ isKhmer ? 'មើលស្ថិតិលម្អិត' : 'View detailed stats' }}</span>
            </button>
          </div>

          <!-- Empty period state -->
          <div v-if="isEmptyPeriod" class="rounded-2xl border border-dashed border-slate-200 dark:border-[#34373a] bg-slate-50/60 dark:bg-[#18191b] py-12 px-5 text-center">
            <div class="w-12 h-12 mx-auto rounded-2xl bg-white dark:bg-[#25272a] border border-slate-200/80 dark:border-[#34373a] text-slate-400 flex items-center justify-center">
              <Clock class="w-6 h-6" />
            </div>
            <p class="mt-3 text-sm font-bold text-slate-700 dark:text-slate-200">
              {{ isKhmer ? 'មិនមានម៉ោងសិក្សាក្នុងរយៈពេលនេះទេ' : 'No study time recorded in this period' }}
            </p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
              {{ isKhmer ? 'សាកល្បងប្ដូរទៅរយៈពេលវែងជាង ដើម្បីមើលប្រវត្តិសិក្សារបស់អ្នក។' : 'Try a longer period to see your study history.' }}
            </p>
            <button
              type="button"
              @click="setRange(suggestedLongerRange)"
              class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-gradient-to-r from-[#6366f1] to-[#7c3aed] text-white text-xs font-bold transition-all active:scale-95 cursor-pointer"
            >
              <span>{{ isKhmer ? `មើល ${suggestedLongerRangeLabel}` : `View ${suggestedLongerRangeLabel}` }}</span>
            </button>
          </div>

          <div v-else>
            <div class="flex gap-2">
              <!-- Y axis -->
              <div class="flex flex-col justify-between h-48 sm:h-56 w-9 shrink-0 py-0.5 text-right text-[10px] font-semibold text-slate-400 dark:text-slate-500 tabular-nums">
                <span v-for="lbl in yAxisLabels" :key="lbl">{{ isKhmer ? toKhmerDigits(lbl) : lbl }}</span>
              </div>

              <!-- Chart -->
              <div class="flex-1 min-w-0 relative" @mouseleave="hoveredChartIndex = null">
                <svg
                  :viewBox="`0 0 ${CHART_W} ${CHART_H}`"
                  class="w-full h-48 sm:h-56 overflow-visible"
                  preserveAspectRatio="none"
                  role="img"
                  :aria-label="chartAriaLabel"
                >
                  <defs>
                    <linearGradient id="studyHoursAreaGradient" x1="0" y1="0" x2="0" y2="1">
                      <stop offset="0%" stop-color="#6366f1" stop-opacity="0.28" />
                      <stop offset="100%" stop-color="#7c3aed" stop-opacity="0.02" />
                    </linearGradient>
                  </defs>

                  <!-- Grid lines -->
                  <line
                    v-for="(gy, gi) in chartGridLines"
                    :key="gi"
                    :x1="CHART_PAD_X"
                    :x2="CHART_W - CHART_PAD_X"
                    :y1="gy"
                    :y2="gy"
                    class="stroke-slate-200/80 dark:stroke-[#2d2f31]"
                    stroke-width="1"
                    stroke-dasharray="3 4"
                    vector-effect="non-scaling-stroke"
                  />

                  <!-- Area -->
                  <path :d="chartSvgAreaPath" fill="url(#studyHoursAreaGradient)" />

                  <!-- Line -->
                  <path
                    :d="chartSvgPath"
                    fill="none"
                    stroke="#6366f1"
                    stroke-width="2.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    vector-effect="non-scaling-stroke"
                  />

                  <!-- Data dots -->
                  <template v-if="showChartDots">
                    <circle
                      v-for="(pt, idx) in chartSvgPoints"
                      :key="idx"
                      :cx="pt.x"
                      :cy="pt.y"
                      r="2.4"
                      fill="#fff"
                      stroke="#6366f1"
                      stroke-width="1.8"
                      vector-effect="non-scaling-stroke"
                    />
                  </template>

                  <!-- Hover guide line + active dot -->
                  <template v-if="hoveredChartPoint">
                    <line
                      :x1="hoveredChartPoint.x"
                      :x2="hoveredChartPoint.x"
                      :y1="CHART_PAD_Y"
                      :y2="CHART_BASE_Y"
                      stroke="#6366f1"
                      stroke-width="1"
                      stroke-dasharray="3 3"
                      opacity="0.55"
                      vector-effect="non-scaling-stroke"
                    />
                    <circle
                      :cx="hoveredChartPoint.x"
                      :cy="hoveredChartPoint.y"
                      r="4"
                      fill="#7c3aed"
                      stroke="#fff"
                      stroke-width="2"
                      vector-effect="non-scaling-stroke"
                    />
                  </template>

                  <!-- Hit areas -->
                  <rect
                    v-for="(pt, idx) in chartSvgPoints"
                    :key="`hit-${idx}`"
                    :x="hoverRectX(idx)"
                    :y="0"
                    :width="hoverRectWidth"
                    :height="CHART_H"
                    fill="transparent"
                    @mouseenter="hoveredChartIndex = idx"
                    @click="hoveredChartIndex = idx"
                  />
                </svg>

                <!-- Tooltip -->
                <div
                  v-if="hoveredChartPoint"
                  class="pointer-events-none absolute -top-1 z-10 -translate-x-1/2 -translate-y-full rounded-xl bg-slate-900/95 dark:bg-[#0f1011] text-white px-3 py-2 text-[11px] shadow-xl border border-white/10 whitespace-nowrap"
                  :style="{ left: `${tooltipLeftPct}%` }"
                >
                  <p class="font-bold text-slate-200">{{ hoveredChartPoint.label }}</p>
                  <p class="mt-0.5 font-extrabold text-indigo-300 tabular-nums">{{ pointDuration(hoveredChartPoint) }}</p>
                </div>
              </div>
            </div>

            <!-- X axis labels -->
            <div class="flex justify-between gap-2 mt-2 pl-11 pr-1 text-[10px] font-semibold text-slate-400 dark:text-slate-500 tabular-nums">
              <span v-for="(lbl, li) in xAxisLabels" :key="`${lbl}-${li}`" class="truncate">{{ lbl }}</span>
            </div>
          </div>
        </section>

        <!-- ================= RECENT ACTIVITIES ================= -->
        <section class="rounded-2xl bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] overflow-hidden shadow-[0_4px_20px_rgba(15,23,42,0.03)] dark:shadow-[0_4px_20px_rgba(0,0,0,0.22)]">
          <div class="px-5 py-4 border-b border-slate-100 dark:border-[#2d2f31] flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
              <span class="w-8 h-8 rounded-full bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                <Activity class="w-4 h-4" />
              </span>
              <div>
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">
                  {{ isKhmer ? 'សកម្មភាពថ្មីៗ' : 'Recent activity' }}
                </h2>
                <p class="text-[11px] text-slate-400 dark:text-slate-500">{{ summary.date_range_label }}</p>
              </div>
            </div>
            <button
              v-if="recentActivities.length > 0"
              type="button"
              @click="isAllActivitiesOpen = true"
              class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white dark:bg-[#25272a] hover:bg-indigo-50 dark:hover:bg-indigo-950/50 border border-slate-200/90 dark:border-[#34373a] hover:border-indigo-200 dark:hover:border-indigo-700/60 text-xs font-bold text-slate-700 dark:text-slate-200 hover:text-indigo-700 dark:hover:text-indigo-300 transition-all active:scale-95 cursor-pointer"
            >
              <Table2 class="w-3.5 h-3.5 text-indigo-500 dark:text-indigo-400" />
              <span>{{ isKhmer ? 'មើលទាំងអស់' : 'View all' }}</span>
              <span class="text-[11px] text-slate-400 tabular-nums">({{ fmtNum(recentActivities.length) }})</span>
            </button>
          </div>

          <div v-if="latestActivities.length === 0" class="p-8 text-center">
            <div class="w-12 h-12 mx-auto rounded-2xl bg-slate-100 dark:bg-[#25272a] text-slate-400 flex items-center justify-center">
              <Activity class="w-6 h-6" />
            </div>
            <p class="mt-3 text-sm font-bold text-slate-700 dark:text-slate-200">
              {{ isKhmer ? 'មិនមានសកម្មភាពក្នុងរយៈពេលនេះទេ' : 'No activity in this period' }}
            </p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
              {{ isKhmer ? 'សកម្មភាពសិក្សាថ្មីៗនឹងបង្ហាញនៅទីនេះ។' : 'Your latest learning activity will appear here.' }}
            </p>
          </div>

          <div v-else class="divide-y divide-slate-100 dark:divide-[#2d2f31]">
            <component
              :is="item.href ? Link : 'div'"
              v-for="item in latestActivities"
              :key="item.id"
              v-bind="item.href ? { href: item.href } : {}"
              class="flex items-center gap-3 px-5 py-3.5 hover:bg-slate-50/60 dark:hover:bg-[#232527]/60 transition-colors"
            >
              <span :class="['w-9 h-9 rounded-full flex items-center justify-center shrink-0', activityIconBg(item.type)]">
                <component :is="activityIcon(item.type)" class="w-4 h-4" />
              </span>
              <div class="min-w-0 flex-1">
                <p class="text-sm font-bold text-slate-900 dark:text-white truncate">{{ activityTitle(item) }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 truncate">
                  {{ activityDescription(item) }}
                  <span v-if="activityCourse(item)" class="text-slate-400 dark:text-slate-500"> · {{ activityCourse(item) }}</span>
                </p>
              </div>
              <div class="text-right shrink-0">
                <p class="text-xs font-extrabold text-slate-700 dark:text-slate-200 tabular-nums">{{ activityDuration(item) }}</p>
                <p class="text-[11px] text-slate-400 dark:text-slate-500">{{ activityTime(item) }}</p>
              </div>
            </component>
          </div>
        </section>
      </template>

      <!-- ================= DETAILED STATISTICS MODAL ================= -->
      <div
        v-if="isDetailsOpen"
        class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4"
        @click="isDetailsOpen = false"
      >
          <div
            class="bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] rounded-[24px] max-w-3xl w-full max-h-[90vh] overflow-y-auto custom-scrollbar p-5 sm:p-6 space-y-5 shadow-2xl"
            @click.stop
          >
            <div class="border-b border-slate-100 dark:border-[#2d2f31] pb-4 flex items-center justify-between gap-3">
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-[#6366f1] to-[#7c3aed] text-white flex items-center justify-center shrink-0">
                  <BarChart3 class="w-5 h-5" />
                </div>
                <div>
                  <h3 class="text-base font-extrabold text-slate-900 dark:text-white">
                    {{ isKhmer ? 'ស្ថិតិលម្អិត' : 'Detailed statistics' }}
                  </h3>
                  <p class="text-xs text-indigo-600 dark:text-indigo-300 font-semibold">
                    {{ summary.date_range_label }}
                  </p>
                </div>
              </div>
              <button
                type="button"
                @click="isDetailsOpen = false"
                class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 dark:bg-[#282a2c] dark:hover:bg-[#34373a] text-slate-500 dark:text-slate-300 flex items-center justify-center transition-colors cursor-pointer"
              >
                <X class="w-4 h-4" />
              </button>
            </div>

            <!-- Extra totals -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
              <div class="rounded-2xl bg-slate-50 dark:bg-[#151618] border border-slate-200/70 dark:border-[#2d2f31] p-3.5">
                <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">{{ isKhmer ? 'ម៉ោងសិក្សាក្នុងរយៈពេលនេះ' : 'Study time in period' }}</p>
                <p class="mt-1 text-sm font-extrabold text-slate-900 dark:text-white tabular-nums">{{ studyHoursLabel }}</p>
              </div>
              <div class="rounded-2xl bg-slate-50 dark:bg-[#151618] border border-slate-200/70 dark:border-[#2d2f31] p-3.5">
                <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">{{ isKhmer ? 'មធ្យមក្នុងមួយថ្ងៃ' : 'Daily average' }}</p>
                <p class="mt-1 text-sm font-extrabold text-slate-900 dark:text-white tabular-nums">{{ dailyAverageLabel }}</p>
              </div>
              <div class="rounded-2xl bg-slate-50 dark:bg-[#151618] border border-slate-200/70 dark:border-[#2d2f31] p-3.5">
                <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">{{ isKhmer ? 'ថ្ងៃសកម្ម' : 'Active days' }}</p>
                <p class="mt-1 text-sm font-extrabold text-slate-900 dark:text-white tabular-nums">{{ activeDaysLabel }}</p>
              </div>
              <div class="rounded-2xl bg-slate-50 dark:bg-[#151618] border border-slate-200/70 dark:border-[#2d2f31] p-3.5">
                <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">{{ isKhmer ? 'ចំនួនដងសិក្សា' : 'Study sessions' }}</p>
                <p class="mt-1 text-sm font-extrabold text-slate-900 dark:text-white tabular-nums">{{ fmtNum(summary.study_sessions || 0) }}</p>
              </div>
              <div class="rounded-2xl bg-slate-50 dark:bg-[#151618] border border-slate-200/70 dark:border-[#2d2f31] p-3.5">
                <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">{{ isKhmer ? 'ថ្ងៃនេះ' : 'Today' }}</p>
                <p class="mt-1 text-sm font-extrabold text-slate-900 dark:text-white tabular-nums">{{ todayLabel }}</p>
              </div>
              <div class="rounded-2xl bg-slate-50 dark:bg-[#151618] border border-slate-200/70 dark:border-[#2d2f31] p-3.5">
                <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">{{ isKhmer ? 'សប្តាហ៍នេះ' : 'This week' }}</p>
                <p class="mt-1 text-sm font-extrabold text-slate-900 dark:text-white tabular-nums">{{ thisWeekLabel }}</p>
              </div>
              <div class="rounded-2xl bg-slate-50 dark:bg-[#151618] border border-slate-200/70 dark:border-[#2d2f31] p-3.5">
                <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">{{ isKhmer ? 'ម៉ោងសិក្សាសរុបគ្រប់ពេល' : 'All-time study' }}</p>
                <p class="mt-1 text-sm font-extrabold text-slate-900 dark:text-white tabular-nums">{{ allTimeLabel }}</p>
              </div>
              <div class="rounded-2xl bg-orange-50/70 dark:bg-orange-950/30 border border-orange-200/70 dark:border-orange-800/40 p-3.5">
                <p class="text-[11px] font-semibold text-orange-600 dark:text-orange-300 flex items-center gap-1">
                  <Flame class="w-3 h-3" />
                  {{ isKhmer ? 'ស្ទ្រីកសិក្សា' : 'Learning streak' }}
                </p>
                <p class="mt-1 text-sm font-extrabold text-orange-600 dark:text-orange-400 tabular-nums">
                  {{ fmtNum(learningStreak.current_streak) }} {{ isKhmer ? 'ថ្ងៃ' : 'days' }}
                  <span class="text-[11px] font-semibold text-orange-500/70 dark:text-orange-300/70 ml-1">
                    ({{ isKhmer ? 'ល្អបំផុត' : 'best' }} {{ fmtNum(learningStreak.best_streak) }})
                  </span>
                </p>
              </div>
            </div>

            <!-- Activity breakdown -->
            <div class="rounded-2xl border border-slate-200/80 dark:border-[#2d2f31] p-4 space-y-4" @mouseleave="hoveredBreakdownKey = null">
              <h4 class="text-sm font-extrabold text-slate-900 dark:text-white">
                {{ isKhmer ? 'បែងចែកពេលវេលាតាមប្រភេទសកម្មភាព' : 'Time split by activity type' }}
              </h4>
              <div class="flex flex-col sm:flex-row items-center gap-5">
                <div class="relative w-36 h-36 shrink-0">
                  <svg viewBox="0 0 42 42" class="w-full h-full -rotate-90" role="img" :aria-label="isKhmer ? 'ក្រាហ្វដូណាត់ប្រភេទសកម្មភាព' : 'Activity breakdown donut chart'">
                    <circle cx="21" cy="21" r="15.915" fill="none" class="stroke-slate-100 dark:stroke-[#2a2c2f]" stroke-width="5" />
                    <circle
                      v-for="seg in donutSegments"
                      :key="seg.key || seg.id"
                      cx="21"
                      cy="21"
                      r="15.915"
                      fill="none"
                      :stroke="seg.color"
                      stroke-width="5"
                      :stroke-dasharray="seg.dashArray"
                      :stroke-dashoffset="seg.dashOffset"
                      class="transition-all duration-300 cursor-pointer"
                      :style="{ opacity: hoveredBreakdownKey && hoveredBreakdownKey !== (seg.key || String(seg.id)) ? 0.3 : 1 }"
                      @mouseenter="hoveredBreakdownKey = seg.key || String(seg.id)"
                    />
                  </svg>
                  <div class="absolute inset-0 flex flex-col items-center justify-center text-center px-4 pointer-events-none">
                    <template v-if="activeDonutItem">
                      <span class="text-lg font-extrabold text-slate-900 dark:text-white tabular-nums">{{ fmtNum(activeDonutItem.percentage) }}%</span>
                      <span class="text-[10px] font-semibold text-slate-500 dark:text-slate-400 truncate max-w-full">{{ breakdownName(activeDonutItem) }}</span>
                    </template>
                    <template v-else-if="topActivityItem">
                      <span class="text-lg font-extrabold text-slate-900 dark:text-white tabular-nums">{{ fmtNum(topActivityItem.percentage) }}%</span>
                      <span class="text-[10px] font-semibold text-slate-500 dark:text-slate-400 truncate max-w-full">{{ breakdownName(topActivityItem) }}</span>
                    </template>
                    <template v-else>
                      <span class="text-lg font-extrabold text-slate-400 tabular-nums">{{ isKhmer ? '០%' : '0%' }}</span>
                    </template>
                  </div>
                </div>

                <div class="flex-1 w-full space-y-3">
                  <div
                    v-for="item in activityBreakdown"
                    :key="item.id"
                    class="rounded-xl px-3 py-2.5 border transition-colors cursor-pointer"
                    :class="[
                      hoveredBreakdownKey === (item.key || String(item.id))
                        ? 'bg-indigo-50/70 dark:bg-indigo-950/30 border-indigo-200/70 dark:border-indigo-800/50'
                        : 'bg-slate-50/70 dark:bg-[#151618] border-slate-200/60 dark:border-[#2d2f31]'
                    ]"
                    @mouseenter="hoveredBreakdownKey = item.key || String(item.id)"
                  >
                    <div class="flex items-center justify-between gap-2 text-xs">
                      <span class="flex items-center gap-2 font-bold text-slate-700 dark:text-slate-200 min-w-0">
                        <span class="w-2.5 h-2.5 rounded-full shrink-0" :style="{ backgroundColor: item.color }"></span>
                        <span class="truncate">{{ breakdownName(item) }}</span>
                      </span>
                      <span class="font-extrabold text-slate-900 dark:text-white tabular-nums whitespace-nowrap">
                        {{ formatStudyDuration(item.seconds || 0) }}
                        <span class="text-[11px] text-slate-400 font-semibold ml-1">{{ fmtNum(item.percentage) }}%</span>
                      </span>
                    </div>
                    <div class="mt-2 h-1.5 rounded-full bg-slate-200/70 dark:bg-[#2a2c2f] overflow-hidden">
                      <div class="h-full rounded-full transition-all duration-500" :style="{ width: `${Math.max(0, Math.min(100, item.percentage))}%`, backgroundColor: item.color }"></div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Calendar heatmap -->
            <div class="rounded-2xl border border-slate-200/80 dark:border-[#2d2f31] p-4 space-y-3">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <h4 class="text-sm font-extrabold text-slate-900 dark:text-white">
                  {{ isKhmer ? 'ប្រតិទិនសកម្មភាពសិក្សា' : 'Study activity calendar' }}
                </h4>
                <span v-if="hoveredHeatmapCell" class="text-[11px] font-bold text-indigo-600 dark:text-indigo-300 tabular-nums">
                  {{ hoveredHeatmapCell.date }} · {{ formatStudyDuration(hoveredHeatmapCell.seconds || Math.round((hoveredHeatmapCell.hours || 0) * 3600)) }}
                </span>
                <span v-else class="text-[11px] text-slate-400 dark:text-slate-500">
                  {{ isKhmer ? 'ដាក់កណ្ដុរលើប្រអប់ដើម្បីមើលម៉ោងសិក្សា' : 'Hover a day to see study time' }}
                </span>
              </div>

              <div class="overflow-x-auto custom-scrollbar pb-1">
                <div class="inline-block min-w-full">
                  <div class="flex items-center gap-1.5 mb-1.5 pl-9">
                    <span
                      v-for="(w, wi) in calendarHeatmap.weeks"
                      :key="wi"
                      class="flex-1 min-w-[34px] text-center text-[10px] font-semibold text-slate-400 dark:text-slate-500 whitespace-nowrap"
                    >
                      {{ w.label.split(' - ')[0] }}
                    </span>
                  </div>
                  <div class="space-y-1.5">
                    <div v-for="row in heatmapRows" :key="row.day" class="flex items-center gap-1.5">
                      <span class="w-8 shrink-0 text-[10px] font-bold text-slate-400 dark:text-slate-500 text-right">
                        {{ isKhmer ? row.dayKh : row.day }}
                      </span>
                      <div class="flex-1 grid gap-1.5" :style="{ gridTemplateColumns: `repeat(${Math.max(1, calendarHeatmap.weeks.length)}, minmax(0, 1fr))` }">
                        <button
                          v-for="cell in row.cells"
                          :key="cell.iso_date || cell.date"
                          type="button"
                          :class="[
                            'h-7 rounded-lg border text-[10px] font-bold flex items-center justify-center transition-all cursor-pointer',
                            getHeatmapColor(cell.level),
                            cell.is_today ? 'ring-2 ring-indigo-500/60 ring-offset-1 dark:ring-offset-[#1e1f20]' : ''
                          ]"
                          :title="`${cell.date}: ${formatStudyDuration(cell.seconds || Math.round((cell.hours || 0) * 3600))}`"
                          @mouseenter="hoveredHeatmapCell = cell"
                          @focus="hoveredHeatmapCell = cell"
                          @click="hoveredHeatmapCell = cell"
                        >
                          <span v-if="cell.seconds && cell.seconds > 0" class="tabular-nums">{{ compactDuration(cell.seconds) }}</span>
                        </button>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <div class="flex items-center justify-end gap-1.5 text-[10px] font-semibold text-slate-400 dark:text-slate-500">
                <span>{{ isKhmer ? 'តិច' : 'Less' }}</span>
                <span v-for="lv in [0, 1, 2, 3, 4]" :key="lv" :class="['w-3.5 h-3.5 rounded border', getHeatmapColor(lv)]"></span>
                <span>{{ isKhmer ? 'ច្រើន' : 'More' }}</span>
              </div>
            </div>

            <!-- Daily breakdown -->
            <div class="rounded-2xl border border-slate-200/80 dark:border-[#2d2f31] overflow-hidden">
              <div class="px-4 py-3 border-b border-slate-100 dark:border-[#2d2f31] flex items-center justify-between gap-2">
                <h4 class="text-sm font-extrabold text-slate-900 dark:text-white">
                  {{ isKhmer ? 'ម៉ោងសិក្សាតាមថ្ងៃ' : 'Daily study hours' }}
                </h4>
                <span class="text-[11px] text-slate-400 dark:text-slate-500">{{ fmtNum(trendPoints.length) }} {{ isKhmer ? 'ថ្ងៃ' : 'days' }}</span>
              </div>
              <div v-if="trendPoints.length === 0" class="p-6 text-center text-xs text-slate-500 dark:text-slate-400">
                {{ isKhmer ? 'គ្មានទិន្នន័យសម្រាប់រយៈពេលនេះទេ។' : 'No data for this period.' }}
              </div>
              <div v-else class="max-h-64 overflow-y-auto custom-scrollbar divide-y divide-slate-100 dark:divide-[#2d2f31]">
                <div
                  v-for="(p, pi) in trendPoints"
                  :key="`${p.label}-${pi}`"
                  class="flex items-center justify-between gap-3 px-4 py-2 text-xs"
                >
                  <span class="font-semibold text-slate-600 dark:text-slate-300">{{ p.label }}</span>
                  <div class="flex items-center gap-3 tabular-nums">
                    <span class="text-[11px] text-slate-400 dark:text-slate-500">{{ fmtNum((p.hours || 0).toFixed(1)) }}h</span>
                    <span class="font-bold text-slate-900 dark:text-white w-24 text-right">{{ pointDuration(p) }}</span>
                  </div>
                </div>
              </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-[#2d2f31] text-xs">
              <button
                type="button"
                @click="exportReportCsv"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-emerald-50 dark:bg-emerald-950/60 hover:bg-emerald-100 dark:hover:bg-emerald-950/80 text-emerald-700 dark:text-emerald-300 font-bold transition-colors cursor-pointer"
              >
                <Download class="w-3.5 h-3.5" />
                <span>{{ isKhmer ? 'ទាញយក CSV' : 'Export CSV' }}</span>
              </button>
              <button
                type="button"
                @click="printReport"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-indigo-50 dark:bg-indigo-950/60 hover:bg-indigo-100 dark:hover:bg-indigo-950/80 text-indigo-700 dark:text-indigo-300 font-bold transition-colors cursor-pointer"
              >
                <Printer class="w-3.5 h-3.5" />
                <span>{{ isKhmer ? 'បោះពុម្ព' : 'Print' }}</span>
              </button>
              <button
                type="button"
                @click="isDetailsOpen = false"
                class="px-4 py-2 rounded-full bg-slate-100 hover:bg-slate-200 dark:bg-[#282a2c] dark:hover:bg-[#34373a] text-slate-700 dark:text-slate-200 font-bold transition-colors cursor-pointer"
              >
                {{ isKhmer ? 'បិទ' : 'Close' }}
              </button>
            </div>
          </div>
        </div>

      <!-- ================= ALL ACTIVITIES MODAL ================= -->
      <div
        v-if="isAllActivitiesOpen"
        class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4"
        @click="isAllActivitiesOpen = false"
      >
          <div
            class="bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] rounded-[24px] max-w-2xl w-full max-h-[90vh] flex flex-col shadow-2xl"
            @click.stop
          >
            <div class="p-5 border-b border-slate-100 dark:border-[#2d2f31] flex items-center justify-between gap-3">
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                  <Activity class="w-5 h-5" />
                </div>
                <div>
                  <h3 class="text-base font-extrabold text-slate-900 dark:text-white">
                    {{ isKhmer ? 'សកម្មភាពទាំងអស់' : 'All activity' }}
                  </h3>
                  <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">
                    {{ summary.date_range_label }} · {{ fmtNum(recentActivities.length) }} {{ isKhmer ? 'សកម្មភាព' : 'items' }}
                  </p>
                </div>
              </div>
              <button
                type="button"
                @click="isAllActivitiesOpen = false"
                class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 dark:bg-[#282a2c] dark:hover:bg-[#34373a] text-slate-500 dark:text-slate-300 flex items-center justify-center transition-colors cursor-pointer"
              >
                <X class="w-4 h-4" />
              </button>
            </div>

            <div v-if="recentActivities.length === 0" class="p-8 text-center text-xs text-slate-500 dark:text-slate-400">
              {{ isKhmer ? 'មិនមានសកម្មភាពក្នុងរយៈពេលនេះទេ។' : 'No activity in this period.' }}
            </div>
            <div v-else class="flex-1 overflow-y-auto custom-scrollbar divide-y divide-slate-100 dark:divide-[#2d2f31]">
              <component
                :is="item.href ? Link : 'div'"
                v-for="item in recentActivities"
                :key="item.id"
                v-bind="item.href ? { href: item.href } : {}"
                class="flex items-center gap-3 px-5 py-3.5 hover:bg-slate-50/60 dark:hover:bg-[#232527]/60 transition-colors"
              >
                <span :class="['w-9 h-9 rounded-full flex items-center justify-center shrink-0', activityIconBg(item.type)]">
                  <component :is="activityIcon(item.type)" class="w-4 h-4" />
                </span>
                <div class="min-w-0 flex-1">
                  <p class="text-sm font-bold text-slate-900 dark:text-white truncate">{{ activityTitle(item) }}</p>
                  <p class="text-xs text-slate-500 dark:text-slate-400 truncate">
                    {{ activityDescription(item) }}
                    <span v-if="activityCourse(item)" class="text-slate-400 dark:text-slate-500"> · {{ activityCourse(item) }}</span>
                  </p>
                </div>
                <div class="text-right shrink-0">
                  <p class="text-xs font-extrabold text-slate-700 dark:text-slate-200 tabular-nums">{{ activityDuration(item) }}</p>
                  <p class="text-[11px] text-slate-400 dark:text-slate-500">{{ activityTime(item) }}</p>
                </div>
              </component>
            </div>

            <div class="p-4 border-t border-slate-100 dark:border-[#2d2f31] flex justify-end">
              <button
                type="button"
                @click="isAllActivitiesOpen = false"
                class="px-4 py-2 rounded-full bg-slate-100 hover:bg-slate-200 dark:bg-[#282a2c] dark:hover:bg-[#34373a] text-slate-700 dark:text-slate-200 text-xs font-bold transition-colors cursor-pointer"
              >
                {{ isKhmer ? 'បិទ' : 'Close' }}
              </button>
            </div>
          </div>
        </div>
    </div>
  </StudentLayout>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
  height: 6px;
  width: 6px;
}
.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent;
  border-radius: 9999px;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background: rgba(148, 163, 184, 0.45);
  border-radius: 9999px;
}
:global(.dark) .custom-scrollbar::-webkit-scrollbar-thumb {
  background: rgba(71, 85, 105, 0.6);
}
</style>
