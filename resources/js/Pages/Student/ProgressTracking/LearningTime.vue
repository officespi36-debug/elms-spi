<script setup lang="ts">
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { useLanguage } from '@/Services/i18n'
import {
  Activity,
  AlertCircle,
  ArrowRight,
  ArrowUpRight,
  BarChart3,
  BookOpen,
  Calendar,
  CalendarDays,
  CheckCircle2,
  ChevronDown,
  Clock3,
  Clock,
  Code2,
  Download,
  FileCheck2,
  Filter,
  Flame,
  GraduationCap,
  PieChart,
  Play,
  Printer,
  RefreshCw,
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
  status: 'not_started' | 'in_progress' | 'completed'
  href: string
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
  duration?: string
  level: number
  sessions: number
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
    insights?: {
      most_active_day?: string | null
      most_active_day_seconds?: number
      average_seconds_per_day: number
      weekly_goal_hours?: number | null
      weekly_goal_progress_percent?: number | null
      consistency_percent: number
      active_days: number
      window_days: number
      courses_requiring_attention: Array<{
        course_id: number
        title: string
        title_kh?: string
        last_accessed: string
        href: string
      }>
    }
  }
  filters?: {
    range: string
    granularity: string
    course_id?: number | null
    from?: string | null
    to?: string | null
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

const analyticsData = ref<NonNullable<typeof props.analytics>>(
  props.analytics || {} as NonNullable<typeof props.analytics>
)
const summary = computed(() => analyticsData.value?.summary || emptySummary)
const trendPoints = computed(() => analyticsData.value?.trend_chart?.points || [])
const maxAxisHours = computed(() => {
  const raw = Math.max(2, analyticsData.value?.trend_chart?.max_hours || 4)
  if (raw <= 4) return 4
  return Math.ceil(raw / 4) * 4
})
const activityBreakdown = computed(() => analyticsData.value?.activity_breakdown || [])
const calendarHeatmap = computed(() => analyticsData.value?.calendar_heatmap || { days: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'], weeks: [] })
const courseProgressList = computed(() => analyticsData.value?.course_progress || [])
const courseOptions = computed(() => analyticsData.value?.course_options || [])
const recentActivities = computed(() => analyticsData.value?.recent_activities || [])
const learningStreak = computed(() => analyticsData.value?.learning_streak || { current_streak: 0, best_streak: 0, best_streak_date: '—', days: [] })
const learningInsights = computed(() => analyticsData.value?.insights || null)

const hasAnyStudyTime = computed(() => (summary.value.total_seconds || 0) > 0)

const rangeOptions = [
  { key: '7d', labelEn: '7D', labelKm: '៧ ថ្ងៃ' },
  { key: '30d', labelEn: '30D', labelKm: '៣០ ថ្ងៃ' },
  { key: '90d', labelEn: '90D', labelKm: '៩០ ថ្ងៃ' },
  { key: 'this_month', labelEn: 'Month', labelKm: 'ខែនេះ' },
  { key: 'all', labelEn: 'All', labelKm: 'ទាំងអស់' },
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
const selectedGranularity = ref<'daily' | 'weekly' | 'monthly'>(
  props.filters?.granularity === 'weekly' || props.filters?.granularity === 'monthly' ? props.filters.granularity : 'daily'
)
const selectedCourseId = ref<string>(
  props.filters?.course_id ? String(props.filters.course_id) : 'all'
)
const selectedFrom = ref(props.filters?.from || '')
const selectedTo = ref(props.filters?.to || '')
const isFiltering = ref(false)
const loadError = ref<string | null>(null)
const isReportModalOpen = ref(false)
const showChartTable = ref(false)
const hoveredChartIndex = ref<number | null>(null)
const hoveredBreakdownKey = ref<string | null>(null)
const selectedBreakdownKey = ref<string | null>(null)
const hoveredHeatmapCell = ref<HeatmapCell | null>(null)
const activityTypeFilter = ref<'all' | 'Lesson' | 'Document' | 'Quiz' | 'Assignment' | 'Other' | 'Practice'>('all')
const showAllActivities = ref(false)
const activeBottomTab = ref<'courses' | 'activities'>('courses')

watch(() => props.analytics, (analytics) => {
  if (analytics) analyticsData.value = analytics
}, { deep: false })

watch(() => props.filters, (f) => {
  if (!f) return
  selectedRange.value = f.range || '7d'
  selectedGranularity.value = f.granularity === 'weekly' || f.granularity === 'monthly' ? f.granularity : 'daily'
  selectedCourseId.value = f.course_id ? String(f.course_id) : 'all'
  selectedFrom.value = f.from || ''
  selectedTo.value = f.to || ''
}, { deep: true })

const buildQueryParams = (range: string, granularity: 'daily' | 'weekly' | 'monthly', courseId: string, from = selectedFrom.value, to = selectedTo.value) => {
  const params: Record<string, string> = { range, granularity }
  if (range === 'custom' && from && to) {
    params.from = from
    params.to = to
  }
  if (courseId && courseId !== 'all') {
    params.course_id = courseId
  }
  return params
}

const prefetchFilter = (range: string, granularity: 'daily' | 'weekly' | 'monthly', courseId = selectedCourseId.value) => {
  try {
    router.prefetch('/student/progress/learning-time', {
      data: buildQueryParams(range, granularity, courseId),
      only: ['analytics', 'filters'],
    }, { cacheFor: '2m' })
  } catch {}
}

const applyFilters = (range: string, granularity: 'daily' | 'weekly' | 'monthly', courseId: string, from = selectedFrom.value, to = selectedTo.value) => {
  selectedRange.value = range
  selectedGranularity.value = granularity
  selectedCourseId.value = courseId
  selectedFrom.value = from
  selectedTo.value = to
  hoveredChartIndex.value = null
  loadError.value = null
  isFiltering.value = true

  router.get('/student/progress/learning-time', buildQueryParams(range, granularity, courseId, from, to), {
    only: ['analytics', 'filters'],
    preserveScroll: true,
    preserveState: true,
    replace: true,
    onError: () => {
      loadError.value = isKhmer.value
        ? 'មិនអាចផ្ទុកទិន្នន័យម៉ោងសិក្សាបានទេ។ សូមព្យាយាមម្តងទៀត។'
        : 'Unable to load learning time data. Please try again.'
    },
    onFinish: () => {
      isFiltering.value = false
    },
  })
}

const setRange = (range: string) => {
  if (selectedRange.value === range && !loadError.value) return
  applyFilters(range, selectedGranularity.value, selectedCourseId.value)
}

const setGranularity = (granularity: 'daily' | 'weekly' | 'monthly') => {
  if (selectedGranularity.value === granularity && !loadError.value) return
  applyFilters(selectedRange.value, granularity, selectedCourseId.value)
}

const applyCustomRange = () => {
  if (!selectedFrom.value || !selectedTo.value) {
    loadError.value = isKhmer.value
      ? 'សូមជ្រើសរើសថ្ងៃចាប់ផ្តើម និងថ្ងៃបញ្ចប់។'
      : 'Choose both a start date and an end date.'
    return
  }
  if (selectedFrom.value > selectedTo.value) {
    loadError.value = isKhmer.value
      ? 'ថ្ងៃចាប់ផ្តើមត្រូវតែនៅមុនថ្ងៃបញ្ចប់។'
      : 'The start date must be on or before the end date.'
    return
  }
  const fromDate = new Date(`${selectedFrom.value}T00:00:00`)
  const toDate = new Date(`${selectedTo.value}T00:00:00`)
  if ((toDate.getTime() - fromDate.getTime()) / 86400000 > 365) {
    loadError.value = isKhmer.value
      ? 'អាចជ្រើសរើសរយៈពេលបានដល់ ៣៦៦ ថ្ងៃប៉ុណ្ណោះ។'
      : 'Custom ranges can cover up to 366 days.'
    return
  }
  applyFilters('custom', selectedGranularity.value, selectedCourseId.value)
}

const formatDuration = (seconds: number) => {
  const safe = Math.max(0, Math.floor(Number(seconds) || 0))
  const hours = Math.floor(safe / 3600)
  const minutes = Math.floor((safe % 3600) / 60)
  return `${hours}h ${String(minutes).padStart(2, '0')}m`
}

let refreshTimer: ReturnType<typeof setInterval> | null = null
const refreshAnalytics = async () => {
  if (typeof document !== 'undefined' && document.visibilityState !== 'visible') return
  try {
    const query = new URLSearchParams(buildQueryParams(selectedRange.value, selectedGranularity.value, selectedCourseId.value))
    const response = await fetch(`/api/student/learning-time/overview?${query.toString()}`, {
      credentials: 'same-origin',
      headers: { Accept: 'application/json' },
    })
    if (!response.ok) throw new Error(`HTTP ${response.status}`)
    const payload = await response.json()
    if (payload?.ok && payload?.data) analyticsData.value = payload.data
  } catch {
    // Keep the last server-rendered analytics visible when a background refresh fails.
  }
}

onMounted(() => {
  refreshTimer = setInterval(() => { void refreshAnalytics() }, 60_000)
})
onUnmounted(() => {
  if (refreshTimer) clearInterval(refreshTimer)
})

const handleCourseFilterChange = (event: Event) => {
  const val = (event.target as HTMLSelectElement).value || 'all'
  applyFilters(selectedRange.value, selectedGranularity.value, val)
}

const retryLoad = () => {
  applyFilters(selectedRange.value, selectedGranularity.value, selectedCourseId.value)
}

// Accessible chart description for screen readers
const chartAriaLabel = computed(() => {
  const rangeTxt = summary.value.date_range_label || selectedRange.value
  const totalTxt = summary.value.total_study_time || '0h 00m'
  return isKhmer.value
    ? `ក្រាហ្វម៉ោងសិក្សាសម្រាប់ ${rangeTxt} សរុប ${totalTxt}`
    : `Learning time chart for ${rangeTxt}, total ${totalTxt}`
})

// Dynamic Y-Axis labels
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

// Dynamic X-Axis labels (up to 7 evenly spaced labels)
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
const chartSvgPoints = computed<ChartPoint[]>(() => {
  const pts = trendPoints.value
  if (!pts || pts.length === 0) return []
  const width = 520
  const height = 160
  const paddingX = 12
  const paddingY = 12
  const usableW = width - paddingX * 2
  const usableH = height - paddingY * 2

  const maxH = maxAxisHours.value
  const stepX = pts.length === 1 ? 0 : usableW / (pts.length - 1)

  return pts.map((p, idx) => {
    const x = pts.length === 1 ? width / 2 : paddingX + idx * stepX
    const ratio = Math.min(1, Math.max(0, p.hours / maxH))
    const y = paddingY + (1 - ratio) * usableH
    return { ...p, x, y }
  })
})

const chartSvgPath = computed<string>(() => {
  const pts = chartSvgPoints.value
  if (!pts || pts.length === 0) return ''
  if (pts.length === 1) {
    return `M 12,${pts[0].y} L 508,${pts[0].y}`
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
  const baseLine = 148
  if (pts.length === 1) {
    return `M 12,${pts[0].y} L 508,${pts[0].y} L 508,${baseLine} L 12,${baseLine} Z`
  }
  return `${chartSvgPath.value} L ${pts[pts.length - 1].x},${baseLine} L ${pts[0].x},${baseLine} Z`
})

const hoveredChartPoint = computed<ChartPoint | null>(() => {
  if (hoveredChartIndex.value === null) return null
  return chartSvgPoints.value[hoveredChartIndex.value] || null
})

// Dynamic Donut Segments (circumference = 100 for r = 15.915)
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
  const key = hoveredBreakdownKey.value || selectedBreakdownKey.value
  if (!key) return null
  return activityBreakdown.value.find(a => (a.key || String(a.id)) === key) || null
})

const toggleBreakdown = (key: string) => {
  selectedBreakdownKey.value = selectedBreakdownKey.value === key ? null : key
}

// Filtered recent activities
const filteredActivities = computed(() => {
  if (activityTypeFilter.value === 'all') return recentActivities.value
  return recentActivities.value.filter(a => a.type === activityTypeFilter.value)
})

const uniqueActivities = computed(() => {
  const seen = new Set<string>()
  const out: ActivityItem[] = []
  for (const item of filteredActivities.value) {
    const key = `${item.type}|${(item.title_kh || item.title || '').trim().toLowerCase()}`
    if (seen.has(key)) continue
    seen.add(key)
    out.push(item)
  }
  return out
})

const visibleActivities = computed(() => {
  if (showAllActivities.value) return filteredActivities.value
  return uniqueActivities.value.slice(0, 4)
})

const activityTypeCounts = computed(() => ({
  all: recentActivities.value.length,
  Lesson: recentActivities.value.filter(a => a.type === 'Lesson').length,
  Document: recentActivities.value.filter(a => a.type === 'Document').length,
  Quiz: recentActivities.value.filter(a => a.type === 'Quiz').length,
  Assignment: recentActivities.value.filter(a => a.type === 'Assignment').length,
  Other: recentActivities.value.filter(a => a.type === 'Other').length,
  Practice: recentActivities.value.filter(a => a.type === 'Practice').length,
}))

const activityTypeLabel = (type: string) => {
  if (!isKhmer.value) return type
  if (type === 'Lesson') return 'មេរៀន'
  if (type === 'Document') return 'ឯកសារ'
  if (type === 'Quiz') return 'តេស្ត'
  if (type === 'Assignment') return 'កិច្ចការ'
  if (type === 'Other') return 'ផ្សេងៗ'
  if (type === 'Practice') return 'អនុវត្ត'
  return type
}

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
  return 'bg-slate-100 dark:bg-student-raised text-slate-600 dark:text-slate-300 border-slate-200/80 dark:border-student-line'
}

// Heatmap level color helper (harmonious Light & Dark Mode)
const getHeatmapColor = (level: number) => {
  switch (level) {
    case 4:
      return 'bg-[#2f6355] border-[#2f6355] text-white dark:bg-[#a2c8ba] dark:border-[#a2c8ba] dark:text-[#23473d]'
    case 3:
      return 'bg-[#477d6d] border-[#477d6d] text-white dark:bg-[#6eaa92] dark:border-[#6eaa92] dark:text-[#152e25]'
    case 2:
      return 'bg-[#a2c8ba] border-[#93bbaa] text-[#23473d] dark:bg-[#426c5c] dark:border-[#507e6c] dark:text-[#f3fff9]'
    case 1:
      return 'bg-[#e3efea] border-[#cedfd6] text-[#305949] dark:bg-[#294538] dark:border-[#3a5c49] dark:text-[#c8e6d5]'
    default:
      return 'bg-slate-100/90 dark:bg-student-raised border-slate-200/70 dark:border-student-line text-slate-500 dark:text-slate-400'
  }
}

const exportReportCsv = () => {
  const rows: string[][] = [
    ['Learning Time Report', summary.value.date_range_label || ''],
    ['Today', summary.value.today_study_time || '0h 00m'],
    ['This Week', summary.value.this_week_study_time || '0h 00m'],
    ['Total Study Time (Selected Range)', summary.value.total_study_time],
    ['Learning Streak (Days)', String(learningStreak.value.current_streak)],
    ['Completed Lessons', String(summary.value.completed_lessons || 0)],
    [],
    ['Course', 'Learning Time', 'Completed/Total Lessons', 'Progress %', 'Last Accessed', 'Status'],
    ...courseProgressList.value.map(c => [
      c.title,
      c.learning_time,
      `${c.completed_lessons}/${c.total_lessons}`,
      `${c.progress_percent}%`,
      c.last_accessed,
      c.status,
    ]),
    [],
    ['Date', 'Hours', 'Duration'],
    ...trendPoints.value.map(p => [p.label, String(p.hours), p.duration]),
  ]

  const csv = rows
    .map(r => r.map(v => `"${String(v ?? '').replace(/"/g, '""')}"`).join(','))
    .join('\n')

  const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' })
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = `learning-time-${selectedRange.value}-${selectedGranularity.value}.csv`
  link.click()
  window.setTimeout(() => URL.revokeObjectURL(url), 1000)
}

const printReport = () => {
  if (typeof window !== 'undefined') window.print()
}
</script>

<template>
  <StudentLayout :title="isKhmer ? 'ម៉ោងសិក្សា និងវឌ្ឍនភាព — Learning Time' : 'Learning Progress — Learning Time'">
    <div class="progress-page space-y-4 max-w-7xl mx-auto pb-20">

      <!-- ================= 1. COMPACT HEADER: FOCAL TOTAL + BADGES + FILTERS ================= -->
      <div class="rounded-2xl bg-white dark:bg-student-panel border border-slate-200 dark:border-student-line p-4 sm:p-5 space-y-4">
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-5">
          <div class="min-w-0">
            <h1 class="text-xl sm:text-2xl font-semibold text-slate-900 dark:text-white">
              {{ isKhmer ? 'ម៉ោងសិក្សា និងវឌ្ឍនភាព' : 'Learning Time & Progress' }}
            </h1>
          </div>

          <div class="flex flex-wrap items-center gap-x-6 gap-y-3 shrink-0">
            <div>
              <p class="text-xs text-slate-600 dark:text-slate-300">
                {{ isKhmer ? 'ម៉ោងសិក្សាសរុប' : 'Total study time' }}
              </p>
              <p class="text-[30px] sm:text-[32px] font-semibold tabular-nums text-slate-900 dark:text-white leading-tight mt-1">
                {{ summary.total_study_time }}
              </p>
              <p
                v-if="summary.time_trend"
                class="text-xs tabular-nums mt-1"
                :class="summary.time_trend_positive ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400'"
              >
                {{ isKhmer && summary.time_trend_kh ? summary.time_trend_kh : summary.time_trend }}
              </p>
            </div>
            <div class="space-y-2 text-xs text-slate-600 dark:text-slate-300">
              <div class="flex items-center gap-2 text-slate-800 dark:text-slate-100">
                <Flame class="w-4 h-4 text-amber-600 dark:text-amber-400" />
                <span class="font-medium tabular-nums">{{ learningStreak.current_streak }} {{ isKhmer ? 'ថ្ងៃជាប់គ្នា' : 'day streak' }}</span>
              </div>
              <div class="flex items-center gap-2 tabular-nums">
                <Calendar class="w-4 h-4 text-slate-500 dark:text-slate-400" />
                <span>{{ summary.date_range_label || '—' }}</span>
              </div>
              <button
                type="button"
                @click="isReportModalOpen = true"
                class="inline-flex items-center gap-2 py-1 text-[#7045F5] dark:text-violet-300 hover:underline underline-offset-4 transition-colors cursor-pointer rounded-full"
              >
                <BarChart3 class="w-4 h-4" />
                <span>{{ isKhmer ? 'របាយការណ៍' : 'Report' }}</span>
              </button>
            </div>
          </div>
        </div>

        <!-- Compact filter row: course select on the left, time-range tabs on the right -->
        <div class="relative pt-3 border-t border-slate-100 dark:border-student-line flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
          <div class="flex items-center gap-2 min-w-0">
            <Filter class="w-4 h-4 text-slate-500 dark:text-slate-400 shrink-0" />
            <label for="course-filter-select" class="sr-only">
              {{ isKhmer ? 'ជ្រើសរើសវគ្គសិក្សា' : 'Filter by course' }}
            </label>
            <div class="relative min-w-[180px] sm:min-w-[210px] max-w-xs">
              <select
                id="course-filter-select"
                :value="selectedCourseId"
                @change="handleCourseFilterChange"
                class="w-full appearance-none pl-3 pr-8 py-1.5 min-h-9 rounded-full bg-white dark:bg-student-canvas border border-slate-200/80 dark:border-student-line hover:border-indigo-300 dark:hover:border-indigo-500/60 text-xs font-semibold text-slate-700 dark:text-slate-100 focus:outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/15 transition-all cursor-pointer"
              >
                <option value="all" class="bg-white dark:bg-student-panel text-slate-900 dark:text-slate-100">{{ isKhmer ? 'គ្រប់វគ្គសិក្សាទាំងអស់' : 'All Enrolled Courses' }}</option>
                <option
                  v-for="c in courseOptions"
                  :key="c.id"
                  :value="String(c.id)"
                  class="bg-white dark:bg-student-panel text-slate-900 dark:text-slate-100"
                >
                  {{ isKhmer && c.title_kh ? c.title_kh : c.title }}
                </option>
              </select>
              <ChevronDown class="w-3.5 h-3.5 text-slate-500 dark:text-slate-300 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
            </div>
            <button
              v-if="selectedCourseId !== 'all' || selectedRange !== '7d' || selectedGranularity !== 'daily'"
              type="button"
              @click="applyFilters('7d', 'daily', 'all')"
              class="px-2 py-0.5 rounded-full text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-950/50 transition-colors cursor-pointer shrink-0"
            >
              {{ isKhmer ? 'កំណត់ឡើងវិញ' : 'Reset' }}
            </button>
          </div>

          <div class="inline-flex flex-wrap max-w-full items-center bg-slate-100/90 dark:bg-student-canvas border border-slate-200/80 dark:border-student-line rounded-full p-0.5 self-start sm:self-auto">
            <button
              v-for="r in rangeOptions"
              :key="r.key"
              type="button"
              @mouseenter="prefetchFilter(r.key, selectedGranularity)"
              @click="setRange(r.key)"
              :aria-pressed="selectedRange.toLowerCase() === r.key"
              :class="[
                selectedRange.toLowerCase() === r.key
                  ? 'bg-[#7045F5] text-white'
                  : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white',
                'px-2.5 py-1.5 min-h-9 rounded-full text-xs font-medium transition-colors cursor-pointer'
              ]"
            >
              {{ isKhmer ? r.labelKm : r.labelEn }}
            </button>
          </div>
        </div>

        <div class="flex flex-wrap items-end justify-end gap-2 pt-1">
          <label class="grid gap-1 text-[11px] text-slate-600 dark:text-slate-300">
            <span>{{ isKhmer ? 'ចាប់ពីថ្ងៃ' : 'From' }}</span>
            <input v-model="selectedFrom" type="date" class="min-h-9 rounded-xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-canvas px-2.5 text-xs text-slate-800 dark:text-slate-100" />
          </label>
          <label class="grid gap-1 text-[11px] text-slate-600 dark:text-slate-300">
            <span>{{ isKhmer ? 'ដល់ថ្ងៃ' : 'To' }}</span>
            <input v-model="selectedTo" type="date" class="min-h-9 rounded-xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-canvas px-2.5 text-xs text-slate-800 dark:text-slate-100" />
          </label>
          <button type="button" @click="applyCustomRange" class="min-h-9 rounded-full bg-[#7045F5] px-3.5 text-xs font-semibold text-white hover:bg-violet-600 transition-colors">
            {{ isKhmer ? 'ជ្រើសរើសរយៈពេល' : 'Apply dates' }}
          </button>
        </div>
      </div>

      <!-- ================= ERROR STATE WITH RETRY ================= -->
      <div
        v-if="loadError"
        role="alert"
        class="rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 p-3.5 flex flex-wrap items-center justify-between gap-3"
      >
        <div class="flex items-center gap-2.5 text-rose-700 dark:text-rose-300 text-xs font-semibold">
          <AlertCircle class="w-4 h-4 shrink-0" />
          <span>{{ loadError }}</span>
        </div>
        <button
          type="button"
          @click="retryLoad"
          class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-rose-600 hover:bg-rose-500 text-white text-xs font-medium transition-colors cursor-pointer"
        >
          <RefreshCw class="w-3.5 h-3.5" />
          <span>{{ isKhmer ? 'ព្យាយាមម្តងទៀត' : 'Retry' }}</span>
        </button>
      </div>

      <!-- ================= LOADING SKELETON ================= -->
      <div v-if="isFiltering" class="space-y-4 animate-pulse" aria-busy="true" :aria-label="isKhmer ? 'កំពុងផ្ទុកទិន្នន័យ...' : 'Loading analytics...'">
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-4">
          <div class="xl:col-span-5 h-60 rounded-2xl bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line"></div>
          <div class="xl:col-span-3 h-60 rounded-2xl bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line"></div>
          <div class="xl:col-span-4 h-60 rounded-2xl bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line"></div>
        </div>
        <div class="h-52 rounded-2xl bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line"></div>
      </div>

      <!-- ================= MAIN CONTENT ================= -->
      <template v-else>
        <!-- ================= 2. THREE-COLUMN ANALYTICS CARDS ================= -->
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-12 gap-4 items-stretch">

          <!-- Card A: Study Time Line Chart -->
          <div class="md:col-span-2 xl:col-span-5 bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line rounded-2xl p-4 sm:p-5 flex flex-col gap-4 h-full min-w-0 shadow-sm shadow-slate-200/30 dark:shadow-black/10">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 dark:border-student-line pb-3">
              <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-9 h-9 rounded-xl border border-indigo-100 dark:border-indigo-400/15 bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-300 flex items-center justify-center shrink-0">
                  <TrendingUp class="w-4 h-4" aria-hidden="true" />
                </span>
                <h2 class="text-[15px] font-semibold text-slate-900 dark:text-white">
                  {{ isKhmer ? 'ម៉ោងសិក្សាតាមថ្ងៃ' : 'Learning Time Per Day' }}
                </h2>
              </div>

              <div class="flex items-center gap-1.5">
                <div class="inline-flex items-center bg-slate-100 dark:bg-student-canvas border border-slate-200/80 dark:border-student-line rounded-full p-0.5 shrink-0">
                  <button
                  v-for="g in (['daily', 'weekly', 'monthly'] as const)"
                    :key="g"
                    type="button"
                    @mouseenter="prefetchFilter(selectedRange, g)"
                    @click="setGranularity(g)"
                    :aria-pressed="selectedGranularity === g"
                    :class="[
                      selectedGranularity === g
                        ? 'bg-[#7045F5] text-white font-medium shadow-xs'
                        : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white',
                      'px-2 py-0.5 rounded-full text-xs transition-all cursor-pointer'
                    ]"
                  >
                    {{ isKhmer ? (g === 'daily' ? 'ថ្ងៃ' : g === 'weekly' ? 'សប្តាហ៍' : 'ខែ') : (g === 'daily' ? 'Daily' : g === 'weekly' ? 'Weekly' : 'Monthly') }}
                  </button>
                </div>

                <button
                  type="button"
                  @click="showChartTable = !showChartTable"
                  :aria-pressed="showChartTable"
                  :title="showChartTable ? (isKhmer ? 'មើលជាក្រាហ្វ' : 'View chart') : (isKhmer ? 'មើលជាតារាងទិន្នន័យ' : 'View accessible table')"
                  class="w-7 h-7 rounded-full border flex items-center justify-center transition-colors cursor-pointer"
                  :class="showChartTable
                    ? 'border-indigo-400/70 bg-indigo-50 dark:bg-indigo-500/20 text-indigo-600 dark:text-indigo-300 ring-2 ring-indigo-500/30'
                    : 'border-slate-200/80 dark:border-student-line bg-slate-50 dark:bg-student-canvas text-slate-600 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-indigo-300'"
                >
                  <Table2 class="w-3.5 h-3.5" />
                </button>
              </div>
            </div>

            <!-- Empty State -->
            <div v-if="!hasAnyStudyTime" class="flex-1 min-h-[190px] flex flex-col items-center justify-center text-center px-4 space-y-2">
              <div class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 border border-indigo-100 dark:border-indigo-800/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                <TrendingUp class="w-5 h-5" />
              </div>
              <p class="text-xs font-medium text-slate-900 dark:text-white">
                {{ isKhmer ? 'មិនទាន់មានទិន្នន័យម៉ោងសិក្សាក្នុងរយៈពេលនេះទេ' : 'No learning time recorded in this period yet' }}
              </p>
              <p class="text-xs text-slate-600 dark:text-slate-300 max-w-xs">
                {{ isKhmer ? 'ចាប់ផ្តើមមើលមេរៀន ឬធ្វើតេស្តដើម្បីកត់ត្រាម៉ោងសិក្សារបស់អ្នក។' : 'Watch a lesson or complete a quiz to track your study hours.' }}
              </p>
              <Link
                href="/student/my-courses/enrolled"
                class="mt-1 inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full bg-[#7045F5] hover:from-[#5558e6] hover:to-[#6d28d9] text-white text-xs font-medium shadow-sm transition-all"
              >
                <span>{{ isKhmer ? 'ចូលរៀនឥឡូវនេះ' : 'Start Learning' }}</span>
                <ArrowRight class="w-3.5 h-3.5" />
              </Link>
            </div>

            <!-- Accessible Table Alternative -->
            <div v-else-if="showChartTable" class="flex-1 min-h-[190px] max-h-[220px] overflow-y-auto custom-scrollbar">
              <table class="w-full text-left text-xs">
                <caption class="sr-only">{{ chartAriaLabel }}</caption>
                <thead class="text-xs text-slate-600 dark:text-slate-300 border-b border-slate-100 dark:border-student-line sticky top-0 bg-white dark:bg-student-panel">
                  <tr>
                    <th class="py-1.5 px-2">{{ isKhmer ? 'កាលបរិច្ឆេទ' : 'Date' }}</th>
                    <th class="py-1.5 px-2 text-right">{{ isKhmer ? 'រយៈពេល' : 'Duration' }}</th>
                    <th class="py-1.5 px-2 text-right">{{ isKhmer ? 'ម៉ោង' : 'Hours' }}</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-student-line/60 font-sans">
                  <tr v-for="(pt, idx) in trendPoints" :key="idx">
                    <td class="py-1.5 px-2 font-sans font-medium text-slate-700 dark:text-slate-200">{{ pt.label }}</td>
                    <td class="py-1.5 px-2 text-right font-medium text-slate-900 dark:text-white">{{ pt.duration }}</td>
                    <td class="py-1.5 px-2 text-right text-slate-600 dark:text-slate-300">{{ pt.hours }}h</td>
                  </tr>
                </tbody>
              </table>
            </div>

            <!-- Interactive SVG Area Chart -->
            <div v-else class="relative w-full flex-1 min-h-[190px] pt-2 flex flex-col">
              <div
                v-if="hoveredChartPoint"
                class="absolute top-0 right-1 z-20 inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full bg-slate-900/95 dark:bg-student-canvas text-white border border-indigo-500/40 shadow-lg text-xs pointer-events-none"
              >
                <span class="w-2 h-2 rounded-full bg-indigo-400"></span>
                <span class="font-semibold text-slate-200">{{ hoveredChartPoint.label }}</span>
                <span class="font-sans font-medium text-indigo-300 tabular-nums">{{ hoveredChartPoint.duration }}</span>
              </div>

              <div class="absolute left-0 top-2 bottom-6 flex flex-col justify-between text-xs text-slate-600 dark:text-slate-300 font-sans tabular-nums select-none pointer-events-none">
                <span v-for="yl in yAxisLabels" :key="yl">{{ yl }}</span>
              </div>

              <div class="ml-8 h-full relative flex flex-col">
                <div class="relative flex-1" @mouseleave="hoveredChartIndex = null">
                  <div class="absolute inset-x-0 top-[7.5%] bottom-[7.5%] flex flex-col justify-between pointer-events-none">
                    <div v-for="n in 5" :key="n" class="w-full border-b border-dashed border-slate-200/80 dark:border-student-line"></div>
                  </div>

                  <svg
                    role="img"
                    :aria-label="chartAriaLabel"
                    class="w-full h-full overflow-visible"
                    viewBox="0 0 520 160"
                    preserveAspectRatio="none"
                  >
                    <defs>
                      <linearGradient id="learningTimeAreaGrad" x1="0%" y1="0%" x2="0%" y2="100%">
                        <stop offset="0%" stop-color="#7045F5" stop-opacity="0.12" />
                        <stop offset="100%" stop-color="#6366f1" stop-opacity="0.0" />
                      </linearGradient>
                    </defs>

                    <path :d="chartSvgAreaPath" fill="url(#learningTimeAreaGrad)" />
                    <path
                      :d="chartSvgPath"
                      fill="none"
                      stroke="#7045F5"
                      stroke-width="2.5"
                      vector-effect="non-scaling-stroke"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                    />
                  </svg>

                  <div
                    v-if="hoveredChartPoint"
                    class="absolute top-[7.5%] bottom-[7.5%] w-px border-l border-dashed border-indigo-400/70 pointer-events-none transition-all duration-75"
                    :style="{ left: `${(hoveredChartPoint.x / 520) * 100}%` }"
                  ></div>

                  <button
                    v-for="(pt, idx) in chartSvgPoints"
                    :key="idx"
                    type="button"
                    @mouseenter="hoveredChartIndex = idx"
                    @focus="hoveredChartIndex = idx"
                    @click="hoveredChartIndex = hoveredChartIndex === idx ? null : idx"
                    :aria-label="`${pt.label}: ${pt.duration}`"
                    class="absolute inset-y-0 -translate-x-1/2 w-7 bg-transparent cursor-pointer focus:outline-none group/pt"
                    :style="{ left: `${(pt.x / 520) * 100}%` }"
                  >
                    <span
                      class="absolute left-1/2 -translate-x-1/2 -translate-y-1/2 rounded-full transition-all duration-150"
                      :class="hoveredChartIndex === idx
                        ? 'w-3.5 h-3.5 bg-indigo-500 dark:bg-indigo-400 ring-4 ring-indigo-500/25 shadow-sm'
                        : 'w-2.5 h-2.5 bg-white dark:bg-student-panel border-2 border-indigo-500 dark:border-indigo-400'"
                      :style="{ top: `${(pt.y / 160) * 100}%` }"
                    ></span>
                  </button>
                </div>

                <div class="w-full flex justify-between text-xs text-slate-600 dark:text-slate-300 font-sans tabular-nums pt-1.5">
                  <span v-for="(lbl, idx) in xAxisLabels" :key="idx" class="truncate">{{ lbl }}</span>
                </div>
              </div>
            </div>

            <div class="pt-2.5 border-t border-slate-100 dark:border-student-line flex items-center justify-between gap-3 text-xs text-slate-600 dark:text-slate-300">
              <div class="flex items-center gap-1.5 truncate">
                <span>{{ isKhmer ? 'មធ្យមប្រចាំថ្ងៃ:' : 'Daily Avg:' }}</span>
                <strong class="font-sans font-medium text-slate-900 dark:text-white tabular-nums">{{ summary.daily_average || '0h 00m' }}</strong>
              </div>
              <div class="flex items-center gap-1.5 truncate">
                <span>{{ isKhmer ? 'ថ្ងៃខ្ពស់បំផុត:' : 'Peak Day:' }}</span>
                <strong class="font-sans font-medium text-indigo-600 dark:text-indigo-300 tabular-nums">{{ summary.peak_day || '0h 00m' }}</strong>
              </div>
            </div>
          </div>

          <!-- Card B: Study Time by Activity Donut -->
          <div class="md:col-span-1 xl:col-span-3 bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line rounded-2xl p-4 sm:p-5 flex flex-col gap-4 h-full min-w-0 shadow-sm shadow-slate-200/30 dark:shadow-black/10">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 dark:border-student-line pb-3">
              <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-9 h-9 rounded-xl border border-violet-100 dark:border-violet-400/15 bg-violet-50 dark:bg-violet-500/10 text-violet-600 dark:text-violet-300 flex items-center justify-center shrink-0">
                  <PieChart class="w-4 h-4" aria-hidden="true" />
                </span>
                <h2 class="text-[15px] font-semibold text-slate-900 dark:text-white">
                  {{ isKhmer ? 'ម៉ោងសិក្សាតាមប្រភេទ' : 'Study Time by Activity' }}
                </h2>
              </div>
            </div>

            <div class="flex flex-col items-center gap-3 flex-1 justify-center">
              <div class="relative w-32 h-32 flex items-center justify-center shrink-0">
                <svg class="w-32 h-32 -rotate-90 transform" viewBox="0 0 42 42" role="img" :aria-label="isKhmer ? 'ក្រាហ្វប្រភេទសកម្មភាពសិក្សា' : 'Activity breakdown chart'">
                  <circle cx="21" cy="21" r="15.915" fill="none" class="stroke-slate-100 dark:stroke-[#282a2c]" stroke-width="4.4" />
                  <circle
                    v-for="seg in donutSegments"
                    :key="seg.id"
                    cx="21"
                    cy="21"
                    r="15.915"
                    fill="none"
                    :stroke="seg.color"
                    :stroke-width="(hoveredBreakdownKey || selectedBreakdownKey) === (seg.key || String(seg.id)) ? '5.4' : '4.4'"
                    :stroke-dasharray="seg.dashArray"
                    :stroke-dashoffset="seg.dashOffset"
                    class="transition-all duration-300 cursor-pointer"
                    @mouseenter="hoveredBreakdownKey = seg.key || String(seg.id)"
                    @mouseleave="hoveredBreakdownKey = null"
                    @click="toggleBreakdown(seg.key || String(seg.id))"
                  />
                </svg>
                <div class="absolute inset-0 flex flex-col items-center justify-center text-center pointer-events-none px-3" aria-live="polite">
                  <span class="text-xs font-semibold text-slate-900 dark:text-white tabular-nums leading-tight">
                    {{ activeDonutItem ? activeDonutItem.duration : summary.total_study_time }}
                  </span>
                  <span class="text-[11px] text-slate-600 dark:text-slate-300 mt-0.5">
                    {{ activeDonutItem
                      ? `${activeDonutItem.percentage}%`
                      : (isKhmer ? 'ម៉ោងសរុប' : 'Total') }}
                  </span>
                </div>
              </div>

              <div class="w-full space-y-1.5">
                <button
                  v-for="act in activityBreakdown"
                  :key="act.id"
                  @mouseenter="hoveredBreakdownKey = act.key || String(act.id)"
                  @mouseleave="hoveredBreakdownKey = null"
                  @focus="hoveredBreakdownKey = act.key || String(act.id)"
                  @blur="hoveredBreakdownKey = null"
                  @keydown.esc="hoveredBreakdownKey = null"
                  @click="toggleBreakdown(act.key || String(act.id))"
                  :aria-label="`${isKhmer && act.name_kh ? act.name_kh : act.name}: ${act.duration} (${act.percentage}%)`"
                  :aria-pressed="selectedBreakdownKey === (act.key || String(act.id))"
                  type="button"
                  class="w-full flex items-center justify-between gap-2 px-2 py-1 rounded-lg text-left transition-colors cursor-pointer"
                  :class="(hoveredBreakdownKey || selectedBreakdownKey) === (act.key || String(act.id)) ? 'bg-slate-50 dark:bg-student-raised' : 'hover:bg-slate-50/70 dark:hover:bg-student-raised/50'"
                >
                  <div class="flex items-center gap-1.5 min-w-0">
                    <span class="w-2 h-2 rounded-full shrink-0 shadow-2xs" :style="{ backgroundColor: act.color }"></span>
                    <span class="text-xs text-slate-700 dark:text-slate-200 font-semibold truncate">
                      {{ isKhmer && act.name_kh ? act.name_kh : act.name }}
                    </span>
                  </div>
                  <div class="flex items-center gap-1.5 shrink-0 tabular-nums font-sans">
                    <span class="text-xs text-slate-600 dark:text-slate-300">{{ act.duration }}</span>
                    <span class="text-xs font-medium text-slate-900 dark:text-white w-8 text-right">{{ act.percentage }}%</span>
                  </div>
                </button>
              </div>
            </div>
          </div>

          <!-- Card C: Interactive Calendar Heatmap -->
          <div class="md:col-span-1 xl:col-span-4 bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line rounded-2xl p-4 sm:p-5 flex flex-col gap-4 h-full min-w-0 shadow-sm shadow-slate-200/30 dark:shadow-black/10">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 dark:border-student-line pb-3">
              <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-9 h-9 rounded-xl border border-emerald-100 dark:border-emerald-400/15 bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 flex items-center justify-center shrink-0">
                  <CalendarDays class="w-4 h-4" aria-hidden="true" />
                </span>
                <h2 class="text-[15px] font-semibold text-slate-900 dark:text-white">
                  {{ isKhmer ? 'ប្រតិទិនសកម្មភាពសិក្សា' : 'Calendar Heatmap' }}
                </h2>
              </div>
              <span class="text-xs font-semibold text-slate-600 dark:text-slate-300 shrink-0">
                {{ isKhmer ? '៥ សប្តាហ៍ចុងក្រោយ' : 'Last 5 Weeks' }}
              </span>
            </div>

            <div class="relative space-y-2 flex-1" @mouseleave="hoveredHeatmapCell = null">
              <div
                v-if="hoveredHeatmapCell"
                id="heatmap-detail"
                role="status"
                class="pointer-events-none absolute bottom-full left-0 right-0 z-10 mb-2 px-3 py-2 rounded-lg bg-slate-900 dark:bg-student-canvas text-white shadow-sm flex flex-wrap items-center justify-between gap-2 text-xs"
              >
                <span>{{ hoveredHeatmapCell.date }}</span>
                <span class="tabular-nums">
                  {{ hoveredHeatmapCell.duration || `${hoveredHeatmapCell.hours}h` }} · {{ hoveredHeatmapCell.sessions }} {{ isKhmer ? 'ដង' : 'sessions' }}
                </span>
              </div>
              <div class="grid grid-cols-8 text-center text-xs font-medium text-slate-600 dark:text-slate-300">
                <span class="text-left">{{ isKhmer ? 'សប្តាហ៍' : 'Wk' }}</span>
                <span v-for="d in calendarHeatmap.days" :key="d">{{ isKhmer ? (khDayMap[d] || d) : d }}</span>
              </div>

              <div
                v-for="wk in calendarHeatmap.weeks"
                :key="wk.label"
                class="grid grid-cols-8 items-center gap-1 text-center"
              >
                <span class="text-[11px] font-sans text-slate-600 dark:text-slate-300 text-left truncate">{{ wk.label.split('-')[0] }}</span>
                <button
                  v-for="cell in wk.cells"
                  :key="cell.date"
                  type="button"
                  @mouseenter="hoveredHeatmapCell = cell"
                  @focus="hoveredHeatmapCell = cell"
                  @blur="hoveredHeatmapCell = null"
                  @keydown.esc="hoveredHeatmapCell = null"
                  @click="hoveredHeatmapCell = hoveredHeatmapCell?.date === cell.date ? null : cell"
                  :aria-describedby="hoveredHeatmapCell?.date === cell.date ? 'heatmap-detail' : undefined"
                  :aria-label="`${cell.date}: ${cell.duration || `${cell.hours}h`}`"
                  :class="[
                    getHeatmapColor(cell.level),
                    cell.is_today ? 'ring-2 ring-indigo-500 ring-offset-1 ring-offset-white dark:ring-offset-[#1e1f20]' : '',
                    'w-7 h-7 rounded-md border flex items-center justify-center text-[11px] tabular-nums font-medium transition-colors hover:brightness-95 cursor-pointer mx-auto'
                  ]"
                >
                  {{ cell.hours > 0 ? (cell.hours >= 1 ? Math.floor(cell.hours) : '•') : '' }}
                </button>
              </div>
            </div>

            <div class="flex items-center justify-between pt-2.5 border-t border-slate-100 dark:border-student-line text-xs text-slate-600 dark:text-slate-300 font-sans">
              <span>0h</span>
              <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1"><span :class="getHeatmapColor(1)" class="w-2.5 h-2.5 rounded-sm border"></span> &lt;1h</span>
                <span class="inline-flex items-center gap-1"><span :class="getHeatmapColor(2)" class="w-2.5 h-2.5 rounded-sm border"></span> 1h+</span>
                <span class="inline-flex items-center gap-1"><span :class="getHeatmapColor(3)" class="w-2.5 h-2.5 rounded-sm border"></span> 3h+</span>
                <span class="inline-flex items-center gap-1"><span :class="getHeatmapColor(4)" class="w-2.5 h-2.5 rounded-sm border"></span> 5h+</span>
              </div>
            </div>
          </div>
        </div>

        <!-- ================= LEARNING INSIGHTS ================= -->
        <section v-if="learningInsights" class="rounded-2xl bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line p-4 sm:p-5 shadow-sm shadow-slate-200/30 dark:shadow-black/10">
          <div class="flex items-center gap-2.5 mb-3">
            <span class="w-8 h-8 rounded-xl bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 flex items-center justify-center"><Flame class="w-4 h-4" /></span>
            <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ isKhmer ? 'ការយល់ដឹងអំពីការសិក្សា' : 'Learning Insights' }}</h2>
          </div>
          <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5">
            <div class="rounded-xl bg-slate-50 dark:bg-student-panel border border-slate-100 dark:border-student-line p-3">
              <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ isKhmer ? 'ថ្ងៃសកម្មបំផុត' : 'Most active day' }}</p>
              <p class="mt-1 text-sm font-semibold text-slate-900 dark:text-white">{{ learningInsights.most_active_day || (isKhmer ? 'មិនទាន់មានទិន្នន័យ' : 'No activity yet') }}</p>
              <p v-if="learningInsights.most_active_day_seconds" class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ formatDuration(learningInsights.most_active_day_seconds) }}</p>
            </div>
            <div class="rounded-xl bg-slate-50 dark:bg-student-panel border border-slate-100 dark:border-student-line p-3">
              <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ isKhmer ? 'មធ្យមក្នុងមួយថ្ងៃ' : 'Daily average' }}</p>
              <p class="mt-1 text-sm font-semibold text-slate-900 dark:text-white">{{ formatDuration(learningInsights.average_seconds_per_day || 0) }}</p>
            </div>
            <div class="rounded-xl bg-slate-50 dark:bg-student-panel border border-slate-100 dark:border-student-line p-3">
              <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ isKhmer ? 'គោលដៅប្រចាំសប្តាហ៍' : 'Weekly learning goal' }}</p>
              <p class="mt-1 text-sm font-semibold text-slate-900 dark:text-white">
                {{ learningInsights.weekly_goal_hours ? `${learningInsights.weekly_goal_hours}h · ${learningInsights.weekly_goal_progress_percent}%` : (isKhmer ? 'មិនទាន់កំណត់' : 'Not set') }}
              </p>
              <div v-if="learningInsights.weekly_goal_hours" class="mt-2 h-1.5 rounded-full bg-slate-200 dark:bg-[#303235] overflow-hidden"><div class="h-full bg-[#7045F5] rounded-full" :style="{ width: `${learningInsights.weekly_goal_progress_percent}%` }"></div></div>
            </div>
            <div class="rounded-xl bg-slate-50 dark:bg-student-panel border border-slate-100 dark:border-student-line p-3">
              <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ isKhmer ? 'ភាពទៀងទាត់' : 'Learning consistency' }}</p>
              <p class="mt-1 text-sm font-semibold text-slate-900 dark:text-white">{{ learningInsights.consistency_percent || 0 }}%</p>
              <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ learningInsights.active_days || 0 }} / {{ learningInsights.window_days || 0 }} {{ isKhmer ? 'ថ្ងៃសកម្ម' : 'active days' }}</p>
            </div>
          </div>
          <div v-if="learningInsights.courses_requiring_attention?.length" class="mt-3 flex flex-wrap items-center gap-2 text-xs">
            <span class="font-semibold text-amber-700 dark:text-amber-300">{{ isKhmer ? 'វគ្គសិក្សាត្រូវយកចិត្តទុកដាក់៖' : 'Courses needing attention:' }}</span>
            <Link v-for="course in learningInsights.courses_requiring_attention" :key="course.course_id" :href="course.href" class="rounded-full border border-amber-200 dark:border-amber-700/50 bg-amber-50 dark:bg-amber-500/10 px-2.5 py-1 text-amber-800 dark:text-amber-200 hover:underline">
              {{ isKhmer ? course.title_kh : course.title }} · {{ course.last_accessed }}
            </Link>
          </div>
        </section>

        <!-- ================= 3. TABBED COURSE PROGRESS + RECENT ACTIVITY ================= -->
        <section class="bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line rounded-2xl p-4 sm:p-5 shadow-sm shadow-slate-200/30 dark:shadow-black/10">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 dark:border-student-line pb-4">
            <div class="flex items-center gap-3 min-w-0">
              <span class="w-10 h-10 rounded-xl border border-indigo-100 dark:border-indigo-400/15 bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-300 flex items-center justify-center shrink-0">
                <GraduationCap v-if="activeBottomTab === 'courses'" class="w-5 h-5" aria-hidden="true" />
                <Activity v-else class="w-5 h-5" aria-hidden="true" />
              </span>
              <div class="min-w-0">
                <h2 class="text-sm sm:text-base font-semibold text-slate-900 dark:text-white truncate">
                  {{ activeBottomTab === 'courses'
                    ? (isKhmer ? 'វឌ្ឍនភាពតាមវគ្គសិក្សា' : 'Course Progress Breakdown')
                    : (isKhmer ? 'សកម្មភាពសិក្សាថ្មីៗ' : 'Recent Learning Activity') }}
                </h2>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400 truncate">
                  {{ activeBottomTab === 'courses'
                    ? (isKhmer ? 'មើលម៉ោងសិក្សា និងវឌ្ឍនភាពរបស់វគ្គនីមួយៗ' : 'Track study time and progress across your courses')
                    : (isKhmer ? 'មើលមេរៀន Quiz និងការអនុវត្តថ្មីៗ' : 'Review your latest lessons, quizzes, and practice') }}
                </p>
              </div>
            </div>

            <div
              role="tablist"
              :aria-label="isKhmer ? 'វគ្គសិក្សា និងសកម្មភាពសិក្សា' : 'Courses and recent activity'"
              class="inline-flex items-center bg-slate-100/90 dark:bg-student-canvas border border-slate-200/80 dark:border-student-line rounded-full p-1"
            >
              <button
                id="tab-courses"
                type="button"
                role="tab"
                :aria-selected="activeBottomTab === 'courses'"
                aria-controls="panel-courses"
                @click="activeBottomTab = 'courses'"
                :class="[
                  activeBottomTab === 'courses'
                    ? 'bg-white dark:bg-student-raised text-indigo-600 dark:text-indigo-300 shadow-xs font-medium'
                    : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white font-medium',
                  'px-3 py-1.5 rounded-full text-xs transition-all cursor-pointer inline-flex items-center gap-1.5'
                ]"
              >
                <BookOpen class="w-3.5 h-3.5" aria-hidden="true" />
                <span>{{ isKhmer ? 'វគ្គសិក្សា' : 'Courses' }}</span>
                <span class="min-w-5 h-5 px-1 rounded-full bg-slate-100 dark:bg-white/[0.08] flex items-center justify-center text-[10px] opacity-80 tabular-nums">{{ courseProgressList.length }}</span>
              </button>
              <button
                id="tab-activities"
                type="button"
                role="tab"
                :aria-selected="activeBottomTab === 'activities'"
                aria-controls="panel-activities"
                @click="activeBottomTab = 'activities'"
                :class="[
                  activeBottomTab === 'activities'
                    ? 'bg-white dark:bg-student-raised text-indigo-600 dark:text-indigo-300 shadow-xs font-medium'
                    : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white font-medium',
                  'px-3 py-1.5 rounded-full text-xs transition-all cursor-pointer inline-flex items-center gap-1.5'
                ]"
              >
                <Activity class="w-3.5 h-3.5" aria-hidden="true" />
                <span>{{ isKhmer ? 'សកម្មភាពថ្មីៗ' : 'Recent Activity' }}</span>
                <span class="min-w-5 h-5 px-1 rounded-full bg-slate-100 dark:bg-white/[0.08] flex items-center justify-center text-[10px] opacity-80 tabular-nums">{{ recentActivities.length }}</span>
              </button>
            </div>
          </div>

          <!-- TAB 1: COURSE PROGRESS TABLE -->
          <div
            v-if="activeBottomTab === 'courses'"
            id="panel-courses"
            role="tabpanel"
            aria-labelledby="tab-courses"
            class="pt-3"
          >
            <div v-if="courseProgressList.length === 0" class="py-8 text-center space-y-2.5">
              <div class="w-11 h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 border border-indigo-100 dark:border-indigo-800/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center mx-auto">
                <BookOpen class="w-5 h-5" />
              </div>
              <p class="text-[15px] font-semibold text-slate-900 dark:text-white">
                {{ isKhmer ? 'អ្នកមិនទាន់បានចុះឈ្មោះវគ្គសិក្សាណាមួយនៅឡើយទេ' : 'You are not enrolled in any courses yet' }}
              </p>
              <p class="text-xs text-slate-600 dark:text-slate-300 max-w-md mx-auto">
                {{ isKhmer ? 'ចុះឈ្មោះចូលរៀនវគ្គសិក្សាណាមួយ ដើម្បីចាប់ផ្តើមតាមដានម៉ោងសិក្សា និងវឌ្ឍនភាពរបស់អ្នក។' : 'Enroll in a course to start tracking your learning time and lesson completion.' }}
              </p>
              <Link
                href="/student/my-courses/browse"
                class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full bg-[#7045F5] text-white text-xs font-medium shadow-sm hover:opacity-95 transition-all"
              >
                <span>{{ isKhmer ? 'ស្វែងរកវគ្គសិក្សា' : 'Browse Courses' }}</span>
                <ArrowRight class="w-3.5 h-3.5" />
              </Link>
            </div>

            <div v-else class="overflow-x-auto custom-scrollbar rounded-xl border border-slate-100 dark:border-student-line">
              <table class="w-full min-w-[680px] text-left text-[13px] text-slate-700 dark:text-slate-300">
                <thead class="text-xs font-semibold text-slate-600 dark:text-slate-300 border-b border-slate-100 dark:border-student-line bg-slate-50/80 dark:bg-white/[0.025]">
                  <tr>
                    <th class="py-3 px-3">{{ isKhmer ? 'វគ្គសិក្សា' : 'Course' }}</th>
                    <th class="py-3 px-3">{{ isKhmer ? 'ម៉ោងសិក្សា' : 'Learning Time' }}</th>
                    <th class="py-3 px-3 w-44">{{ isKhmer ? 'វឌ្ឍនភាព' : 'Progress' }}</th>
                    <th class="py-3 px-3">{{ isKhmer ? 'ស្ថានភាព' : 'Status' }}</th>
                    <th class="py-3 px-2 w-10"><span class="sr-only">{{ isKhmer ? 'បើកវគ្គ' : 'Open course' }}</span></th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-student-line/70">
                  <tr
                    v-for="c in courseProgressList"
                    :key="c.course_id"
                    @click="router.visit(c.href)"
                    class="hover:bg-indigo-50/40 dark:hover:bg-indigo-500/[0.035] transition-colors group cursor-pointer"
                  >
                    <td class="py-3 px-3">
                      <div class="flex items-center gap-3 min-w-0">
                        <span
                          class="w-10 h-10 rounded-xl border flex items-center justify-center shrink-0 transition-colors"
                          :class="c.status === 'completed'
                            ? 'border-emerald-100 bg-emerald-50 text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300'
                            : 'border-indigo-100 bg-indigo-50 text-indigo-600 dark:border-indigo-500/20 dark:bg-indigo-500/10 dark:text-indigo-300'"
                        >
                          <CheckCircle2 v-if="c.status === 'completed'" class="w-4 h-4" aria-hidden="true" />
                          <BookOpen v-else class="w-4 h-4" aria-hidden="true" />
                        </span>
                        <div class="min-w-0">
                          <Link
                            :href="c.href"
                            prefetch
                            cache-for="30s"
                            @click.stop
                            :title="isKhmer && c.title_kh ? c.title_kh : c.title"
                            class="font-semibold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-300 transition-colors block max-w-[220px] sm:max-w-[360px] truncate"
                          >
                            {{ isKhmer && c.title_kh ? c.title_kh : c.title }}
                          </Link>
                        </div>
                      </div>
                    </td>

                    <td class="py-3 px-3 font-sans font-semibold text-slate-900 dark:text-white tabular-nums whitespace-nowrap">
                      <span class="inline-flex items-center gap-2">
                        <Clock3 class="w-4 h-4 text-slate-400 dark:text-slate-400" aria-hidden="true" />
                        {{ c.learning_time }}
                      </span>
                    </td>

                    <td class="py-3 px-3">
                      <div class="flex items-center gap-2 min-w-[130px]">
                        <div class="flex-1 h-1.5 rounded-full bg-slate-100 dark:bg-student-raised overflow-hidden">
                          <div
                            class="h-full rounded-full transition-all duration-500"
                            :class="c.status === 'completed' ? 'bg-[#477d6d] dark:bg-[#6eaa92]' : 'bg-[#7045F5] dark:bg-violet-400'"
                            :style="{ width: `${c.progress_percent}%` }"
                          ></div>
                        </div>
                        <span class="text-xs font-sans font-medium text-slate-900 dark:text-white tabular-nums w-9 text-right">
                          {{ c.progress_percent }}%
                        </span>
                      </div>
                    </td>

                    <td class="py-3 px-3 whitespace-nowrap">
                      <span
                        :class="courseStatusClass(c.status)"
                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium border"
                      >
                        <CheckCircle2 v-if="c.status === 'completed'" class="w-3 h-3" />
                        <span v-else class="w-1.5 h-1.5 rounded-full" :class="c.status === 'in_progress' ? 'bg-indigo-500 dark:bg-indigo-400' : 'bg-slate-400 dark:bg-slate-500'"></span>
                        <span>{{ courseStatusLabel(c.status) }}</span>
                      </span>
                    </td>

                    <td class="py-2.5 px-2 text-right">
                      <Link
                        :href="c.href"
                        prefetch
                        cache-for="30s"
                        @click.stop
                        class="inline-flex w-8 h-8 rounded-full border border-transparent items-center justify-center text-slate-500 dark:text-slate-400 group-hover:text-indigo-600 dark:group-hover:text-indigo-300 group-hover:bg-white dark:group-hover:bg-[#2a2c30] group-hover:border-slate-200 dark:group-hover:border-[#3b3e42] transition-all"
                        :title="isKhmer ? 'បន្តសិក្សា' : 'Continue course'"
                      >
                        <ArrowUpRight class="w-3.5 h-3.5" />
                      </Link>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- TAB 2: RECENT LEARNING ACTIVITY -->
          <div
            v-else
            id="panel-activities"
            role="tabpanel"
            aria-labelledby="tab-activities"
            class="pt-3 space-y-3"
          >
            <div class="flex flex-wrap items-center justify-between gap-2">
              <p class="text-xs text-slate-600 dark:text-slate-300">
                {{ showAllActivities
                  ? (isKhmer ? 'សកម្មភាពទាំងអស់ក្នុងរយៈពេលនេះ' : 'All activity in this period')
                  : (isKhmer ? 'សកម្មភាពចុងក្រោយៗដែលមិនស្ទួន' : 'Latest unique study activity') }}
              </p>
              <div class="inline-flex items-center gap-1 bg-slate-100/90 dark:bg-student-canvas border border-slate-200/80 dark:border-student-line rounded-full p-0.5">
                <button
                  v-for="ft in (['all', 'Lesson', 'Quiz', 'Practice'] as const)"
                  :key="ft"
                  type="button"
                  @click="activityTypeFilter = ft; showAllActivities = false"
                  :class="[
                    activityTypeFilter === ft
                      ? 'bg-white dark:bg-student-raised text-indigo-600 dark:text-indigo-300 shadow-xs font-medium'
                      : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white font-medium',
                    'px-2 py-0.5 rounded-full text-xs transition-all cursor-pointer inline-flex items-center gap-1'
                  ]"
                >
                  <span>{{ ft === 'all' ? (isKhmer ? 'ទាំងអស់' : 'All') : activityTypeLabel(ft) }}</span>
                  <span class="text-[11px] opacity-70 tabular-nums">{{ activityTypeCounts[ft] }}</span>
                </button>
              </div>
            </div>

            <div v-if="uniqueActivities.length === 0" class="py-8 text-center space-y-2.5">
              <div class="w-11 h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 border border-indigo-100 dark:border-indigo-800/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center mx-auto">
                <BookOpen class="w-5 h-5" />
              </div>
              <p class="text-[15px] font-semibold text-slate-900 dark:text-white">
                {{ isKhmer ? 'មិនទាន់មានសកម្មភាពសិក្សាក្នុងរយៈពេលនេះទេ' : 'No recent learning activities in this period' }}
              </p>
              <p class="text-xs text-slate-600 dark:text-slate-300 max-w-md mx-auto">
                {{ isKhmer ? 'នៅពេលអ្នកមើលវីដេអូមេរៀន ឬធ្វើតេស្ត Quiz ប្រវត្តិសិក្សារបស់អ្នកនឹងបង្ហាញនៅទីនេះ។' : 'Watch lessons or submit quizzes to see your real-time activity log here.' }}
              </p>
            </div>

            <div v-else>
              <div class="divide-y divide-slate-100 dark:divide-student-line/70">
                <div
                  v-for="item in visibleActivities"
                  :key="item.id"
                  @click="router.visit(item.href || '/student/my-courses/enrolled')"
                  class="flex items-center gap-3 py-3 px-2 rounded-xl hover:bg-slate-50/90 dark:hover:bg-student-raised/70 transition-colors group cursor-pointer"
                >
                  <div
                    :class="[
                      item.type === 'Lesson'
                        ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border-indigo-100 dark:border-indigo-800/50'
                        : item.type === 'Quiz'
                          ? 'bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 border-blue-100 dark:border-blue-800/50'
                          : 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 border-emerald-100 dark:border-emerald-800/50',
                      'w-10 h-10 rounded-xl border flex items-center justify-center shrink-0 shadow-xs'
                    ]"
                  >
                    <Play v-if="item.type === 'Lesson'" class="w-3.5 h-3.5 fill-current ml-0.5" />
                    <FileCheck2 v-else-if="item.type === 'Quiz'" class="w-4 h-4" />
                    <Code2 v-else class="w-4 h-4" />
                  </div>

                  <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-1.5 min-w-0">
                      <Link
                        :href="item.href || '/student/my-courses/enrolled'"
                        @click.stop
                        class="font-semibold text-slate-900 dark:text-white text-[13px] group-hover:text-indigo-600 dark:group-hover:text-indigo-300 transition-colors truncate max-w-[180px] sm:max-w-[300px]"
                      >
                        {{ isKhmer && item.title_kh ? item.title_kh : item.title }}
                      </Link>
                      <span
                        class="px-1.5 py-0.5 rounded-md text-[9px] font-medium shrink-0"
                        :class="[
                          item.type === 'Lesson'
                            ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300'
                            : item.type === 'Quiz'
                              ? 'bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300'
                              : 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300'
                        ]"
                      >
                        {{ activityTypeLabel(item.type) }}
                      </span>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-1.5 mt-0.5 text-xs text-slate-600 dark:text-slate-300">
                      <span class="truncate max-w-[180px]">{{ isKhmer && item.course_kh ? item.course_kh : item.course }}</span>
                      <span class="text-slate-300 dark:text-slate-600">·</span>
                      <span class="truncate max-w-[170px]">{{ isKhmer && item.description_kh ? item.description_kh : item.description }}</span>
                      <span class="text-slate-300 dark:text-slate-600">·</span>
                      <span class="inline-flex items-center gap-1 whitespace-nowrap"><Clock3 class="w-3 h-3" aria-hidden="true" />{{ isKhmer && item.time_kh ? item.time_kh : item.time }}</span>
                    </div>
                  </div>

                  <div class="flex items-center gap-2 shrink-0">
                    <span class="inline-flex items-center gap-1.5 font-sans font-semibold text-slate-900 dark:text-white tabular-nums text-xs whitespace-nowrap">
                      <Clock3 class="w-3.5 h-3.5 text-slate-400 dark:text-slate-400" aria-hidden="true" />
                      {{ item.duration }}
                    </span>
                    <span
                      class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-full text-xs font-sans font-medium tabular-nums"
                      :class="item.progress >= 100
                        ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300'
                        : 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300'"
                    >
                      {{ item.progress }}%
                    </span>
                    <Link
                      :href="item.href || '/student/my-courses/enrolled'"
                      @click.stop
                      class="inline-flex w-7 h-7 rounded-full items-center justify-center text-slate-500 dark:text-slate-400 group-hover:text-indigo-600 dark:group-hover:text-indigo-300 group-hover:bg-indigo-50 dark:group-hover:bg-indigo-950/50 transition-colors"
                      :title="isKhmer ? 'បន្តសិក្សា' : 'Open'"
                    >
                      <ArrowUpRight class="w-3.5 h-3.5" />
                    </Link>
                  </div>
                </div>
              </div>

              <div v-if="showAllActivities || filteredActivities.length > visibleActivities.length" class="pt-2.5 text-center border-t border-slate-100 dark:border-student-line">
                <button
                  type="button"
                  @click="showAllActivities = !showAllActivities"
                  :aria-expanded="showAllActivities"
                  class="inline-flex items-center gap-1 px-3.5 py-1 rounded-full text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-950/50 transition-colors cursor-pointer"
                >
                  <span>
                    {{ showAllActivities
                      ? (isKhmer ? 'បង្ហាញតិចជាងមុន' : 'Show less')
                      : (isKhmer ? `មើលទាំងអស់ (${filteredActivities.length})` : `View all (${filteredActivities.length})`) }}
                  </span>
                </button>
              </div>
            </div>
          </div>
        </section>
      </template>

    </div>

    <!-- ================= MODAL: SUMMARY REPORT ================= -->
    <div
      v-if="isReportModalOpen"
      class="report-print-overlay fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4"
      @click="isReportModalOpen = false"
    >
        <div
          class="report-print-content bg-white dark:bg-student-panel border border-slate-200/80 dark:border-student-line rounded-2xl max-w-lg w-full p-5 sm:p-6 space-y-4 shadow-2xl"
          @click.stop
        >
          <div class="border-b border-slate-100 dark:border-student-line pb-3.5 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
              <div class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                <BarChart3 class="w-5 h-5" />
              </div>
              <div>
                <h3 class="text-base font-semibold text-slate-900 dark:text-white">
                  {{ isKhmer ? 'របាយការណ៍សកម្មភាពសិក្សា' : 'Learning Activity Report' }}
                </h3>
                <p class="text-xs text-indigo-600 dark:text-indigo-300 font-medium">
                  {{ summary.date_range_label }}
                </p>
              </div>
            </div>
            <button
              type="button"
              @click="isReportModalOpen = false"
              class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 dark:bg-student-raised dark:hover:bg-student-raised text-slate-600 dark:text-slate-300 flex items-center justify-center transition-colors cursor-pointer"
            >
              <X class="w-4 h-4" />
            </button>
          </div>

          <div class="grid grid-cols-2 gap-3 bg-slate-50 dark:bg-student-canvas p-4 rounded-xl border border-slate-200/70 dark:border-student-line text-xs">
            <div>
              <p class="text-slate-600 dark:text-slate-300">{{ isKhmer ? 'ថ្ងៃនេះ' : 'Today' }}</p>
              <p class="text-sm font-semibold text-slate-900 dark:text-white font-sans mt-0.5">{{ summary.today_study_time || '0h 00m' }}</p>
            </div>
            <div>
              <p class="text-slate-600 dark:text-slate-300">{{ isKhmer ? 'សប្តាហ៍នេះ' : 'This Week' }}</p>
              <p class="text-sm font-semibold text-slate-900 dark:text-white font-sans mt-0.5">{{ summary.this_week_study_time || '0h 00m' }}</p>
            </div>
            <div>
              <p class="text-slate-600 dark:text-slate-300">{{ isKhmer ? 'ម៉ោងសិក្សាសរុប' : 'Total Study Time' }}</p>
              <p class="text-sm font-semibold text-slate-900 dark:text-white font-sans mt-0.5">{{ summary.total_study_time }}</p>
            </div>
            <div>
              <p class="text-slate-600 dark:text-slate-300">{{ isKhmer ? 'ស្ទ្រីកសិក្សា' : 'Learning Streak' }}</p>
              <p class="text-sm font-semibold text-orange-600 dark:text-orange-400 font-sans mt-0.5">
                {{ learningStreak.current_streak }} {{ isKhmer ? 'ថ្ងៃ' : 'Days' }}
              </p>
            </div>
            <div>
              <p class="text-slate-600 dark:text-slate-300">{{ isKhmer ? 'មេរៀនបានបញ្ចប់' : 'Completed Lessons' }}</p>
              <p class="text-sm font-semibold text-emerald-600 dark:text-emerald-400 font-sans mt-0.5">{{ summary.completed_lessons || 0 }}</p>
            </div>
            <div>
              <p class="text-slate-600 dark:text-slate-300">{{ isKhmer ? 'វគ្គសិក្សាបានចុះឈ្មោះ' : 'Enrolled Courses' }}</p>
              <p class="text-sm font-semibold text-indigo-600 dark:text-indigo-300 font-sans mt-0.5">{{ summary.enrolled_courses || 0 }}</p>
            </div>
          </div>

          <p class="text-xs text-slate-600 dark:text-slate-300">
            {{ isKhmer ? 'របាយការណ៍នេះគណនាដោយផ្ទាល់ពីទិន្នន័យសិក្សាពិតប្រាកដក្នុងប្រព័ន្ធ E-LMS។' : 'Calculated directly from your verified learning records in E-LMS.' }}
          </p>

          <div class="report-print-actions flex flex-wrap items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-student-line text-xs">
            <button
              type="button"
              @click="exportReportCsv"
              class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-emerald-50 dark:bg-emerald-950/60 hover:bg-emerald-100 dark:hover:bg-emerald-950/80 text-emerald-700 dark:text-emerald-300 font-medium transition-colors cursor-pointer"
            >
              <Download class="w-3.5 h-3.5" />
              <span>{{ isKhmer ? 'ទាញយក CSV' : 'Export CSV' }}</span>
            </button>
            <button
              type="button"
              @click="printReport"
              class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-indigo-50 dark:bg-indigo-950/60 hover:bg-indigo-100 dark:hover:bg-indigo-950/80 text-indigo-700 dark:text-indigo-300 font-medium transition-colors cursor-pointer"
            >
              <Printer class="w-3.5 h-3.5" />
              <span>{{ isKhmer ? 'បោះពុម្ព' : 'Print' }}</span>
            </button>
            <button
              type="button"
              @click="isReportModalOpen = false"
              class="px-4 py-2 rounded-full bg-slate-100 hover:bg-slate-200 dark:bg-student-raised dark:hover:bg-student-raised text-slate-700 dark:text-slate-200 font-medium transition-colors cursor-pointer"
            >
              {{ isKhmer ? 'បិទ' : 'Close' }}
            </button>
          </div>
        </div>
      </div>
  </StudentLayout>
