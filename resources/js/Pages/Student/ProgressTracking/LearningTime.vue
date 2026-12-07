<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { useLanguage } from '@/Services/i18n'
import {
  AlertCircle,
  ArrowRight,
  ArrowUpRight,
  Award,
  BarChart3,
  BookOpen,
  Calendar,
  CalendarDays,
  Check,
  CheckCircle2,
  Clock,
  Code2,
  Download,
  FileCheck2,
  Filter,
  Flame,
  GraduationCap,
  Layers,
  Play,
  Printer,
  RefreshCw,
  Sparkles,
  Table2,
  TrendingUp,
  Trophy,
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
  }
  filters?: {
    range: string
    granularity: string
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

const summary = computed(() => props.analytics?.summary || emptySummary)
const trendPoints = computed(() => props.analytics?.trend_chart?.points || [])
const maxAxisHours = computed(() => Math.max(2, props.analytics?.trend_chart?.max_hours || 4))
const activityBreakdown = computed(() => props.analytics?.activity_breakdown || [])
const calendarHeatmap = computed(() => props.analytics?.calendar_heatmap || { days: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'], weeks: [] })
const courseProgressList = computed(() => props.analytics?.course_progress || [])
const courseOptions = computed(() => props.analytics?.course_options || [])
const recentActivities = computed(() => props.analytics?.recent_activities || [])
const thisWeekOverview = computed(() => props.analytics?.this_week_overview || { date_range: '—', metrics: [] })
const learningStreak = computed(() => props.analytics?.learning_streak || { current_streak: 0, best_streak: 0, best_streak_date: '—', days: [] })
const recentAchievements = computed(() => props.analytics?.recent_achievements || [])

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
const selectedGranularity = ref<'daily' | 'weekly'>(
  props.filters?.granularity === 'weekly' ? 'weekly' : 'daily'
)
const selectedCourseId = ref<string>(
  props.filters?.course_id ? String(props.filters.course_id) : 'all'
)
const isFiltering = ref(false)
const loadError = ref<string | null>(null)
const isReportModalOpen = ref(false)
const showChartTable = ref(false)
const hoveredChartIndex = ref<number | null>(null)
const hoveredBreakdownKey = ref<string | null>(null)
const hoveredHeatmapCell = ref<HeatmapCell | null>(null)
const activityTypeFilter = ref<'all' | 'Lesson' | 'Quiz' | 'Practice'>('all')

watch(() => props.filters, (f) => {
  if (!f) return
  selectedRange.value = f.range || '7d'
  selectedGranularity.value = f.granularity === 'weekly' ? 'weekly' : 'daily'
  selectedCourseId.value = f.course_id ? String(f.course_id) : 'all'
}, { deep: true })

const buildQueryParams = (range: string, granularity: 'daily' | 'weekly', courseId: string) => {
  const params: Record<string, string> = { range, granularity }
  if (courseId && courseId !== 'all') {
    params.course_id = courseId
  }
  return params
}

const prefetchFilter = (range: string, granularity: 'daily' | 'weekly', courseId = selectedCourseId.value) => {
  try {
    router.prefetch('/student/progress/learning-time', {
      data: buildQueryParams(range, granularity, courseId),
      only: ['analytics', 'filters'],
    }, { cacheFor: '2m' })
  } catch {}
}

const applyFilters = (range: string, granularity: 'daily' | 'weekly', courseId: string) => {
  selectedRange.value = range
  selectedGranularity.value = granularity
  selectedCourseId.value = courseId
  hoveredChartIndex.value = null
  loadError.value = null
  isFiltering.value = true

  router.get('/student/progress/learning-time', buildQueryParams(range, granularity, courseId), {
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

const setGranularity = (granularity: 'daily' | 'weekly') => {
  if (selectedGranularity.value === granularity && !loadError.value) return
  applyFilters(selectedRange.value, granularity, selectedCourseId.value)
}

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
  const paddingX = 16
  const paddingY = 18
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
    return `M 16,${pts[0].y} L 504,${pts[0].y}`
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
    return `M 16,${pts[0].y} L 504,${pts[0].y} L 504,${baseLine} L 16,${baseLine} Z`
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
  if (!hoveredBreakdownKey.value) return null
  return activityBreakdown.value.find(a => (a.key || String(a.id)) === hoveredBreakdownKey.value) || null
})

const topActivityItem = computed(() => {
  if (!hasAnyStudyTime.value || !activityBreakdown.value.length) return null
  return [...activityBreakdown.value].sort((a, b) => b.percentage - a.percentage)[0]
})

const quizActivityItem = computed(() => {
  return activityBreakdown.value.find(a => a.key === 'quiz') || null
})

// Filtered recent activities
const filteredActivities = computed(() => {
  if (activityTypeFilter.value === 'all') return recentActivities.value
  return recentActivities.value.filter(a => a.type === activityTypeFilter.value)
})

const activityTypeCounts = computed(() => ({
  all: recentActivities.value.length,
  Lesson: recentActivities.value.filter(a => a.type === 'Lesson').length,
  Quiz: recentActivities.value.filter(a => a.type === 'Quiz').length,
  Practice: recentActivities.value.filter(a => a.type === 'Practice').length,
}))

const activityTypeLabel = (type: string) => {
  if (!isKhmer.value) return type
  if (type === 'Lesson') return 'មេរៀន'
  if (type === 'Quiz') return 'តេស្ត'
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
  return 'bg-slate-100 dark:bg-[#25272a] text-slate-600 dark:text-slate-400 border-slate-200/80 dark:border-[#34373a]'
}

// Heatmap level color helper (harmonious Light & Dark Mode)
const getHeatmapColor = (level: number) => {
  switch (level) {
    case 4:
      return 'bg-emerald-500 border-emerald-400/80 text-white shadow-[0_2px_8px_rgba(16,185,129,0.3)]'
    case 3:
      return 'bg-teal-500 border-teal-400/80 text-white'
    case 2:
      return 'bg-emerald-400/85 dark:bg-teal-600/85 border-emerald-400/70 dark:border-teal-500/70 text-white'
    case 1:
      return 'bg-emerald-100 dark:bg-emerald-950/80 border-emerald-200 dark:border-emerald-800/70 text-emerald-700 dark:text-emerald-300'
    default:
      return 'bg-slate-100/90 dark:bg-[#25272a] border-slate-200/70 dark:border-[#323539] text-slate-400 dark:text-slate-600'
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
  URL.revokeObjectURL(url)
}

const printReport = () => {
  if (typeof window !== 'undefined') window.print()
}
</script>

<template>
  <StudentLayout :title="isKhmer ? 'ម៉ោងសិក្សា និងវឌ្ឍនភាព — Learning Time' : 'Learning Progress — Learning Time'">
    <div class="space-y-6 max-w-7xl mx-auto pb-12">

      <!-- ================= 1. HERO HEADER & FILTERS (COURSE + DATE RANGE) ================= -->
      <div class="relative overflow-hidden rounded-[24px] bg-gradient-to-br from-white via-white to-indigo-50/50 dark:from-[#1e1f20] dark:via-[#1e1f20] dark:to-indigo-950/25 border border-slate-200/80 dark:border-[#2d2f31] p-5 sm:p-6 shadow-[0_4px_24px_rgba(15,23,42,0.035)] space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
          <div class="flex items-start gap-3.5 min-w-0">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-[#6366f1] to-[#7c3aed] text-white flex items-center justify-center shadow-[0_6px_20px_rgba(99,102,241,0.3)] shrink-0">
              <Clock class="w-6 h-6" />
            </div>
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                  {{ isKhmer ? 'ម៉ោងសិក្សា និងវឌ្ឍនភាព' : 'Learning Time & Progress' }}
                </h1>
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-800/50">
                  <Sparkles class="w-3 h-3" />
                  {{ isKhmer ? 'ទិន្នន័យពិត' : 'Live DB' }}
                </span>
              </div>
              <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                {{ isKhmer ? 'តាមដានម៉ោងសិក្សាពិត វឌ្ឍនភាពតាមវគ្គសិក្សា និងទម្លាប់សិក្សាប្រចាំថ្ងៃរបស់អ្នក។' : 'Track your real learning time, per-course progress, and daily study streak.' }}
              </p>
            </div>
          </div>

          <div class="flex flex-wrap items-center gap-2.5">
            <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-slate-50 dark:bg-[#151618] border border-slate-200/80 dark:border-[#2d2f31] text-xs font-semibold text-slate-700 dark:text-slate-300 tabular-nums">
              <Calendar class="w-3.5 h-3.5 text-indigo-500 dark:text-indigo-400" />
              <span>{{ summary.date_range_label || '—' }}</span>
            </div>

            <button
              type="button"
              @click="isReportModalOpen = true"
              class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-white dark:bg-[#25272a] hover:bg-indigo-50 dark:hover:bg-indigo-950/50 border border-slate-200/90 dark:border-[#34373a] hover:border-indigo-200 dark:hover:border-indigo-700/60 text-xs font-bold text-slate-700 dark:text-slate-200 hover:text-indigo-700 dark:hover:text-indigo-300 transition-all active:scale-95 cursor-pointer"
            >
              <BarChart3 class="w-3.5 h-3.5 text-indigo-500 dark:text-indigo-400" />
              <span>{{ isKhmer ? 'របាយការណ៍' : 'Report' }}</span>
            </button>
          </div>
        </div>

        <!-- Filter Bar: Course Dropdown + Date Range Pills -->
        <div class="pt-3.5 border-t border-slate-100 dark:border-[#2d2f31] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <!-- Course Filter -->
          <div class="flex items-center gap-2 min-w-0">
            <Filter class="w-4 h-4 text-slate-400 shrink-0" />
            <label for="course-filter-select" class="sr-only">
              {{ isKhmer ? 'ជ្រើសរើសវគ្គសិក្សា' : 'Filter by course' }}
            </label>
            <select
              id="course-filter-select"
              :value="selectedCourseId"
              @change="handleCourseFilterChange"
              class="min-w-[200px] max-w-xs px-3.5 py-1.5 rounded-full bg-slate-50 dark:bg-[#151618] border border-slate-200/80 dark:border-[#2d2f31] text-xs font-semibold text-slate-700 dark:text-slate-200 focus:outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/15 transition-all cursor-pointer"
            >
              <option value="all">{{ isKhmer ? 'គ្រប់វគ្គសិក្សាទាំងអស់' : 'All Enrolled Courses' }}</option>
              <option
                v-for="c in courseOptions"
                :key="c.id"
                :value="String(c.id)"
              >
                {{ isKhmer && c.title_kh ? c.title_kh : c.title }}
              </option>
            </select>
          </div>

          <!-- Date Range Pills -->
          <div class="inline-flex items-center bg-slate-100/90 dark:bg-[#151618] border border-slate-200/80 dark:border-[#2d2f31] rounded-full p-1 self-start sm:self-auto">
            <button
              v-for="r in rangeOptions"
              :key="r.key"
              type="button"
              @mouseenter="prefetchFilter(r.key, selectedGranularity)"
              @click="setRange(r.key)"
              :class="[
                selectedRange.toLowerCase() === r.key
                  ? 'bg-gradient-to-r from-[#6366f1] to-[#7c3aed] text-white shadow-[0_2px_10px_rgba(99,102,241,0.35)]'
                  : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white',
                'px-3 py-1 rounded-full text-xs font-bold transition-all active:scale-95 cursor-pointer'
              ]"
            >
              {{ isKhmer ? r.labelKm : r.labelEn }}
            </button>
          </div>
        </div>
      </div>

      <!-- ================= ERROR STATE WITH RETRY ================= -->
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
          class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold transition-colors cursor-pointer"
        >
          <RefreshCw class="w-3.5 h-3.5" />
          <span>{{ isKhmer ? 'ព្យាយាមម្តងទៀត' : 'Retry' }}</span>
        </button>
      </div>

      <!-- ================= LOADING SKELETON ================= -->
      <div v-if="isFiltering" class="space-y-6 animate-pulse" aria-busy="true" :aria-label="isKhmer ? 'កំពុងផ្ទុកទិន្នន័យ...' : 'Loading analytics...'">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <div v-for="n in 4" :key="n" class="h-28 rounded-[22px] bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] p-5 space-y-3">
            <div class="h-3 w-24 rounded-full bg-slate-200 dark:bg-[#2d2f31]"></div>
            <div class="h-7 w-28 rounded-lg bg-slate-200 dark:bg-[#2d2f31]"></div>
            <div class="h-2.5 w-32 rounded-full bg-slate-100 dark:bg-[#25272a]"></div>
          </div>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
          <div class="lg:col-span-8 h-64 rounded-[22px] bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31]"></div>
          <div class="lg:col-span-4 h-64 rounded-[22px] bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31]"></div>
        </div>
        <div class="h-56 rounded-[22px] bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31]"></div>
      </div>

      <!-- ================= MAIN CONTENT ================= -->
      <template v-else>
        <!-- ================= 2. 4 SUMMARY CARDS: TODAY, THIS WEEK, TOTAL, STREAK ================= -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <!-- CARD 1: Today -->
          <div class="bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] rounded-[22px] p-5 shadow-[0_2px_14px_rgba(15,23,42,0.03)] hover:border-indigo-300/80 dark:hover:border-indigo-700/60 transition-all flex items-center justify-between gap-3 group">
            <div class="space-y-1 min-w-0">
              <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ isKhmer ? 'ម៉ោងសិក្សាថ្ងៃនេះ' : 'Today' }}</p>
              <p class="text-2xl font-extrabold text-slate-900 dark:text-white font-mono tabular-nums tracking-tight">
                {{ summary.today_study_time || '0h 00m' }}
              </p>
              <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400 truncate">
                {{ (summary.today_seconds || 0) > 0 ? (isKhmer ? 'បានសិក្សាថ្ងៃនេះ' : 'Recorded today') : (isKhmer ? 'មិនទាន់មានសកម្មភាពថ្ងៃនេះ' : 'No activity today yet') }}
              </p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-100 dark:border-indigo-800/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
              <Clock class="w-5 h-5" />
            </div>
          </div>

          <!-- CARD 2: This Week -->
          <div class="bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] rounded-[22px] p-5 shadow-[0_2px_14px_rgba(15,23,42,0.03)] hover:border-blue-300/80 dark:hover:border-blue-700/60 transition-all flex items-center justify-between gap-3 group">
            <div class="space-y-1 min-w-0">
              <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ isKhmer ? 'សប្តាហ៍នេះ' : 'This Week' }}</p>
              <p class="text-2xl font-extrabold text-slate-900 dark:text-white font-mono tabular-nums tracking-tight">
                {{ summary.this_week_study_time || '0h 00m' }}
              </p>
              <p class="text-[11px] font-medium truncate" :class="summary.this_week_positive !== false ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400'">
                {{ isKhmer && summary.this_week_trend_kh ? summary.this_week_trend_kh : (summary.this_week_trend || '0% vs last week') }}
              </p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-blue-50 dark:bg-blue-950/60 border border-blue-100 dark:border-blue-800/50 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
              <CalendarDays class="w-5 h-5" />
            </div>
          </div>

          <!-- CARD 3: Total Learning Time -->
          <div class="bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] rounded-[22px] p-5 shadow-[0_2px_14px_rgba(15,23,42,0.03)] hover:border-violet-300/80 dark:hover:border-violet-700/60 transition-all flex items-center justify-between gap-3 group">
            <div class="space-y-1 min-w-0">
              <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ isKhmer ? 'ម៉ោងសិក្សាសរុប' : 'Total Learning Time' }}</p>
              <p class="text-2xl font-extrabold text-slate-900 dark:text-white font-mono tabular-nums tracking-tight">
                {{ summary.total_study_time }}
              </p>
              <p class="text-[11px] font-medium truncate" :class="summary.time_trend_positive !== false ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400'">
                {{ isKhmer && summary.time_trend_kh ? summary.time_trend_kh : summary.time_trend }}
              </p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-violet-50 dark:bg-violet-950/60 border border-violet-100 dark:border-violet-800/50 text-violet-600 dark:text-violet-400 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
              <TrendingUp class="w-5 h-5" />
            </div>
          </div>

          <!-- CARD 4: Learning Streak -->
          <div class="bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] rounded-[22px] p-5 shadow-[0_2px_14px_rgba(15,23,42,0.03)] hover:border-orange-300/80 dark:hover:border-orange-700/60 transition-all flex items-center justify-between gap-3 group">
            <div class="space-y-1 min-w-0">
              <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ isKhmer ? 'ស្ទ្រីកសិក្សាជាប់គ្នា' : 'Learning Streak' }}</p>
              <p class="text-2xl font-extrabold text-slate-900 dark:text-white font-mono tabular-nums tracking-tight">
                {{ learningStreak.current_streak }} <span class="text-sm font-bold text-slate-500 dark:text-slate-400">{{ isKhmer ? 'ថ្ងៃ' : 'Days' }}</span>
              </p>
              <p class="text-[11px] font-semibold text-orange-600 dark:text-orange-400 truncate">
                {{ isKhmer ? `ខ្ពស់បំផុត ${learningStreak.best_streak} ថ្ងៃ` : `Best: ${learningStreak.best_streak} days` }}
              </p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-orange-50 dark:bg-orange-950/60 border border-orange-100 dark:border-orange-800/50 text-orange-500 dark:text-orange-400 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
              <Flame class="w-5 h-5" />
            </div>
          </div>
        </div>

        <!-- ================= 3. CHARTS & CALENDAR HEATMAP ================= -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
          <!-- LEFT 8/12: Study Time Over Time + Activity Donut -->
          <div class="lg:col-span-8 grid grid-cols-1 md:grid-cols-12 gap-6">

            <!-- Card A (7/12): Accessible Study Time Chart (SVG + Table Alternative) -->
            <div class="md:col-span-7 bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] rounded-[22px] p-5 shadow-[0_4px_24px_rgba(15,23,42,0.035)] flex flex-col justify-between space-y-4">
              <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 dark:border-[#2d2f31] pb-3.5">
                <div class="flex items-center gap-2 min-w-0">
                  <span class="w-7 h-7 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                    <TrendingUp class="w-4 h-4" />
                  </span>
                  <h2 class="text-sm font-bold text-slate-900 dark:text-white truncate">
                    {{ isKhmer ? 'ម៉ោងសិក្សាតាមថ្ងៃ' : 'Learning Time Per Day' }}
                  </h2>
                </div>

                <div class="flex items-center gap-1.5">
                  <!-- Daily / Weekly Toggle -->
                  <div class="inline-flex items-center bg-slate-100 dark:bg-[#151618] border border-slate-200/80 dark:border-[#2d2f31] rounded-full p-0.5 shrink-0">
                    <button
                      v-for="g in (['daily', 'weekly'] as const)"
                      :key="g"
                      type="button"
                      @mouseenter="prefetchFilter(selectedRange, g)"
                      @click="setGranularity(g)"
                      :class="[
                        selectedGranularity === g
                          ? 'bg-gradient-to-r from-[#6366f1] to-[#7c3aed] text-white font-bold shadow-xs'
                          : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white',
                        'px-2.5 py-1 rounded-full text-[11px] transition-all cursor-pointer'
                      ]"
                    >
                      {{ isKhmer ? (g === 'daily' ? 'ថ្ងៃ' : 'សប្តាហ៍') : (g === 'daily' ? 'Daily' : 'Weekly') }}
                    </button>
                  </div>

                  <!-- Accessible Chart / Table Toggle -->
                  <button
                    type="button"
                    @click="showChartTable = !showChartTable"
                    :aria-pressed="showChartTable"
                    :title="showChartTable ? (isKhmer ? 'មើលជាក្រាហ្វ' : 'View chart') : (isKhmer ? 'មើលជាតារាងទិន្នន័យ' : 'View accessible table')"
                    class="w-7 h-7 rounded-full border border-slate-200/80 dark:border-[#2d2f31] bg-slate-50 dark:bg-[#151618] text-slate-600 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-indigo-300 flex items-center justify-center transition-colors cursor-pointer"
                    :class="showChartTable ? 'ring-2 ring-indigo-500/40 text-indigo-600 dark:text-indigo-300' : ''"
                  >
                    <Table2 class="w-3.5 h-3.5" />
                  </button>
                </div>
              </div>

              <!-- Empty State -->
              <div v-if="!hasAnyStudyTime" class="h-48 flex flex-col items-center justify-center text-center px-4 space-y-2.5">
                <div class="w-11 h-11 rounded-2xl bg-indigo-50 dark:bg-indigo-950/50 border border-indigo-100 dark:border-indigo-800/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                  <TrendingUp class="w-5 h-5" />
                </div>
                <p class="text-xs font-bold text-slate-900 dark:text-white">
                  {{ isKhmer ? 'មិនទាន់មានទិន្នន័យម៉ោងសិក្សាក្នុងរយៈពេលនេះទេ' : 'No learning time recorded in this period yet' }}
                </p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 max-w-xs">
                  {{ isKhmer ? 'ចាប់ផ្តើមមើលមេរៀន ឬធ្វើតេស្តដើម្បីកត់ត្រាម៉ោងសិក្សារបស់អ្នក។' : 'Watch a lesson or complete a quiz to track your study hours.' }}
                </p>
                <Link
                  href="/student/my-courses/enrolled"
                  class="mt-1 inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full bg-gradient-to-r from-[#6366f1] to-[#7c3aed] hover:from-[#5558e6] hover:to-[#6d28d9] text-white text-xs font-bold shadow-sm transition-all"
                >
                  <span>{{ isKhmer ? 'ចូលរៀនឥឡូវនេះ' : 'Start Learning' }}</span>
                  <ArrowRight class="w-3.5 h-3.5" />
                </Link>
              </div>

              <!-- Accessible Table Alternative -->
              <div v-else-if="showChartTable" class="h-48 overflow-y-auto custom-scrollbar">
                <table class="w-full text-left text-xs">
                  <caption class="sr-only">{{ chartAriaLabel }}</caption>
                  <thead class="text-[11px] text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-[#2d2f31] sticky top-0 bg-white dark:bg-[#1e1f20]">
                    <tr>
                      <th class="py-1.5 px-2">{{ isKhmer ? 'កាលបរិច្ឆេទ' : 'Date' }}</th>
                      <th class="py-1.5 px-2 text-right">{{ isKhmer ? 'រយៈពេល' : 'Duration' }}</th>
                      <th class="py-1.5 px-2 text-right">{{ isKhmer ? 'ម៉ោង' : 'Hours' }}</th>
                    </tr>
                  </thead>
                  <tbody class="divide-y divide-slate-100 dark:divide-[#2d2f31]/60 font-mono">
                    <tr v-for="(pt, idx) in trendPoints" :key="idx">
                      <td class="py-1.5 px-2 font-sans font-medium text-slate-700 dark:text-slate-300">{{ pt.label }}</td>
                      <td class="py-1.5 px-2 text-right font-bold text-slate-900 dark:text-white">{{ pt.duration }}</td>
                      <td class="py-1.5 px-2 text-right text-slate-500 dark:text-slate-400">{{ pt.hours }}h</td>
                    </tr>
                  </tbody>
                </table>
              </div>

              <!-- Interactive SVG Area Chart -->
              <div v-else class="relative w-full h-48 pt-2">
                <div
                  v-if="hoveredChartPoint"
                  class="absolute top-0 right-1 z-20 inline-flex items-center gap-2 px-3 py-1 rounded-full bg-slate-900/95 dark:bg-[#111214] text-white border border-indigo-500/40 shadow-lg text-[11px] pointer-events-none"
                >
                  <span class="w-2 h-2 rounded-full bg-indigo-400"></span>
                  <span class="font-semibold text-slate-200">{{ hoveredChartPoint.label }}</span>
                  <span class="font-mono font-bold text-indigo-300 tabular-nums">{{ hoveredChartPoint.duration }}</span>
                </div>

                <div class="absolute left-0 top-2 bottom-6 flex flex-col justify-between text-[10px] text-slate-400 dark:text-slate-500 font-mono tabular-nums select-none pointer-events-none">
                  <span v-for="yl in yAxisLabels" :key="yl">{{ yl }}</span>
                </div>

                <div class="ml-9 h-full relative flex flex-col">
                  <div class="absolute inset-x-0 top-1 bottom-6 flex flex-col justify-between pointer-events-none">
                    <div v-for="n in 5" :key="n" class="w-full border-b border-dashed border-slate-200/80 dark:border-[#2d2f31]"></div>
                  </div>

                  <svg
                    role="img"
                    :aria-label="chartAriaLabel"
                    class="w-full flex-1 overflow-visible"
                    viewBox="0 0 520 160"
                    preserveAspectRatio="none"
                    @mouseleave="hoveredChartIndex = null"
                  >
                    <defs>
                      <linearGradient id="learningTimeAreaGrad" x1="0%" y1="0%" x2="0%" y2="100%">
                        <stop offset="0%" stop-color="#6366f1" stop-opacity="0.32" />
                        <stop offset="100%" stop-color="#6366f1" stop-opacity="0.0" />
                      </linearGradient>
                      <linearGradient id="learningTimeStrokeGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                        <stop offset="0%" stop-color="#6366f1" />
                        <stop offset="100%" stop-color="#8b5cf6" />
                      </linearGradient>
                    </defs>

                    <path :d="chartSvgAreaPath" fill="url(#learningTimeAreaGrad)" />
                    <path
                      :d="chartSvgPath"
                      fill="none"
                      stroke="url(#learningTimeStrokeGrad)"
                      stroke-width="2.8"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                    />

                    <line
                      v-if="hoveredChartPoint"
                      :x1="hoveredChartPoint.x"
                      :x2="hoveredChartPoint.x"
                      y1="14"
                      y2="148"
                      stroke="#818cf8"
                      stroke-width="1.2"
                      stroke-dasharray="4 3"
                      opacity="0.7"
                    />

                    <g
                      v-for="(pt, idx) in chartSvgPoints"
                      :key="idx"
                      class="cursor-pointer"
                      @mouseenter="hoveredChartIndex = idx"
                    >
                      <rect :x="pt.x - 18" y="0" width="36" height="160" fill="transparent" />
                      <circle v-if="hoveredChartIndex === idx" :cx="pt.x" :cy="pt.y" r="9" fill="#6366f1" opacity="0.2" />
                      <circle
                        :cx="pt.x"
                        :cy="pt.y"
                        :r="hoveredChartIndex === idx ? 5.5 : 3.5"
                        class="fill-white dark:fill-[#1e1f20] stroke-indigo-500 stroke-2 transition-all duration-150"
                      />
                    </g>
                  </svg>

                  <div class="w-full flex justify-between text-[10px] text-slate-400 dark:text-slate-500 font-mono tabular-nums pt-1.5">
                    <span v-for="(lbl, idx) in xAxisLabels" :key="idx" class="truncate">{{ lbl }}</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Card B (5/12): Study Time by Activity Donut -->
            <div class="md:col-span-5 bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] rounded-[22px] p-5 shadow-[0_4px_24px_rgba(15,23,42,0.035)] flex flex-col justify-between space-y-4">
              <h2 class="text-sm font-bold text-slate-900 dark:text-white border-b border-slate-100 dark:border-[#2d2f31] pb-3.5">
                {{ isKhmer ? 'ម៉ោងសិក្សាតាមប្រភេទ' : 'Study Time by Activity' }}
              </h2>

              <div class="flex items-center justify-between gap-4 py-1">
                <div class="relative w-28 h-28 flex items-center justify-center shrink-0">
                  <svg class="w-28 h-28 -rotate-90 transform" viewBox="0 0 42 42" role="img" :aria-label="isKhmer ? 'ក្រាហ្វប្រភេទសកម្មភាពសិក្សា' : 'Activity breakdown chart'">
                    <circle cx="21" cy="21" r="15.915" fill="none" class="stroke-slate-100 dark:stroke-[#282a2c]" stroke-width="4.5" />
                    <circle
                      v-for="seg in donutSegments"
                      :key="seg.id"
                      cx="21"
                      cy="21"
                      r="15.915"
                      fill="none"
                      :stroke="seg.color"
                      :stroke-width="hoveredBreakdownKey === (seg.key || String(seg.id)) ? '5.4' : '4.5'"
                      :stroke-dasharray="seg.dashArray"
                      :stroke-dashoffset="seg.dashOffset"
                      class="transition-all duration-300 cursor-pointer"
                      @mouseenter="hoveredBreakdownKey = seg.key || String(seg.id)"
                      @mouseleave="hoveredBreakdownKey = null"
                    />
                  </svg>
                  <div class="absolute inset-0 flex flex-col items-center justify-center text-center pointer-events-none px-2">
                    <span class="text-xs font-extrabold text-slate-900 dark:text-white font-mono tabular-nums leading-tight">
                      {{ activeDonutItem ? activeDonutItem.duration : summary.total_study_time }}
                    </span>
                    <span class="text-[9px] text-slate-500 dark:text-slate-400 truncate max-w-[74px] mt-0.5">
                      {{ activeDonutItem ? `${activeDonutItem.percentage}%` : (isKhmer ? 'សរុប' : 'Total') }}
                    </span>
                  </div>
                </div>

                <div class="space-y-2.5 flex-1 min-w-0">
                  <div
                    v-for="act in activityBreakdown"
                    :key="act.id"
                    @mouseenter="hoveredBreakdownKey = act.key || String(act.id)"
                    @mouseleave="hoveredBreakdownKey = null"
                    class="flex items-center justify-between gap-2 text-[11px] px-2 py-1 rounded-xl transition-colors cursor-pointer"
                    :class="hoveredBreakdownKey === (act.key || String(act.id)) ? 'bg-slate-100/80 dark:bg-[#282a2c]' : ''"
                  >
                    <div class="flex items-center gap-2 min-w-0">
                      <span class="w-2.5 h-2.5 rounded-full shrink-0" :style="{ backgroundColor: act.color }"></span>
                      <span class="text-slate-700 dark:text-slate-300 font-medium truncate">
                        {{ isKhmer && act.name_kh ? act.name_kh : act.name }}
                      </span>
                    </div>
                    <span class="font-mono font-bold text-slate-900 dark:text-white tabular-nums shrink-0">{{ act.percentage }}%</span>
                  </div>
                </div>
              </div>

              <div class="pt-3 border-t border-slate-100 dark:border-[#2d2f31] grid grid-cols-2 gap-2 text-[11px] text-slate-500 dark:text-slate-400">
                <div class="truncate">
                  {{ isKhmer ? 'ច្រើនបំផុត:' : 'Top:' }}
                  <strong class="text-indigo-600 dark:text-indigo-300 font-mono">
                    {{ topActivityItem ? topActivityItem.duration : '0h 00m' }}
                  </strong>
                </div>
                <div class="text-right truncate">
                  {{ isKhmer ? 'តេស្ត:' : 'Quiz:' }}
                  <strong class="text-blue-600 dark:text-blue-300 font-mono">
                    {{ quizActivityItem ? quizActivityItem.duration : '0h 00m' }}
                  </strong>
                </div>
              </div>
            </div>
          </div>

          <!-- RIGHT 4/12: Interactive Calendar Heatmap -->
          <div class="lg:col-span-4 bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] rounded-[22px] p-5 shadow-[0_4px_24px_rgba(15,23,42,0.035)] flex flex-col justify-between space-y-3.5">
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-[#2d2f31] pb-3.5">
              <h2 class="text-sm font-bold text-slate-900 dark:text-white">
                {{ isKhmer ? 'ប្រតិទិនសកម្មភាពសិក្សា' : 'Calendar Heatmap' }}
              </h2>
              <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                {{ isKhmer ? '៥ សប្តាហ៍ចុងក្រោយ' : 'Last 5 Weeks' }}
              </span>
            </div>

            <div class="min-h-[26px] px-3 py-1 rounded-xl bg-slate-50 dark:bg-[#151618] border border-slate-200/70 dark:border-[#2d2f31] flex items-center justify-between text-[11px]">
              <template v-if="hoveredHeatmapCell">
                <span class="font-semibold text-slate-700 dark:text-slate-200">{{ hoveredHeatmapCell.date }}</span>
                <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">
                  {{ hoveredHeatmapCell.duration || `${hoveredHeatmapCell.hours}h` }} · {{ hoveredHeatmapCell.sessions }} {{ isKhmer ? 'ដង' : 'sessions' }}
                </span>
              </template>
              <template v-else>
                <span class="text-slate-400 dark:text-slate-500">
                  {{ isKhmer ? 'ដាក់ម៉ៅលើថ្ងៃណាមួយដើម្បីមើលម៉ោងសិក្សា' : 'Hover any day to inspect study time' }}
                </span>
              </template>
            </div>

            <div class="space-y-2" @mouseleave="hoveredHeatmapCell = null">
              <div class="grid grid-cols-8 text-center text-[10px] font-bold text-slate-400 dark:text-slate-500">
                <span class="text-left">{{ isKhmer ? 'សប្តាហ៍' : 'Wk' }}</span>
                <span v-for="d in calendarHeatmap.days" :key="d">{{ isKhmer ? (khDayMap[d] || d) : d }}</span>
              </div>

              <div
                v-for="wk in calendarHeatmap.weeks"
                :key="wk.label"
                class="grid grid-cols-8 items-center gap-1 text-center"
              >
                <span class="text-[9px] font-mono text-slate-400 dark:text-slate-500 text-left truncate">{{ wk.label.split('-')[0] }}</span>
                <button
                  v-for="cell in wk.cells"
                  :key="cell.date"
                  type="button"
                  @mouseenter="hoveredHeatmapCell = cell"
                  @focus="hoveredHeatmapCell = cell"
                  :aria-label="`${cell.date}: ${cell.duration || `${cell.hours}h`}`"
                  :class="[
                    getHeatmapColor(cell.level),
                    cell.is_today ? 'ring-2 ring-indigo-500 ring-offset-1 ring-offset-white dark:ring-offset-[#1e1f20]' : '',
                    'w-7 h-7 rounded-lg border flex items-center justify-center text-[9px] font-mono font-bold transition-transform hover:scale-115 cursor-pointer mx-auto'
                  ]"
                >
                  {{ cell.hours > 0 ? (cell.hours >= 1 ? Math.floor(cell.hours) : '•') : '' }}
                </button>
              </div>
            </div>

            <div class="flex items-center justify-between pt-3 border-t border-slate-100 dark:border-[#2d2f31] text-[10px] text-slate-500 dark:text-slate-400 font-mono">
              <span>0h</span>
              <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded bg-emerald-100 dark:bg-emerald-950 border border-emerald-300 dark:border-emerald-800"></span> &lt;1h</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded bg-emerald-400/85 dark:bg-teal-600/85"></span> 1h+</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded bg-teal-500"></span> 3h+</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded bg-emerald-500"></span> 5h+</span>
              </div>
            </div>
          </div>
        </div>

        <!-- ================= 4. PER-COURSE PROGRESS TABLE ================= -->
        <section
          :aria-label="isKhmer ? 'វឌ្ឍនភាពតាមវគ្គសិក្សា' : 'Per-course progress'"
          class="bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] rounded-[22px] p-5 sm:p-6 shadow-[0_4px_24px_rgba(15,23,42,0.035)] space-y-4"
        >
          <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 dark:border-[#2d2f31] pb-3.5">
            <div class="flex items-center gap-2.5">
              <span class="w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                <Layers class="w-4 h-4" />
              </span>
              <div>
                <h2 class="text-base font-bold text-slate-900 dark:text-white">
                  {{ isKhmer ? 'វឌ្ឍនភាពតាមវគ្គសិក្សា' : 'Course Progress Breakdown' }}
                </h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                  {{ isKhmer ? 'ម៉ោងសិក្សា មេរៀនបានបញ្ចប់ និងស្ថានភាពសម្រាប់វគ្គសិក្សាដែលអ្នកបានចុះឈ្មោះ' : 'Real learning time, completed lessons, and status for your enrolled courses' }}
                </p>
              </div>
            </div>

            <span class="px-3 py-1 rounded-full text-xs font-bold bg-slate-100 dark:bg-[#25272a] text-slate-600 dark:text-slate-300 tabular-nums">
              {{ courseProgressList.length }} {{ isKhmer ? 'វគ្គសិក្សា' : (courseProgressList.length === 1 ? 'Course' : 'Courses') }}
            </span>
          </div>

          <!-- Empty Enrollments State -->
          <div v-if="courseProgressList.length === 0" class="py-10 text-center space-y-3">
            <div class="w-12 h-12 rounded-2xl bg-indigo-50 dark:bg-indigo-950/50 border border-indigo-100 dark:border-indigo-800/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center mx-auto">
              <BookOpen class="w-6 h-6" />
            </div>
            <p class="text-sm font-bold text-slate-900 dark:text-white">
              {{ isKhmer ? 'អ្នកមិនទាន់បានចុះឈ្មោះវគ្គសិក្សាណាមួយនៅឡើយទេ' : 'You are not enrolled in any courses yet' }}
            </p>
            <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
              {{ isKhmer ? 'ចុះឈ្មោះចូលរៀនវគ្គសិក្សាណាមួយ ដើម្បីចាប់ផ្តើមតាមដានម៉ោងសិក្សា និងវឌ្ឍនភាពរបស់អ្នក។' : 'Enroll in a course to start tracking your learning time and lesson completion.' }}
            </p>
            <Link
              href="/student/my-courses/browse"
              class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-gradient-to-r from-[#6366f1] to-[#7c3aed] text-white text-xs font-bold shadow-sm hover:opacity-95 transition-all"
            >
              <span>{{ isKhmer ? 'ស្វែងរកវគ្គសិក្សា' : 'Browse Courses' }}</span>
              <ArrowRight class="w-3.5 h-3.5" />
            </Link>
          </div>

          <!-- Course Table -->
          <div v-else class="overflow-x-auto custom-scrollbar">
            <table class="w-full text-left text-xs text-slate-700 dark:text-slate-300">
              <thead class="text-[11px] font-bold text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-[#2d2f31]">
                <tr>
                  <th class="py-2.5 px-3">{{ isKhmer ? 'វគ្គសិក្សា' : 'Course' }}</th>
                  <th class="py-2.5 px-3">{{ isKhmer ? 'ម៉ោងសិក្សា' : 'Learning Time' }}</th>
                  <th class="py-2.5 px-3">{{ isKhmer ? 'មេរៀន' : 'Lessons' }}</th>
                  <th class="py-2.5 px-3 w-40">{{ isKhmer ? 'វឌ្ឍនភាព' : 'Progress' }}</th>
                  <th class="py-2.5 px-3">{{ isKhmer ? 'ចូលរៀនចុងក្រោយ' : 'Last Accessed' }}</th>
                  <th class="py-2.5 px-3">{{ isKhmer ? 'ស្ថានភាព' : 'Status' }}</th>
                  <th class="py-2.5 px-2"></th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 dark:divide-[#2d2f31]/70">
                <tr
                  v-for="c in courseProgressList"
                  :key="c.course_id"
                  class="hover:bg-slate-50/90 dark:hover:bg-[#25272a]/70 transition-colors group"
                >
                  <td class="py-3.5 px-3">
                    <Link :href="c.href" class="font-bold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-300 transition-colors block max-w-[260px] truncate">
                      {{ isKhmer && c.title_kh ? c.title_kh : c.title }}
                    </Link>
                    <span v-if="c.code" class="text-[10px] font-mono text-slate-400 dark:text-slate-500">{{ c.code }}</span>
                  </td>

                  <td class="py-3.5 px-3 font-mono font-bold text-slate-900 dark:text-white tabular-nums whitespace-nowrap">
                    {{ c.learning_time }}
                  </td>

                  <td class="py-3.5 px-3 font-mono font-semibold text-slate-700 dark:text-slate-300 tabular-nums whitespace-nowrap">
                    {{ c.completed_lessons }} / {{ c.total_lessons }}
                  </td>

                  <td class="py-3.5 px-3">
                    <div class="flex items-center gap-2.5">
                      <div class="flex-1 h-2 rounded-full bg-slate-100 dark:bg-[#282a2c] overflow-hidden">
                        <div
                          class="h-full rounded-full transition-all duration-500"
                          :class="c.status === 'completed' ? 'bg-gradient-to-r from-emerald-400 to-teal-500' : 'bg-gradient-to-r from-[#6366f1] to-[#8b5cf6]'"
                          :style="{ width: `${c.progress_percent}%` }"
                        ></div>
                      </div>
                      <span class="text-[11px] font-mono font-bold text-slate-900 dark:text-white tabular-nums w-9 text-right">
                        {{ c.progress_percent }}%
                      </span>
                    </div>
                  </td>

                  <td class="py-3.5 px-3 text-[11px] text-slate-500 dark:text-slate-400 whitespace-nowrap">
                    {{ isKhmer && c.last_accessed_kh ? c.last_accessed_kh : c.last_accessed }}
                  </td>

                  <td class="py-3.5 px-3 whitespace-nowrap">
                    <span
                      :class="courseStatusClass(c.status)"
                      class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold border"
                    >
                      <CheckCircle2 v-if="c.status === 'completed'" class="w-3 h-3" />
                      <span>{{ courseStatusLabel(c.status) }}</span>
                    </span>
                  </td>

                  <td class="py-3.5 px-2 text-right">
                    <Link
                      :href="c.href"
                      class="inline-flex w-7 h-7 rounded-full items-center justify-center text-slate-400 group-hover:text-indigo-600 dark:group-hover:text-indigo-300 group-hover:bg-indigo-50 dark:group-hover:bg-indigo-950/50 transition-colors"
                      :title="isKhmer ? 'បន្តសិក្សា' : 'Continue course'"
                    >
                      <ArrowUpRight class="w-4 h-4" />
                    </Link>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>

        <!-- ================= 5. RECENT ACTIVITY & STREAK / ACHIEVEMENTS ================= -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
          <!-- LEFT 8/12: Recent Learning Activity -->
          <div class="lg:col-span-8 bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] rounded-[22px] p-5 sm:p-6 shadow-[0_4px_24px_rgba(15,23,42,0.035)] space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 dark:border-[#2d2f31] pb-3.5">
              <div>
                <h2 class="text-base font-bold text-slate-900 dark:text-white">
                  {{ isKhmer ? 'សកម្មភាពសិក្សាថ្មីៗ' : 'Recent Learning Activity' }}
                </h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                  {{ isKhmer ? 'មេរៀន និងតេស្តចុងក្រោយដែលអ្នកបានសិក្សាក្នុងរយៈពេលដែលបានជ្រើសរើស' : 'Latest lessons and quizzes studied in the selected period' }}
                </p>
              </div>

              <div class="inline-flex items-center gap-1 bg-slate-100/90 dark:bg-[#151618] border border-slate-200/80 dark:border-[#2d2f31] rounded-full p-1">
                <button
                  v-for="ft in (['all', 'Lesson', 'Quiz', 'Practice'] as const)"
                  :key="ft"
                  type="button"
                  @click="activityTypeFilter = ft"
                  :class="[
                    activityTypeFilter === ft
                      ? 'bg-white dark:bg-[#282a2c] text-indigo-600 dark:text-indigo-300 shadow-xs font-bold'
                      : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium',
                    'px-2.5 py-1 rounded-full text-[11px] transition-all cursor-pointer inline-flex items-center gap-1'
                  ]"
                >
                  <span>{{ ft === 'all' ? (isKhmer ? 'ទាំងអស់' : 'All') : activityTypeLabel(ft) }}</span>
                  <span class="text-[10px] opacity-70 tabular-nums">{{ activityTypeCounts[ft] }}</span>
                </button>
              </div>
            </div>

            <div v-if="filteredActivities.length === 0" class="py-10 text-center space-y-3">
              <div class="w-12 h-12 rounded-2xl bg-indigo-50 dark:bg-indigo-950/50 border border-indigo-100 dark:border-indigo-800/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center mx-auto">
                <BookOpen class="w-6 h-6" />
              </div>
              <p class="text-sm font-bold text-slate-900 dark:text-white">
                {{ isKhmer ? 'មិនទាន់មានសកម្មភាពសិក្សាក្នុងរយៈពេលនេះទេ' : 'No recent learning activities in this period' }}
              </p>
              <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                {{ isKhmer ? 'នៅពេលអ្នកមើលវីដេអូមេរៀន ឬធ្វើតេស្ត Quiz ប្រវត្តិសិក្សារបស់អ្នកនឹងបង្ហាញនៅទីនេះ។' : 'Watch lessons or submit quizzes to see your real-time activity log here.' }}
              </p>
            </div>

            <div v-else class="overflow-x-auto custom-scrollbar">
              <table class="w-full text-left text-xs text-slate-700 dark:text-slate-300">
                <thead class="text-[11px] font-bold text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-[#2d2f31]">
                  <tr>
                    <th class="py-2.5 px-3">{{ isKhmer ? 'សកម្មភាព' : 'Activity' }}</th>
                    <th class="py-2.5 px-3">{{ isKhmer ? 'វគ្គសិក្សា' : 'Course' }}</th>
                    <th class="py-2.5 px-3">{{ isKhmer ? 'ប្រភេទ' : 'Type' }}</th>
                    <th class="py-2.5 px-3">{{ isKhmer ? 'រយៈពេល' : 'Duration' }}</th>
                    <th class="py-2.5 px-3">{{ isKhmer ? 'ពេលវេលា' : 'Date' }}</th>
                    <th class="py-2.5 px-3">{{ isKhmer ? 'វឌ្ឍនភាព' : 'Progress' }}</th>
                    <th class="py-2.5 px-2"></th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#2d2f31]/70">
                  <tr
                    v-for="item in filteredActivities"
                    :key="item.id"
                    class="hover:bg-slate-50/90 dark:hover:bg-[#25272a]/70 transition-colors group"
                  >
                    <td class="py-3 px-3">
                      <Link :href="item.href || '/student/my-courses/enrolled'" class="flex items-center gap-3 min-w-0">
                        <div
                          :class="[
                            item.type === 'Lesson'
                              ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border-indigo-100 dark:border-indigo-800/50'
                              : item.type === 'Quiz'
                                ? 'bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 border-blue-100 dark:border-blue-800/50'
                                : 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 border-emerald-100 dark:border-emerald-800/50',
                            'w-8 h-8 rounded-xl border flex items-center justify-center shrink-0'
                          ]"
                        >
                          <Play v-if="item.type === 'Lesson'" class="w-3.5 h-3.5 fill-current ml-0.5" />
                          <FileCheck2 v-else-if="item.type === 'Quiz'" class="w-4 h-4" />
                          <Code2 v-else class="w-4 h-4" />
                        </div>
                        <div class="min-w-0">
                          <p class="font-bold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-300 transition-colors truncate max-w-[190px]">
                            {{ isKhmer && item.title_kh ? item.title_kh : item.title }}
                          </p>
                          <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate max-w-[190px]">
                            {{ isKhmer && item.description_kh ? item.description_kh : item.description }}
                          </p>
                        </div>
                      </Link>
                    </td>

                    <td class="py-3 px-3">
                      <span class="inline-block px-2.5 py-0.5 rounded-full bg-slate-100 dark:bg-[#25272a] border border-slate-200/70 dark:border-[#34373a] text-slate-700 dark:text-slate-300 text-[10px] font-semibold max-w-[130px] truncate">
                        {{ isKhmer && item.course_kh ? item.course_kh : item.course }}
                      </span>
                    </td>

                    <td class="py-3 px-3">
                      <span
                        class="px-2.5 py-0.5 rounded-full text-[10px] font-bold"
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
                    </td>

                    <td class="py-3 px-3 font-mono font-bold text-slate-900 dark:text-white tabular-nums whitespace-nowrap">
                      {{ item.duration }}
                    </td>

                    <td class="py-3 px-3 text-[11px] text-slate-500 dark:text-slate-400 whitespace-nowrap">
                      {{ isKhmer && item.time_kh ? item.time_kh : item.time }}
                    </td>

                    <td class="py-3 px-3 w-28">
                      <div class="flex items-center gap-2">
                        <div class="flex-1 h-1.5 rounded-full bg-slate-100 dark:bg-[#282a2c] overflow-hidden">
                          <div
                            :class="[item.progress_color, 'h-full rounded-full transition-all duration-500']"
                            :style="{ width: `${item.progress}%` }"
                          ></div>
                        </div>
                        <span class="text-[11px] font-mono font-bold text-slate-800 dark:text-slate-200 tabular-nums w-8 text-right">{{ item.progress }}%</span>
                      </div>
                    </td>

                    <td class="py-3 px-2 text-right">
                      <Link
                        :href="item.href || '/student/my-courses/enrolled'"
                        class="inline-flex w-7 h-7 rounded-full items-center justify-center text-slate-400 group-hover:text-indigo-600 dark:group-hover:text-indigo-300 group-hover:bg-indigo-50 dark:group-hover:bg-indigo-950/50 transition-colors"
                        :title="isKhmer ? 'បន្តសិក្សា' : 'Open'"
                      >
                        <ArrowUpRight class="w-4 h-4" />
                      </Link>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- RIGHT 4/12: Learning Streak & Recent Achievements -->
          <div class="lg:col-span-4 space-y-6">
            <!-- Learning Streak -->
            <div class="bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] rounded-[22px] p-5 shadow-[0_4px_24px_rgba(15,23,42,0.035)] space-y-4">
              <div class="flex items-center justify-between border-b border-slate-100 dark:border-[#2d2f31] pb-3">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                  {{ isKhmer ? 'ស្ទ្រីកសិក្សា ៧ ថ្ងៃចុងក្រោយ' : '7-Day Study Streak' }}
                </h3>
                <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                  {{ summary.active_days }}
                </span>
              </div>

              <div class="grid grid-cols-7 gap-1">
                <div
                  v-for="d in learningStreak.days"
                  :key="d.label"
                  class="flex flex-col items-center gap-1"
                  :title="`${d.label}: ${d.active ? (isKhmer ? 'សកម្ម' : 'Active') : (isKhmer ? 'គ្មានសកម្មភាព' : 'No study')}`"
                >
                  <div
                    :class="[
                      d.active
                        ? 'bg-emerald-500 text-white shadow-[0_2px_8px_rgba(16,185,129,0.35)]'
                        : 'bg-slate-100 dark:bg-[#25272a] border border-slate-200/80 dark:border-[#34373a] text-slate-400 dark:text-slate-600',
                      'w-7 h-7 rounded-full flex items-center justify-center'
                    ]"
                  >
                    <Check v-if="d.active" class="w-3.5 h-3.5 stroke-[2.5]" />
                    <span v-else class="w-1 h-1 rounded-full bg-current"></span>
                  </div>
                  <span class="text-[10px] font-mono text-slate-500 dark:text-slate-400">{{ d.date }}</span>
                </div>
              </div>
            </div>

            <!-- Recent Achievements -->
            <div class="bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] rounded-[22px] p-5 shadow-[0_4px_24px_rgba(15,23,42,0.035)] space-y-3.5">
              <div class="flex items-center justify-between border-b border-slate-100 dark:border-[#2d2f31] pb-3">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                  {{ isKhmer ? 'សមិទ្ធផលដែលទទួលបាន' : 'Recent Achievements' }}
                </h3>
                <Link href="/student/progress/achievements" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                  {{ isKhmer ? 'មើលទាំងអស់' : 'View All' }}
                </Link>
              </div>

              <div v-if="recentAchievements.length === 0" class="py-5 text-center space-y-1.5">
                <div class="w-10 h-10 rounded-2xl bg-slate-100 dark:bg-[#25272a] text-slate-400 flex items-center justify-center mx-auto">
                  <Award class="w-5 h-5" />
                </div>
                <p class="text-xs font-bold text-slate-800 dark:text-slate-200">
                  {{ isKhmer ? 'មិនទាន់មានសមិទ្ធផលនៅឡើយទេ' : 'No achievements unlocked yet' }}
                </p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                  {{ isKhmer ? 'បញ្ចប់មេរៀន និងធ្វើតេស្តដើម្បីទទួលបានស្លាកសញ្ញាដំបូង។' : 'Complete lessons and quizzes to unlock your first badge.' }}
                </p>
              </div>

              <div v-else class="space-y-2">
                <div
                  v-for="ach in recentAchievements"
                  :key="ach.id"
                  class="p-2.5 rounded-2xl bg-slate-50/90 dark:bg-[#151618] border border-slate-200/70 dark:border-[#2d2f31] flex items-center justify-between gap-3"
                >
                  <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-100 dark:border-indigo-800/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                      <BookOpen v-if="ach.id === 'first_lesson'" class="w-4 h-4" />
                      <Flame v-else-if="ach.id === 'streak'" class="w-4 h-4 text-orange-500" />
                      <Trophy v-else-if="ach.id === 'quiz'" class="w-4 h-4 text-emerald-500" />
                      <GraduationCap v-else-if="ach.id === 'certified'" class="w-4 h-4 text-amber-500" />
                      <Clock v-else class="w-4 h-4 text-blue-500" />
                    </div>
                    <div class="min-w-0">
                      <p class="text-xs font-bold text-slate-900 dark:text-white truncate">
                        {{ isKhmer && ach.title_kh ? ach.title_kh : ach.title }}
                      </p>
                      <p class="text-[10px] text-slate-500 dark:text-slate-400 truncate">
                        {{ isKhmer && ach.description_kh ? ach.description_kh : ach.description }}
                      </p>
                    </div>
                  </div>
                  <span class="text-[10px] text-slate-400 dark:text-slate-500 font-mono shrink-0">{{ ach.date.split(',')[0] }}</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </template>

    </div>

    <!-- ================= MODAL: SUMMARY REPORT ================= -->
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div
        v-if="isReportModalOpen"
        class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4"
        @click="isReportModalOpen = false"
      >
        <div
          class="bg-white dark:bg-[#1e1f20] border border-slate-200/80 dark:border-[#2d2f31] rounded-[24px] max-w-lg w-full p-6 space-y-5 shadow-2xl"
          @click.stop
        >
          <div class="border-b border-slate-100 dark:border-[#2d2f31] pb-4 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
              <div class="w-10 h-10 rounded-2xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                <BarChart3 class="w-5 h-5" />
              </div>
              <div>
                <h3 class="text-base font-extrabold text-slate-900 dark:text-white">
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
              class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 dark:bg-[#282a2c] dark:hover:bg-[#34373a] text-slate-500 dark:text-slate-300 flex items-center justify-center transition-colors cursor-pointer"
            >
              <X class="w-4 h-4" />
            </button>
          </div>

          <div class="grid grid-cols-2 gap-3 bg-slate-50 dark:bg-[#151618] p-4 rounded-2xl border border-slate-200/70 dark:border-[#2d2f31] text-xs">
            <div>
              <p class="text-slate-500 dark:text-slate-400">{{ isKhmer ? 'ថ្ងៃនេះ' : 'Today' }}</p>
              <p class="text-sm font-extrabold text-slate-900 dark:text-white font-mono mt-0.5">{{ summary.today_study_time || '0h 00m' }}</p>
            </div>
            <div>
              <p class="text-slate-500 dark:text-slate-400">{{ isKhmer ? 'សប្តាហ៍នេះ' : 'This Week' }}</p>
              <p class="text-sm font-extrabold text-slate-900 dark:text-white font-mono mt-0.5">{{ summary.this_week_study_time || '0h 00m' }}</p>
            </div>
            <div>
              <p class="text-slate-500 dark:text-slate-400">{{ isKhmer ? 'ម៉ោងសិក្សាសរុប' : 'Total Study Time' }}</p>
              <p class="text-sm font-extrabold text-slate-900 dark:text-white font-mono mt-0.5">{{ summary.total_study_time }}</p>
            </div>
            <div>
              <p class="text-slate-500 dark:text-slate-400">{{ isKhmer ? 'ស្ទ្រីកសិក្សា' : 'Learning Streak' }}</p>
              <p class="text-sm font-extrabold text-orange-600 dark:text-orange-400 font-mono mt-0.5">
                {{ learningStreak.current_streak }} {{ isKhmer ? 'ថ្ងៃ' : 'Days' }}
              </p>
            </div>
            <div>
              <p class="text-slate-500 dark:text-slate-400">{{ isKhmer ? 'មេរៀនបានបញ្ចប់' : 'Completed Lessons' }}</p>
              <p class="text-sm font-extrabold text-emerald-600 dark:text-emerald-400 font-mono mt-0.5">{{ summary.completed_lessons || 0 }}</p>
            </div>
            <div>
              <p class="text-slate-500 dark:text-slate-400">{{ isKhmer ? 'វគ្គសិក្សាបានចុះឈ្មោះ' : 'Enrolled Courses' }}</p>
              <p class="text-sm font-extrabold text-indigo-600 dark:text-indigo-300 font-mono mt-0.5">{{ summary.enrolled_courses || 0 }}</p>
            </div>
          </div>

          <p class="text-[11px] text-slate-500 dark:text-slate-400">
            {{ isKhmer ? 'របាយការណ៍នេះគណនាដោយផ្ទាល់ពីទិន្នន័យសិក្សាពិតប្រាកដក្នុងប្រព័ន្ធ E-LMS។' : 'Calculated directly from your verified learning records in E-LMS.' }}
          </p>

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
              @click="isReportModalOpen = false"
              class="px-4 py-2 rounded-full bg-slate-100 hover:bg-slate-200 dark:bg-[#282a2c] dark:hover:bg-[#34373a] text-slate-700 dark:text-slate-200 font-bold transition-colors cursor-pointer"
            >
              {{ isKhmer ? 'បិទ' : 'Close' }}
            </button>
          </div>
        </div>
      </div>
    </Transition>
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
  background: #cbd5e1;
  border-radius: 9999px;
}
:root.dark .custom-scrollbar::-webkit-scrollbar-thumb {
  background: #323539;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}
</style>