</template>

<style scoped>
.progress-page {
  font-family: 'Kantumruy Pro', 'Khmer OS Battambang', 'Koh Santepheap', 'Noto Sans Khmer', system-ui, -apple-system, sans-serif;
  line-height: 1.65;
}
.progress-page :where(h1, h2, h3) {
  line-height: 1.5;
  letter-spacing: 0;
}
.progress-page :where(button, a, select):focus-visible {
  outline: 2px solid #7045f5;
  outline-offset: 3px;
}
@media (prefers-reduced-motion: reduce) {
  .progress-page *,
  .progress-page *::before,
  .progress-page *::after {
    animation: none !important;
    transition: none !important;
  }
}
.custom-scrollbar::-webkit-scrollbar {
  height: 6px;
  width: 6px;
}
.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent;
  border-radius: 9999px;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 9999px;
}
:root.dark .custom-scrollbar::-webkit-scrollbar-thumb {
  background: #323539;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}
@media print {
  /* Remove the long dashboard from print flow while keeping the report's ancestor path.
     Only while the report is open: these rules stay loaded on the next pages. */
  :global(body:has(.report-print-content) *:not(:has(.report-print-content)):not(.report-print-content *)) {
    display: none !important;
  }

  :global(html),
  :global(body) {
    min-height: 0 !important;
    height: auto !important;
    margin: 0 !important;
    overflow: visible !important;
    background: #fff !important;
  }

  .report-print-overlay {
    position: absolute !important;
    inset: 0 auto auto 0 !important;
    display: block !important;
    width: 100% !important;
    height: auto !important;
    padding: 0 !important;
    background: transparent !important;
    backdrop-filter: none !important;
  }

  .report-print-content {
    position: static !important;
    margin: 0 auto !important;
    width: 100% !important;
    max-width: 7.5in !important;
    border: 0 !important;
    border-radius: 0 !important;
    box-shadow: none !important;
    background: #fff !important;
    color: #111827 !important;
  }
  .report-print-actions {
    display: none !important;
  }
}
</style>
