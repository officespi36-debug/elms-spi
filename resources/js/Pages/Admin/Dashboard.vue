<script setup lang="ts">
import PlatformOverview from '@/Components/Admin/PlatformOverview.vue'
import PersonalPlan from '@/Components/Common/PersonalPlan.vue'
import type { PlanCard } from '@/Components/Common/planCard'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { ref, computed, defineAsyncComponent, onMounted } from 'vue'
import { router, Link, usePage } from '@inertiajs/vue3'
const VueApexCharts = defineAsyncComponent(() => import('vue3-apexcharts'))
import { useLanguage } from '@/Services/i18n'
import { ago } from '@/composables/useAdminInbox'
import { isDark } from '@/composables/useTheme'

const { currentLang, t } = useLanguage()

interface Named { name: string | null; name_kh?: string | null }
interface Series { categories: string[]; enrollments: number[]; completions: number[] }
interface TopCourseItem extends Named {
  id: number
  index: number
  major: string | null
  major_kh?: string | null
  students: number
  completed: number
  pass: string
  instructor: string | null
}
type AlertType = 'at_risk' | 'courses_review' | 'teachers_review' | 'announcements'

const props = defineProps<{
  plan?: PlanCard[]
  platform?: { database: string; cdn: boolean; ga4: boolean; gtm: boolean; turnstile: boolean | null }
  stats: {
    total_students: number
    active_students: number
    total_teachers: number
    teaching_teachers: number
    total_courses: number
    published_courses: number
    at_risk_students: number
    completion_rate: number
  }
  academicProgress: {
    completed_count: number
    completed_pct: number
    in_progress_count: number
    in_progress_pct: number
    not_started_count: number
    not_started_pct: number
    certificates_count: number
    total_enrolled: number
  }
  studentsByMajor: Array<Named & { id: number; count: number; pct: number }>
  topCourses: TopCourseItem[]
  academicStructure: { majors: number; departments: number; faculties: number; lessons: number; quizzes: number }
  adminAlerts: Array<{ type: AlertType; count: number; items: any[] }>
  recentActivities: Array<{ type: 'enrollment' | 'quiz' | 'assignment' | 'certificate'; name: string; subject: string | null; score: number | null; at: string }>
  deptWiseEnrollment: Array<Named & { id: number; count: number; pct: number }>
  enrollmentChartData: { daily: Series; weekly: Series; monthly: Series }
  passRate: { categories: string[]; rates: Array<number | null> }
  period: { key: string; new_students: number; new_enrollments: number }
}>()

const km = computed(() => currentLang.value === 'km')
const named = (row: Named) => (km.value ? row.name_kh || row.name : row.name || row.name_kh) || t('មិនទាន់កំណត់', 'Not set')
const majorOf = (row: { major?: string | null; major_kh?: string | null }) => named({ name: row.major ?? null, name_kh: row.major_kh })

// The period chosen in the top bar.
const periodName = computed(() => ({
  today: t('ថ្ងៃនេះ', 'today'),
  yesterday: t('ម្សិលមិញ', 'yesterday'),
  week: t('សប្តាហ៍នេះ', 'this week'),
  month: t('ខែនេះ', 'this month'),
  term: t('ឆមាសនេះ', 'this semester'),
  year: t('ឆ្នាំសិក្សានេះ', 'this academic year'),
  custom: t('ថ្ងៃដែលបានជ្រើស', 'on the chosen day'),
} as Record<string, string>)[props.period.key])

const MONTHS_KM = ['មករា', 'កុម្ភៈ', 'មីនា', 'មេសា', 'ឧសភា', 'មិថុនា', 'កក្កដា', 'សីហា', 'កញ្ញា', 'តុលា', 'វិច្ឆិកា', 'ធ្នូ']
const MONTHS_EN = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
// '2026-12' or '2026-12-23'
const dateLabel = (key: string) => {
  const [, month, day] = key.split('-').map(Number)
  const name = (km.value ? MONTHS_KM : MONTHS_EN)[month - 1]
  return day ? `${day} ${name}` : name
}

const MAJOR_COLORS = ['#f59e0b', '#2563eb', '#10b981', '#8b5cf6', '#ef4444', '#0891b2', '#94a3b8']

const ALERTS: Record<AlertType, () => { title: string; desc: string; button: string }> = {
  at_risk: () => ({ title: t('និស្សិតប្រឈមហានិភ័យ', 'At-risk students'), desc: riskRule.value, button: t('ពិនិត្យ', 'Review') }),
  courses_review: () => ({ title: t('វគ្គសិក្សារង់ចាំអនុម័ត', 'Courses to approve'), desc: t('គ្រូបានដាក់ស្នើរួច', 'Handed in by teachers'), button: t('ពិនិត្យ', 'Review') }),
  teachers_review: () => ({ title: t('គណនីគ្រូរង់ចាំ', 'Teachers waiting'), desc: t('ត្រូវការផ្ទៀងផ្ទាត់', 'Need to be verified'), button: t('ពិនិត្យ', 'Review') }),
  announcements: () => ({ title: t('សេចក្តីប្រកាសរង់ចាំផ្សាយ', 'Announcements'), desc: t('បានកំណត់ពេលផ្សាយ', 'Scheduled to be sent'), button: t('មើល', 'View') }),
}
const riskRule = computed(() => t('មិនរៀន ១៤ ថ្ងៃ ឬពិន្ទុតេស្តក្រោម ៥០%', 'No learning for 14 days, or quiz average under 50%'))
const openAlerts = computed(() => props.adminAlerts.filter(alert => alert.count > 0))

const activityText = (act: { type: string; subject: string | null }) => [({
  enrollment: t('ចុះឈ្មោះរៀន', 'Enrolled in'),
  quiz: t('ធ្វើតេស្ត', 'Took quiz'),
  assignment: t('ប្រគល់កិច្ចការ', 'Handed in'),
  certificate: t('ទទួលវិញ្ញាបនបត្រ', 'Earned certificate'),
} as Record<string, string>)[act.type], act.subject].filter(Boolean).join(': ')
const activityBadge = (act: { type: string; score: number | null }) => act.score !== null ? `${act.score}%` : ({
  enrollment: t('ចុះឈ្មោះ', 'Enrolled'),
  quiz: t('តេស្ត', 'Quiz'),
  assignment: t('រង់ចាំពិន្ទុ', 'Not graded'),
  certificate: t('វិញ្ញាបនបត្រ', 'Certificate'),
} as Record<string, string>)[act.type]

const page = usePage<any>()

// The top bar remembers the period on this device; ask for it when the address does not name one.
onMounted(() => {
  if (new URLSearchParams(window.location.search).has('period')) return
  let period: string | null = null
  let date: string | null = null
  try {
    period = localStorage.getItem('elms_admin_date_preset')
    date = localStorage.getItem('elms_admin_custom_date')
  } catch {}
  if (period && period !== props.period.key) {
    router.reload({ only: ['period'], data: period === 'custom' ? { period, date } : { period } })
  }
})

// Timeframe toggle state
const chartTimeframe = ref<'daily' | 'weekly' | 'monthly'>('monthly')
const isProcessingAction = ref(false)
const actionToast = ref('')

// Interactive Modal State
const activeModal = ref<'none' | 'at_risk' | 'courses_review' | 'teachers_review' | 'announcements' | 'course_detail'>('none')
const selectedCourse = ref<TopCourseItem | null>(null)

function openCourseDetail(course: TopCourseItem) {
  selectedCourse.value = course
  activeModal.value = 'course_detail'
}

function openAlertModal(type: string) {
  if (type === 'at_risk') activeModal.value = 'at_risk'
  else if (type === 'courses_review') activeModal.value = 'courses_review'
  else if (type === 'teachers_review') activeModal.value = 'teachers_review'
  else if (type === 'announcements') activeModal.value = 'announcements'
}

function closeModal() {
  activeModal.value = 'none'
  selectedCourse.value = null
}

function showToast(msg: string) {
  actionToast.value = msg
  setTimeout(() => {
    actionToast.value = ''
  }, 3000)
}

// ── REAL BACKEND OPERATIONAL ACTIONS ──────────────────────────

function executeApproveCourses() {
  isProcessingAction.value = true
  router.post('/admin/dashboard/approve-courses', {}, {
    preserveScroll: true,
    onSuccess: () => {
      showToast(page.props.flash?.success || t('រួចរាល់', 'Done'))
      closeModal()
    },
    onFinish: () => {
      isProcessingAction.value = false
    }
  })
}

function executeVerifyTeachers() {
  isProcessingAction.value = true
  router.post('/admin/dashboard/verify-teachers', {}, {
    preserveScroll: true,
    onSuccess: () => {
      showToast(page.props.flash?.success || t('រួចរាល់', 'Done'))
      closeModal()
    },
    onFinish: () => {
      isProcessingAction.value = false
    }
  })
}

function executeInterveneAtRisk() {
  isProcessingAction.value = true
  router.post('/admin/dashboard/intervene-at-risk', {}, {
    preserveScroll: true,
    onSuccess: () => {
      showToast(page.props.flash?.success || t('រួចរាល់', 'Done'))
      closeModal()
    },
    onFinish: () => {
      isProcessingAction.value = false
    }
  })
}

function executeBroadcastAnnouncement() {
  isProcessingAction.value = true
  router.post('/admin/dashboard/broadcast-announcement', {}, {
    preserveScroll: true,
    onSuccess: () => {
      showToast(page.props.flash?.success || t('រួចរាល់', 'Done'))
      closeModal()
    },
    onFinish: () => {
      isProcessingAction.value = false
    }
  })
}

function downloadExportReport() {
  window.open('/admin/dashboard/export-report', '_blank')
}

// ── ROW 2: Enrollment & Completion Trends Dual Area Chart ──
const chartData = computed(() => props.enrollmentChartData[chartTimeframe.value])
const currentChartCategories = computed(() => chartData.value.categories.map(dateLabel))

const enrollmentChartSeries = computed(() => [
  { name: t('ការចុះឈ្មោះថ្មី', 'New Enrollments'), data: chartData.value.enrollments },
  { name: t('ការបញ្ចប់វគ្គ', 'Course Completions'), data: chartData.value.completions },
])

const enrollmentChartOptions = computed<any>(() => ({
  chart: {
    type: 'area',
    toolbar: { show: false },
    background: 'transparent',
    parentHeightOffset: 0,
    animations: {
      enabled: true,
      dynamicAnimation: {
        enabled: false,
      },
    },
  },
  colors: ['#2563eb', '#10b981'],
  stroke: { curve: 'smooth', width: 2.5 },
  dataLabels: { enabled: false },
  fill: {
    type: 'gradient',
    gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0.05 }
  },
  xaxis: {
    categories: currentChartCategories.value,
    labels: {
      style: {
        colors: isDark.value ? '#94a3b8' : '#64748b',
        fontSize: '11px',
        fontWeight: 600
      },
    },
    axisBorder: { show: true, color: isDark.value ? '#334155' : '#e2e8f0' },
    axisTicks: { show: false },
  },
  yaxis: {
    min: 0,
    // An empty chart still gets a scale of whole numbers.
    max: Math.max(...chartData.value.enrollments, ...chartData.value.completions) < 4 ? 4 : undefined,
    forceNiceScale: true,
    decimalsInFloat: 0,
    labels: {
      formatter: (val: number) => `${Math.round(val)}`,
      style: {
        colors: isDark.value ? '#94a3b8' : '#64748b',
        fontSize: '11px',
        fontWeight: 600
      },
    },
  },
  grid: {
    borderColor: isDark.value ? '#334155' : '#f1f5f9',
    strokeDashArray: 3,
  },
  legend: { show: false },
  tooltip: { theme: isDark.value ? 'dark' : 'light' }
}))

// ── ROW 2: Students by Major Donut Chart ──
const majorDonutSeries = computed(() => props.studentsByMajor.map(m => m.count))

const majorDonutOptions = computed<any>(() => ({
  chart: {
    type: 'donut',
    background: 'transparent',
    animations: {
      enabled: true,
      dynamicAnimation: {
        enabled: false,
      },
    },
  },
  labels: props.studentsByMajor.map(named),
  colors: MAJOR_COLORS,
  legend: { show: false },
  stroke: { colors: [isDark.value ? '#0f172a' : '#ffffff'], width: 3 },
  dataLabels: { enabled: false },
  plotOptions: {
    pie: {
      donut: {
        size: '72%',
        labels: { show: false }
      }
    }
  },
  tooltip: { theme: isDark.value ? 'dark' : 'light' }
}))

// ── ROW 4: share of passed quizzes, month by month ──
const latestPassRate = computed(() => {
  const at = props.passRate.rates.findLastIndex(rate => rate !== null)
  return at < 0 ? null : { rate: props.passRate.rates[at], month: dateLabel(props.passRate.categories[at]) }
})
const passRateOptions = computed<any>(() => {
  const text = { colors: isDark.value ? '#94a3b8' : '#64748b', fontSize: '11px', fontWeight: 600 }
  return {
    chart: { type: 'bar', toolbar: { show: false }, background: 'transparent' },
    colors: ['#10b981'],
    plotOptions: { bar: { borderRadius: 6, columnWidth: '38%' } },
    dataLabels: { enabled: false },
    xaxis: { categories: props.passRate.categories.map(dateLabel), labels: { style: text } },
    yaxis: { min: 0, max: 100, tickAmount: 5, labels: { formatter: (val: number) => `${Math.round(val)}%`, style: text } },
    tooltip: { theme: isDark.value ? 'dark' : 'light' },
    grid: { borderColor: isDark.value ? '#334155' : '#f1f5f9', strokeDashArray: 3 },
  }
})

// ── Alert Finders ──
const atRiskAlert = computed(() => props.adminAlerts?.find(a => a.type === 'at_risk'))
const coursesReviewAlert = computed(() => props.adminAlerts?.find(a => a.type === 'courses_review'))
const teachersReviewAlert = computed(() => props.adminAlerts?.find(a => a.type === 'teachers_review'))
const announcementsAlert = computed(() => props.adminAlerts?.find(a => a.type === 'announcements'))
</script>

<template>
  <AdminLayout :title="t('ផ្ទាំងគ្រប់គ្រង Admin', 'Admin Dashboard')">
    <div class="space-y-4 text-slate-800 dark:text-slate-100 font-sans pb-12">
      <div v-if="plan?.length" class="calendar-shell bg-transparent!"><PersonalPlan :cards="plan" /></div>

      <!-- ── ROW 1: 6 TOP KPI CARDS (Real Live Data Linked to Subsystems) ── -->
      <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3.5">
        
        <!-- Card 1: Total Students ➔ Royal Purple/Violet -->
        <Link
          href="/admin/user-management/students"
          class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#7c3aed] to-[#6366f1] text-white p-4 shadow-sm hover:shadow-lg hover:scale-[1.02] active:scale-[0.99] transition-all flex flex-col justify-between group cursor-pointer"
          :title="t('ចុចដើម្បីគ្រប់គ្រងនិស្សិត', 'Click to manage students')"
        >
          <div>
            <div class="flex items-center justify-between">
              <span class="text-[11px] font-bold tracking-wide uppercase text-white/90">{{ t('និស្សិតសរុប', "TOTAL STUDENTS") }}</span>
              <div class="text-white/95 group-hover:text-white group-hover:scale-105 transition-transform duration-200 shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-11 h-11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M8 8V6a4 4 0 0 1 8 0v2" />
                  <path d="M5 8h14l-1.3 12.2a2 2 0 0 1-2 1.8H8.3a2 2 0 0 1-2-1.8L5 8z" />
                  <path d="M9 8v5" />
                  <path d="M15 8v5" />
                </svg>
              </div>
            </div>
            <h4 class="text-2xl font-black tracking-tight text-white mt-1">
              {{ (props.stats?.total_students || 0).toLocaleString() }}
            </h4>
            <p class="text-[11px] text-white/95 font-medium mt-0.5 flex items-center gap-1">
              <span>+{{ props.period.new_students.toLocaleString() }} {{ periodName }}</span>
            </p>
          </div>
          <div class="mt-2 -mx-4 -mb-4 overflow-hidden rounded-b-2xl">
            <svg class="w-full h-10 text-white" viewBox="0 0 100 25" preserveAspectRatio="none" aria-hidden="true">
              <g transform="translate(0 4)" opacity="0.10">
                <path d="M0 18 Q 20 4, 40 14 T 70 6 T 100 12 L 100 25 L 0 25 Z" fill="currentColor"/>
              </g>
              <path d="M0 18 Q 20 4, 40 14 T 70 6 T 100 12 L 100 25 L 0 25 Z" fill="currentColor" opacity="0.20"/>
              <path d="M0 18 Q 20 4, 40 14 T 70 6 T 100 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" opacity="0.9"/>
            </svg>
          </div>
        </Link>

        <!-- Card 2: Total Courses ➔ Emerald Green -->
        <Link
          href="/admin/course-module/all"
          class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#10b981] to-[#059669] text-white p-4 shadow-sm hover:shadow-lg hover:scale-[1.02] active:scale-[0.99] transition-all flex flex-col justify-between group cursor-pointer"
          :title="t('ចុចដើម្បីគ្រប់គ្រងវគ្គសិក្សា', 'Click to manage courses')"
        >
          <div>
            <div class="flex items-center justify-between">
              <span class="text-[11px] font-bold tracking-wide uppercase text-white/90">{{ t('វគ្គសិក្សាសរុប', 'TOTAL COURSES') }}</span>
              <div class="text-white/95 group-hover:text-white group-hover:scale-105 transition-transform duration-200 shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-11 h-11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
                  <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
                </svg>
              </div>
            </div>
            <h4 class="text-2xl font-black tracking-tight text-white mt-1">
              {{ (props.stats?.total_courses || 0).toLocaleString() }}
            </h4>
            <p class="text-[11px] text-white/95 font-medium mt-0.5 flex items-center gap-1">
              <span>{{ props.stats.published_courses.toLocaleString() }} {{ t('បានផ្សព្វផ្សាយ', 'published') }}</span>
            </p>
          </div>
          <div class="mt-2 -mx-4 -mb-4 overflow-hidden rounded-b-2xl">
            <svg class="w-full h-10 text-white" viewBox="0 0 100 25" preserveAspectRatio="none" aria-hidden="true">
              <g transform="translate(0 4)" opacity="0.10">
                <path d="M0 20 Q 25 8, 45 16 T 75 4 T 100 10 L 100 25 L 0 25 Z" fill="currentColor"/>
              </g>
              <path d="M0 20 Q 25 8, 45 16 T 75 4 T 100 10 L 100 25 L 0 25 Z" fill="currentColor" opacity="0.20"/>
              <path d="M0 20 Q 25 8, 45 16 T 75 4 T 100 10" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" opacity="0.9"/>
            </svg>
          </div>
        </Link>

        <!-- Card 3: Total Teachers ➔ Vivid Orange -->
        <Link
          href="/admin/user-management/teachers"
          class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#f97316] to-[#ea580c] text-white p-4 shadow-sm hover:shadow-lg hover:scale-[1.02] active:scale-[0.99] transition-all flex flex-col justify-between group cursor-pointer"
          :title="t('ចុចដើម្បីគ្រប់គ្រងសាស្ត្រាចារ្យ', 'Click to manage faculty')"
        >
          <div>
            <div class="flex items-center justify-between">
              <span class="text-[11px] font-bold tracking-wide uppercase text-white/90">{{ t('សាស្ត្រាចារ្យសរុប', "TOTAL TEACHERS") }}</span>
              <div class="text-white/95 group-hover:text-white group-hover:scale-105 transition-transform duration-200 shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-11 h-11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                  <circle cx="9" cy="7" r="4" />
                  <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                  <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                </svg>
              </div>
            </div>
            <h4 class="text-2xl font-black tracking-tight text-white mt-1">
              {{ (props.stats?.total_teachers || 0).toLocaleString() }}
            </h4>
            <p class="text-[11px] text-white/95 font-medium mt-0.5 flex items-center gap-1">
              <span>{{ props.stats.teaching_teachers.toLocaleString() }} {{ t('នាក់មានវគ្គបង្រៀន', 'with courses') }}</span>
            </p>
          </div>
          <div class="mt-2 -mx-4 -mb-4 overflow-hidden rounded-b-2xl">
            <svg class="w-full h-10 text-white" viewBox="0 0 100 25" preserveAspectRatio="none" aria-hidden="true">
              <g transform="translate(0 4)" opacity="0.10">
                <path d="M0 16 Q 20 22, 45 8 T 75 14 T 100 4 L 100 25 L 0 25 Z" fill="currentColor"/>
              </g>
              <path d="M0 16 Q 20 22, 45 8 T 75 14 T 100 4 L 100 25 L 0 25 Z" fill="currentColor" opacity="0.20"/>
              <path d="M0 16 Q 20 22, 45 8 T 75 14 T 100 4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" opacity="0.9"/>
            </svg>
          </div>
        </Link>

        <!-- Card 4: Active Students ➔ Royal Blue -->
        <Link
          href="/admin/user-management/students"
          class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#0284c7] to-[#2563eb] text-white p-4 shadow-sm hover:shadow-lg hover:scale-[1.02] active:scale-[0.99] transition-all flex flex-col justify-between group cursor-pointer"
          :title="t('ចុចដើម្បីមើលនិស្សិត', 'Click to view students')"
        >
          <div>
            <div class="flex items-center justify-between">
              <span class="text-[11px] font-bold tracking-wide uppercase text-white/90">{{ t('និស្សិតសកម្ម', 'ACTIVE STUDENTS') }}</span>
              <div class="text-white/95 group-hover:text-white group-hover:scale-105 transition-transform duration-200 shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-11 h-11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M22 12h-4l-3 9L9 3l-3 9H2" />
                </svg>
              </div>
            </div>
            <h4 class="text-2xl font-black tracking-tight text-white mt-1">
              {{ (props.stats?.active_students || 0).toLocaleString() }}
            </h4>
            <p class="text-[11px] text-white/95 font-medium mt-0.5 flex items-center gap-1">
              <span>{{ t('បានរៀនក្នុង ៣០ ថ្ងៃ', 'learned in the last 30 days') }}</span>
            </p>
          </div>
          <div class="mt-2 -mx-4 -mb-4 overflow-hidden rounded-b-2xl">
            <svg class="w-full h-10 text-white" viewBox="0 0 100 25" preserveAspectRatio="none" aria-hidden="true">
              <g transform="translate(0 4)" opacity="0.10">
                <path d="M0 18 Q 20 6, 45 16 T 75 8 T 100 14 L 100 25 L 0 25 Z" fill="currentColor"/>
              </g>
              <path d="M0 18 Q 20 6, 45 16 T 75 8 T 100 14 L 100 25 L 0 25 Z" fill="currentColor" opacity="0.20"/>
              <path d="M0 18 Q 20 6, 45 16 T 75 8 T 100 14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" opacity="0.9"/>
            </svg>
          </div>
        </Link>

        <!-- Card 5: Course Completion Rate ➔ Bright Rose/Pink -->
        <Link
          href="/admin/progress?tab=course"
          class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#ec4899] to-[#e11d48] text-white p-4 shadow-sm hover:shadow-lg hover:scale-[1.02] active:scale-[0.99] transition-all flex flex-col justify-between group cursor-pointer"
          :title="t('ចុចដើម្បីមើលរបាយការណ៍បញ្ចប់វគ្គ', 'Click to view completion report')"
        >
          <div>
            <div class="flex items-center justify-between">
              <span class="text-[11px] font-bold tracking-wide uppercase text-white/90">{{ t('អត្រាបញ្ចប់វគ្គ', 'COMPLETION RATE') }}</span>
              <div class="text-white/95 group-hover:text-white group-hover:scale-105 transition-transform duration-200 shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-11 h-11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6" />
                  <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18" />
                  <path d="M4 22h16" />
                  <path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22" />
                  <path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22" />
                  <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z" />
                </svg>
              </div>
            </div>
            <h4 class="text-2xl font-black tracking-tight text-white mt-1">
              {{ props.stats?.completion_rate || 0 }}%
            </h4>
            <p class="text-[11px] text-white/95 font-medium mt-0.5 flex items-center gap-1">
              <span>{{ props.academicProgress.completed_count.toLocaleString() }} / {{ props.academicProgress.total_enrolled.toLocaleString() }} {{ t('ការចុះឈ្មោះ', 'enrollments') }}</span>
            </p>
          </div>
          <div class="mt-2 -mx-4 -mb-4 overflow-hidden rounded-b-2xl">
            <svg class="w-full h-10 text-white" viewBox="0 0 100 25" preserveAspectRatio="none" aria-hidden="true">
              <g transform="translate(0 4)" opacity="0.10">
                <path d="M0 19 Q 25 10, 50 18 T 80 8 T 100 12 L 100 25 L 0 25 Z" fill="currentColor"/>
              </g>
              <path d="M0 19 Q 25 10, 50 18 T 80 8 T 100 12 L 100 25 L 0 25 Z" fill="currentColor" opacity="0.20"/>
              <path d="M0 19 Q 25 10, 50 18 T 80 8 T 100 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" opacity="0.9"/>
            </svg>
          </div>
        </Link>

        <!-- Card 6: At-Risk Students ➔ Teal/Cyan -->
        <component
          :is="atRiskAlert ? 'button' : 'div'"
          :type="atRiskAlert ? 'button' : undefined"
          @click="atRiskAlert && openAlertModal('at_risk')"
          class="text-left w-full relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#06b6d4] to-[#0d9488] text-white p-4 shadow-sm hover:shadow-lg hover:scale-[1.02] active:scale-[0.99] transition-all flex flex-col justify-between group" :class="atRiskAlert ? 'cursor-pointer' : ''"
          :title="riskRule"
        >
          <div>
            <div class="flex items-center justify-between">
              <span class="text-[11px] font-bold tracking-wide uppercase text-white/90">{{ t('និស្សិតប្រឈមហានិភ័យ', 'AT-RISK STUDENTS') }}</span>
              <div class="text-white/95 group-hover:text-white group-hover:scale-105 transition-transform duration-200 shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-11 h-11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" />
                  <line x1="12" y1="9" x2="12" y2="13" />
                  <line x1="12" y1="17" x2="12.01" y2="17" />
                </svg>
              </div>
            </div>
            <h4 class="text-2xl font-black tracking-tight text-white mt-1">
              {{ props.stats?.at_risk_students || 0 }}
            </h4>
            <p class="text-[11px] text-white/95 font-medium mt-0.5 flex items-center gap-1">
              <span>{{ riskRule }}</span>
            </p>
          </div>
          <div class="mt-2 -mx-4 -mb-4 overflow-hidden rounded-b-2xl">
            <svg class="w-full h-10 text-white" viewBox="0 0 100 25" preserveAspectRatio="none" aria-hidden="true">
              <g transform="translate(0 4)" opacity="0.10">
                <path d="M0 12 Q 25 20, 50 10 T 75 16 T 100 6 L 100 25 L 0 25 Z" fill="currentColor"/>
              </g>
              <path d="M0 12 Q 25 20, 50 10 T 75 16 T 100 6 L 100 25 L 0 25 Z" fill="currentColor" opacity="0.20"/>
              <path d="M0 12 Q 25 20, 50 10 T 75 16 T 100 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" opacity="0.9"/>
            </svg>
          </div>
        </component>

      </div>

      <!-- ── ROW 2: 3-COLUMN ANALYTICS SECTION (Dynamic DB Series) ── -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
        
        <!-- Col 1 (5/12): Enrollment & Completion Trends Dual Area Chart -->
        <div class="lg:col-span-5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-xs dark:shadow-none flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3 mb-3">
              <div>
                <h3 class="font-bold text-sm text-slate-900 dark:text-white">
                  {{ t('និន្នាការចុះឈ្មោះ និងបញ្ចប់វគ្គ', 'Enrollment & Completion Trends') }}
                </h3>
                <div class="flex items-center gap-3 mt-1 text-xs">
                  <div class="flex items-center gap-1.5 font-semibold text-blue-600 dark:text-blue-400">
                    <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>
                    <span>{{ t('ចុះឈ្មោះថ្មី', 'New Enrollments') }}</span>
                  </div>
                  <div class="flex items-center gap-1.5 font-semibold text-emerald-600 dark:text-emerald-400">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span>
                    <span>{{ t('បញ្ចប់វគ្គ', 'Completions') }}</span>
                  </div>
                </div>
              </div>
              <select
                v-model="chartTimeframe"
                class="text-xs bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-2.5 py-1 font-semibold text-slate-700 dark:text-slate-200 cursor-pointer focus:outline-none"
              >
                <option value="monthly">{{ t('ប្រចាំខែ', 'Monthly') }}</option>
                <option value="weekly">{{ t('ប្រចាំសប្តាហ៍', 'Weekly') }}</option>
                <option value="daily">{{ t('ប្រចាំថ្ងៃ', 'Daily') }}</option>
              </select>
            </div>

            <!-- ApexCharts Area -->
            <div class="h-64 w-full">
              <VueApexCharts
                :key="'chart-' + chartTimeframe + currentLang"
                type="area"
                height="100%"
                :options="enrollmentChartOptions"
                :series="enrollmentChartSeries"
              />
            </div>
          </div>
        </div>

        <!-- Col 2 (4/12): Students by Major Donut Chart (Real DB Majors) -->
        <div class="lg:col-span-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-xs dark:shadow-none flex flex-col justify-between">
          <div>
            <div class="border-b border-slate-100 dark:border-slate-800 pb-3 mb-3">
              <h3 class="font-bold text-sm text-slate-900 dark:text-white">
                {{ t('ការបែងចែកនិស្សិតតាមជំនាញ', 'Students by Academic Major') }}
              </h3>
            </div>

            <div class="flex items-center justify-between gap-3 mt-2">
              <!-- Center Donut Chart with Cap Icon -->
              <div class="relative w-36 h-36 shrink-0 flex items-center justify-center">
                <VueApexCharts
                  :key="'donut-' + currentLang + props.studentsByMajor.length"
                  type="donut"
                  width="145"
                  height="145"
                  :options="majorDonutOptions"
                  :series="majorDonutSeries"
                />
                <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                  <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-slate-800 dark:text-slate-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                    <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                  </svg>
                </div>
              </div>

              <!-- Vertical Right Legend (Real Database Majors) -->
              <div class="space-y-1.5 flex-1 min-w-0 text-xs">
                <Link
                  v-for="(major, idx) in props.studentsByMajor"
                  :key="major.id"
                  href="/admin/academic-structure/majors"
                  class="flex items-center justify-between p-1 -mx-1 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800/60 cursor-pointer transition-colors group"
                >
                  <div class="flex items-center gap-2 min-w-0">
                    <span
                      class="w-2.5 h-2.5 rounded-full shrink-0"
                      :style="{ background: MAJOR_COLORS[idx % MAJOR_COLORS.length] }"
                    ></span>
                    <div class="min-w-0">
                      <p class="font-bold text-slate-800 dark:text-slate-100 group-hover:text-blue-600 dark:group-hover:text-blue-400 leading-tight text-xs">
                        {{ named(major) }}
                      </p>
                      <p class="text-[10px] text-slate-400 font-medium leading-none mt-0.5">{{ (major.count || 0).toLocaleString() }} {{ t('នាក់', 'Students') }}</p>
                    </div>
                  </div>
                  <span class="font-black text-slate-900 dark:text-white shrink-0 ml-2 text-xs">{{ major.pct }}%</span>
                </Link>
                <p v-if="!props.studentsByMajor.length" class="text-slate-400">{{ t('មិនទាន់មាននិស្សិត', 'No students yet') }}</p>
              </div>
            </div>
          </div>
        </div>

        <!-- Col 3 (3/12): Academic Progress Breakdown (Pure Database Queries) -->
        <div class="lg:col-span-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-xs dark:shadow-none flex flex-col justify-between">
          <div>
            <div class="border-b border-slate-100 dark:border-slate-800 pb-3 mb-3">
              <h3 class="font-bold text-sm text-slate-900 dark:text-white">
                {{ t('ស្ថានភាពវឌ្ឍនភាពសិក្សា', 'Academic Progress Status') }}
              </h3>
            </div>

            <div class="space-y-1.5 mt-2 text-xs">
              <Link href="/admin/progress?tab=course" class="flex items-center justify-between p-1.5 -mx-1.5 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800/60 cursor-pointer transition-colors group">
                <div class="flex items-center gap-2.5">
                  <div class="w-7 h-7 rounded-lg bg-emerald-100 dark:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                      <polyline points="20 6 9 17 4 12" />
                    </svg>
                  </div>
                  <span class="font-bold text-slate-800 dark:text-slate-200 group-hover:text-emerald-600 dark:group-hover:text-emerald-400">{{ t('បានបញ្ចប់', 'Completed') }}</span>
                </div>
                <div class="text-right">
                  <span class="font-bold text-slate-900 dark:text-white">{{ (props.academicProgress?.completed_count || 0).toLocaleString() }}</span>
                  <span class="ml-2 text-slate-400 font-semibold">{{ props.academicProgress?.completed_pct || 0 }}%</span>
                </div>
              </Link>

              <Link href="/admin/enrollment/courses" class="flex items-center justify-between p-1.5 -mx-1.5 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800/60 cursor-pointer transition-colors group">
                <div class="flex items-center gap-2.5">
                  <div class="w-7 h-7 rounded-lg bg-blue-100 dark:bg-blue-500/20 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
                      <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" />
                    </svg>
                  </div>
                  <span class="font-bold text-slate-800 dark:text-slate-200 group-hover:text-blue-600 dark:group-hover:text-blue-400">{{ t('កំពុងរៀន', 'In Progress') }}</span>
                </div>
                <div class="text-right">
                  <span class="font-bold text-slate-900 dark:text-white">{{ (props.academicProgress?.in_progress_count || 0).toLocaleString() }}</span>
                  <span class="ml-2 text-slate-400 font-semibold">{{ props.academicProgress?.in_progress_pct || 0 }}%</span>
                </div>
              </Link>

              <Link href="/admin/user-management/students" class="flex items-center justify-between p-1.5 -mx-1.5 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800/60 cursor-pointer transition-colors group">
                <div class="flex items-center gap-2.5">
                  <div class="w-7 h-7 rounded-lg bg-amber-100 dark:bg-amber-500/20 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M5 22h14" />
                      <path d="M5 2h14" />
                      <path d="M17 22v-4.172a2 2 0 0 0-.586-1.414L12 12l-4.414 4.414A2 2 0 0 0 7 17.828V22" />
                      <path d="M7 2v4.172a2 2 0 0 0 .586 1.414L12 12l4.414-4.414A2 2 0 0 0 17 6.172V2" />
                    </svg>
                  </div>
                  <span class="font-bold text-slate-800 dark:text-slate-200 group-hover:text-amber-600 dark:group-hover:text-amber-400">{{ t('មិនទាន់ចាប់ផ្ដើម', 'Not Started') }}</span>
                </div>
                <div class="text-right">
                  <span class="font-bold text-slate-900 dark:text-white">{{ (props.academicProgress?.not_started_count || 0).toLocaleString() }}</span>
                  <span class="ml-2 text-slate-400 font-semibold">{{ props.academicProgress?.not_started_pct || 0 }}%</span>
                </div>
              </Link>

              <Link href="/admin/verify-certificate" class="flex items-center justify-between p-1.5 -mx-1.5 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800/60 cursor-pointer transition-colors group">
                <div class="flex items-center gap-2.5">
                  <div class="w-7 h-7 rounded-lg bg-orange-100 dark:bg-orange-500/20 text-orange-600 dark:text-orange-400 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="12" cy="8" r="6" />
                      <path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11" />
                    </svg>
                  </div>
                  <span class="font-bold text-slate-800 dark:text-slate-200 group-hover:text-purple-600 dark:group-hover:text-purple-400">{{ t('វិញ្ញាបនបត្រចេញរួច', 'Certificates') }}</span>
                </div>
                <div class="text-right">
                  <span class="font-bold text-slate-900 dark:text-white">{{ (props.academicProgress?.certificates_count || 0).toLocaleString() }}</span>
                </div>
              </Link>
            </div>
          </div>

          <!-- Total Enrolled bottom border -->
          <Link href="/admin/enrollment/courses" class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-xs mt-3 hover:text-blue-600 dark:hover:text-blue-400 transition-colors cursor-pointer group">
            <span class="font-bold text-slate-700 dark:text-slate-300 group-hover:text-blue-600 dark:group-hover:text-blue-400">{{ t('ការចុះឈ្មោះសរុប', 'Total Enrollments') }}</span>
            <span class="font-black text-emerald-600 dark:text-emerald-400 text-sm">{{ props.academicProgress.total_enrolled.toLocaleString() }}</span>
          </Link>
        </div>

      </div>

      <!-- ── ROW 3: 3-COLUMN OPERATIONAL SECTION (Real Database Courses & Alerts) ── -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
        
        <!-- Col 1 (5/12): Top Performing Courses Table (Human-Crafted Academic Table) -->
        <div class="lg:col-span-5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-xs dark:shadow-none flex flex-col justify-between">
          <div>
            <div class="border-b border-slate-100 dark:border-slate-800 pb-3 mb-3 flex items-center justify-between">
              <div>
                <h3 class="font-bold text-sm text-slate-900 dark:text-white">
                  {{ t('វគ្គសិក្សាដែលមានលទ្ធផលខ្ពស់បំផុត', 'Top Performing Courses') }}
                </h3>
                <p class="text-[11px] text-slate-400 mt-0.5">{{ t('វគ្គសិក្សាដែលមាននិស្សិតបញ្ចប់ច្រើនជាងគេ', 'Courses with the highest completion rate') }}</p>
              </div>
              <button @click="downloadExportReport" class="px-2.5 py-1 rounded-lg text-xs font-semibold text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-950/40 border border-blue-100 dark:border-blue-900/40 hover:bg-blue-100 transition-colors cursor-pointer">
                {{ t('ទាញយក CSV', 'Export CSV') }}
              </button>
            </div>

            <div class="overflow-x-auto">
              <table class="w-full text-left text-xs">
                <thead>
                  <tr class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider border-b border-slate-100 dark:border-slate-800">
                    <th class="py-2.5">#</th>
                    <th class="py-2.5">{{ t('ឈ្មោះវគ្គសិក្សា', 'Course Name') }}</th>
                    <th class="py-2.5 text-center">{{ t('ជំនាញ', 'Major') }}</th>
                    <th class="py-2.5 text-center">{{ t('និស្សិត', 'Students') }}</th>
                    <th class="py-2.5 pl-3 text-right">{{ t('បញ្ចប់', 'Done') }}</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                  <tr
                    v-for="item in props.topCourses"
                    :key="item.id"
                    @click="openCourseDetail(item)"
                    class="hover:bg-slate-50/80 dark:hover:bg-slate-800/60 transition-colors cursor-pointer group"
                    :title="t('ចុចដើម្បីពិនិត្យវគ្គសិក្សា', 'Click to view course details')"
                  >
                    <td class="py-3 text-slate-400 font-semibold tabular-nums">{{ item.index }}</td>
                    <td class="py-3 max-w-[190px]">
                      <div class="font-bold text-slate-800 dark:text-slate-100 group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors truncate leading-tight">
                        {{ named(item) }}
                      </div>
                      <div class="text-[11px] text-slate-400 font-normal mt-0.5 truncate flex items-center gap-1">
                        <span>{{ item.instructor || t('មិនទាន់មានគ្រូ', 'No teacher yet') }}</span>
                      </div>
                    </td>
                    <td class="py-3 text-center">
                      <span
                        class="px-2 py-0.5 rounded-md text-[10px] font-bold border inline-block bg-blue-50 text-blue-700 border-blue-200/50 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/40"
                      >
                        {{ majorOf(item) }}
                      </span>
                    </td>
                    <td class="py-3 text-center text-slate-600 dark:text-slate-300 font-semibold tabular-nums">{{ item.students }}</td>
                    <td class="py-3 text-right">
                      <div class="flex items-center justify-end gap-2">
                        <div class="w-12 h-1.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden hidden 2xl:block">
                          <div class="h-full rounded-full bg-emerald-500" :style="`width: ${item.pass};`"></div>
                        </div>
                        <span class="font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">{{ item.pass }}</span>
                      </div>
                    </td>
                  </tr>
                  <tr v-if="!props.topCourses.length"><td colspan="5" class="py-6 text-center text-slate-400">{{ t('មិនទាន់មានការចុះឈ្មោះ', 'No enrollments yet') }}</td></tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Col 2 (4/12): Academic Structure Summary (Refined Institutional Metrics) -->
        <div class="lg:col-span-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-xs dark:shadow-none flex flex-col justify-between">
          <div>
            <div class="border-b border-slate-100 dark:border-slate-800 pb-3 mb-3">
              <h3 class="font-bold text-sm text-slate-900 dark:text-white">
                {{ t('រចនាសម្ព័ន្ធអប់រំ និងធនធាន', 'Academic Structure Summary') }}
              </h3>
              <p class="text-[11px] text-slate-400 mt-0.5">{{ t('ទិន្នន័យគ្រប់គ្រងទូទៅនៃគ្រឹះស្ថានសិក្សា', 'Core institutional framework and learning assets') }}</p>
            </div>

            <div class="space-y-1.5 mt-2 text-xs">
              <Link href="/admin/academic-structure/majors" class="flex items-center justify-between p-2 -mx-1 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800/60 cursor-pointer transition-colors group">
                <div class="flex items-center gap-3">
                  <div class="w-8 h-8 rounded-xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 flex items-center justify-center text-xs shadow-2xs group-hover:scale-105 transition-transform shrink-0 border border-blue-100 dark:border-blue-900/30">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <line x1="3" y1="22" x2="21" y2="22" /><line x1="6" y1="18" x2="6" y2="11" /><line x1="10" y1="18" x2="10" y2="11" /><line x1="14" y1="18" x2="14" y2="11" /><line x1="18" y1="18" x2="18" y2="11" /><polygon points="12 2 20 7 4 7" />
                    </svg>
                  </div>
                  <div>
                    <span class="font-bold text-slate-800 dark:text-slate-200 group-hover:text-blue-600 dark:group-hover:text-blue-400 block leading-tight">{{ t('ជំនាញបណ្តុះបណ្តាល', 'Academic Majors') }}</span>
                    <span class="text-[10px] text-slate-400">{{ t('គ្រប់ជំនាញសកម្មក្នុងប្រព័ន្ធ', 'Active Degree Programs') }}</span>
                  </div>
                </div>
                <span class="font-bold text-slate-900 dark:text-white text-sm tabular-nums">{{ props.academicStructure.majors }} <span class="text-xs font-normal text-slate-400">{{ t('ជំនាញ', 'Majors') }}</span></span>
              </Link>

              <Link href="/admin/academic-structure/departments" class="flex items-center justify-between p-2 -mx-1 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800/60 cursor-pointer transition-colors group">
                <div class="flex items-center gap-3">
                  <div class="w-8 h-8 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-xs shadow-2xs group-hover:scale-105 transition-transform shrink-0 border border-emerald-100 dark:border-emerald-900/30">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" /><path d="M22 21v-2a4 4 0 0 0-3-3.87" /><path d="M16 3.13a4 4 0 0 1 0 7.75" />
                    </svg>
                  </div>
                  <div>
                    <span class="font-bold text-slate-800 dark:text-slate-200 group-hover:text-emerald-600 dark:group-hover:text-emerald-400 block leading-tight">{{ t('ដេប៉ាតឺម៉ង់', 'Departments') }}</span>
                    <span class="text-[10px] text-slate-400">{{ t('ដេប៉ាតឺម៉ង់សកម្ម', 'Active departments') }}</span>
                  </div>
                </div>
                <span class="font-bold text-slate-900 dark:text-white text-sm tabular-nums">{{ props.academicStructure.departments }} <span class="text-xs font-normal text-slate-400">{{ t('ដេប៉ាតឺម៉ង់', 'Departments') }}</span></span>
              </Link>

              <Link href="/admin/academic-structure/faculties" class="flex items-center justify-between p-2 -mx-1 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800/60 cursor-pointer transition-colors group">
                <div class="flex items-center gap-3">
                  <div class="w-8 h-8 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center text-xs shadow-2xs group-hover:scale-105 transition-transform shrink-0 border border-amber-100 dark:border-amber-900/30">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="12" cy="12" r="10" /><polyline points="12 6 12 12 16 14" />
                    </svg>
                  </div>
                  <div>
                    <span class="font-bold text-slate-800 dark:text-slate-200 group-hover:text-amber-600 dark:group-hover:text-amber-400 block leading-tight">{{ t('មហាវិទ្យាល័យ', 'Faculties') }}</span>
                    <span class="text-[10px] text-slate-400">{{ t('មហាវិទ្យាល័យសកម្ម', 'Active faculties') }}</span>
                  </div>
                </div>
                <span class="font-bold text-slate-900 dark:text-white text-sm tabular-nums">{{ props.academicStructure.faculties }} <span class="text-xs font-normal text-slate-400">{{ t('មហាវិទ្យាល័យ', 'Faculties') }}</span></span>
              </Link>

              <Link href="/admin/course-module/all" class="flex items-center justify-between p-2 -mx-1 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800/60 cursor-pointer transition-colors group">
                <div class="flex items-center gap-3">
                  <div class="w-8 h-8 rounded-xl bg-purple-50 dark:bg-purple-950/40 text-purple-600 dark:text-purple-400 flex items-center justify-center text-xs shadow-2xs group-hover:scale-105 transition-transform shrink-0 border border-purple-100 dark:border-purple-900/30">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" /><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
                    </svg>
                  </div>
                  <div>
                    <span class="font-bold text-slate-800 dark:text-slate-200 group-hover:text-purple-600 dark:group-hover:text-purple-400 block leading-tight">{{ t('មេរៀន', 'Lessons') }}</span>
                    <span class="text-[10px] text-slate-400">{{ t('មេរៀនក្នុងវគ្គទាំងអស់', 'In all courses') }}</span>
                  </div>
                </div>
                <span class="font-bold text-slate-900 dark:text-white text-sm tabular-nums">{{ (props.academicStructure?.lessons || 0).toLocaleString() }}</span>
              </Link>

              <Link href="/admin/quizzes" class="flex items-center justify-between p-2 -mx-1 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800/60 cursor-pointer transition-colors group">
                <div class="flex items-center gap-3">
                  <div class="w-8 h-8 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 flex items-center justify-center text-xs shadow-2xs group-hover:scale-105 transition-transform shrink-0 border border-rose-100 dark:border-rose-900/30">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" /><polyline points="14 2 14 8 20 8" /><line x1="16" y1="13" x2="8" y2="13" /><line x1="16" y1="17" x2="8" y2="17" /><polyline points="10 9 9 9 8 9" />
                    </svg>
                  </div>
                  <div>
                    <span class="font-bold text-slate-800 dark:text-slate-200 group-hover:text-rose-600 dark:group-hover:text-rose-400 block leading-tight">{{ t('តេស្ត និងការប្រឡង', 'Quizzes & Exams') }}</span>
                    <span class="text-[10px] text-slate-400">{{ t('មិនរាប់បញ្ចូលកិច្ចការ', 'Assignments not included') }}</span>
                  </div>
                </div>
                <span class="font-bold text-slate-900 dark:text-white text-sm tabular-nums">{{ (props.academicStructure?.quizzes || 0).toLocaleString() }}</span>
              </Link>
            </div>
          </div>
        </div>

        <!-- Col 3 (3/12): Critical Admin Alerts & Actions (Human SaaS Alert Card) -->
        <div class="lg:col-span-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-xs dark:shadow-none flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3 mb-3">
              <div class="flex items-center gap-2">
                <span class="relative flex h-2.5 w-2.5">
                  <span v-if="openAlerts.length" class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                  <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-rose-500"></span>
                </span>
                <h3 class="font-bold text-sm text-slate-900 dark:text-white">
                  {{ t('ការដាស់តឿនបន្ទាន់', 'Critical Alerts') }}
                </h3>
              </div>
              <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200/60">
                {{ openAlerts.length }}
              </span>
            </div>

            <div class="space-y-2.5 text-xs">
              <div
                v-for="alert in openAlerts"
                :key="alert.type"
                @click="openAlertModal(alert.type)"
                class="p-2.5 rounded-xl border border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 flex items-center justify-between hover:border-slate-300 dark:hover:border-slate-700 hover:bg-white dark:hover:bg-slate-800 transition-all cursor-pointer group shadow-2xs"
                :title="t('ចុចដើម្បីចាត់ការភ្លាមៗ', 'Click to manage action item')"
              >
                <div class="min-w-0 pr-2">
                  <h5 class="font-bold text-slate-800 dark:text-slate-100 group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors leading-tight truncate">{{ alert.count.toLocaleString() }} {{ ALERTS[alert.type]().title }}</h5>
                  <p class="text-[11px] text-slate-400 dark:text-slate-400 mt-0.5 truncate">{{ ALERTS[alert.type]().desc }}</p>
                </div>
                <button
                  type="button"
                  @click.stop="openAlertModal(alert.type)"
                  class="px-3 py-1 rounded-lg text-[11px] font-semibold shrink-0 transition-all cursor-pointer shadow-2xs"
                  :class="[
                    alert.type === 'at_risk' ? 'bg-rose-600 hover:bg-rose-700 text-white' :
                    alert.type === 'courses_review' ? 'bg-amber-500 hover:bg-amber-600 text-white' :
                    alert.type === 'teachers_review' ? 'bg-blue-600 hover:bg-blue-700 text-white' :
                    'bg-slate-800 hover:bg-slate-900 text-white dark:bg-slate-200 dark:text-slate-900'
                  ]"
                >
                  {{ ALERTS[alert.type]().button }}
                </button>
              </div>
              <p v-if="!openAlerts.length" class="py-6 text-center text-slate-400">{{ t('គ្មានអ្វីរង់ចាំទេ', 'Nothing is waiting') }}</p>
            </div>
          </div>
        </div>

      </div>

      <!-- ── ROW 4: 3-COLUMN BOTTOM SECTION (Pass Rate, Activities, Department Distribution) ── -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
        
        <!-- Col 1 (4/12): Monthly Student Pass Rate Trend Bar Chart -->
        <div class="lg:col-span-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-xs dark:shadow-none flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3 mb-3">
              <div>
                <h3 class="font-bold text-sm text-slate-900 dark:text-white">
                  {{ t('អត្រាជាប់តេស្តប្រចាំខែ', 'Monthly Quiz Pass Rate') }}
                </h3>
                <p class="text-[11px] text-slate-400 mt-0.5">{{ t('តេស្តទាំងអស់ក្នុង ៦ ខែចុងក្រោយ', 'All quizzes taken in the last 6 months') }}</p>
              </div>
              <span v-if="latestPassRate" class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400 border border-emerald-200/60">{{ latestPassRate.rate }}% · {{ latestPassRate.month }}</span>
            </div>

            <div class="h-56 w-full">
              <VueApexCharts
                v-if="latestPassRate"
                :key="'pass-' + currentLang"
                type="bar"
                height="100%"
                :options="passRateOptions"
                :series="[{ name: t('អត្រាជាប់', 'Pass rate'), data: props.passRate.rates }]"
              />
              <p v-else class="h-full flex items-center justify-center text-xs text-slate-400">{{ t('មិនទាន់មានអ្នកធ្វើតេស្តទេ', 'Nobody has taken a quiz yet') }}</p>
            </div>
          </div>
        </div>

        <!-- Col 2 (4/12): Recent Academic Activities (Authentic Human User Feed) -->
        <div class="lg:col-span-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-xs dark:shadow-none flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3 mb-3">
              <div>
                <h3 class="font-bold text-sm text-slate-900 dark:text-white">
                  {{ t('សកម្មភាពសិក្សាថ្មីៗ', 'Recent Academic Activities') }}
                </h3>
                <p class="text-[11px] text-slate-400 mt-0.5">{{ t('សកម្មភាពចុងក្រោយរបស់និស្សិត', 'What students did last') }}</p>
              </div>
              <Link href="/admin/reports?tab=students" class="text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline flex items-center gap-1">
                <span>{{ t('មើលទាំងអស់', 'View All') }}</span>
                <span>→</span>
              </Link>
            </div>

            <div class="space-y-2 mt-1 text-xs">
              <Link
                v-for="(act, idx) in props.recentActivities"
                :key="idx"
                href="/admin/reports?tab=students"
                class="flex items-center justify-between p-2 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800/60 cursor-pointer transition-all group"
              >
                <div class="flex items-center gap-3 min-w-0">
                  <!-- Authentic User Initials Avatar with Soft Contrast -->
                  <div
                    class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold shrink-0 shadow-xs ring-2 ring-white dark:ring-slate-800"
                    :class="[
                      idx === 0 ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-blue-300' :
                      idx === 1 ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300' :
                      idx === 2 ? 'bg-purple-100 text-purple-700 dark:bg-purple-900/50 dark:text-purple-300' :
                      idx === 3 ? 'bg-amber-100 text-amber-700 dark:bg-amber-900/50 dark:text-amber-300' :
                      'bg-teal-100 text-teal-700 dark:bg-teal-900/50 dark:text-teal-300'
                    ]"
                  >
                    {{ act.name.split(' ').map(n => n[0]).join('').slice(0, 2) }}
                  </div>
                  <div class="min-w-0">
                    <h5 class="font-bold text-slate-900 dark:text-slate-100 group-hover:text-blue-600 dark:group-hover:text-blue-400 leading-tight truncate">
                      {{ act.name }}
                    </h5>
                    <p class="text-[11px] text-slate-400 truncate mt-0.5">{{ activityText(act) }}</p>
                  </div>
                </div>
                <div class="text-right shrink-0 ml-3">
                  <span
                    class="font-semibold text-[11px] px-2 py-0.5 rounded-md inline-block border"
                    :class="{
                      enrollment: 'bg-emerald-50 text-emerald-700 border-emerald-200/50 dark:bg-emerald-950/40 dark:text-emerald-300',
                      quiz: 'bg-purple-50 text-purple-700 border-purple-200/50 dark:bg-purple-950/40 dark:text-purple-300',
                      assignment: 'bg-blue-50 text-blue-700 border-blue-200/50 dark:bg-blue-950/40 dark:text-blue-300',
                      certificate: 'bg-amber-50 text-amber-700 border-amber-200/50 dark:bg-amber-950/40 dark:text-amber-300',
                    }[act.type]"
                  >
                    {{ activityBadge(act) }}
                  </span>
                  <span class="text-[10px] text-slate-400 block mt-0.5">{{ ago(act.at, km) }}</span>
                </div>
              </Link>
              <p v-if="!props.recentActivities.length" class="py-6 text-center text-slate-400">{{ t('មិនទាន់មានសកម្មភាព', 'No activity yet') }}</p>
            </div>
          </div>
        </div>

        <!-- Col 3 (4/12): Department Wise Enrollment Distribution (Refined Human Metric Bars) -->
        <div class="lg:col-span-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-xs dark:shadow-none flex flex-col justify-between">
          <div>
            <div class="border-b border-slate-100 dark:border-slate-800 pb-3 mb-3">
              <h3 class="font-bold text-sm text-slate-900 dark:text-white">
                {{ t('ការចុះឈ្មោះតាមដេប៉ាតឺម៉ង់', 'Enrollments by Department') }}
              </h3>
              <p class="text-[11px] text-slate-400 mt-0.5">{{ t('ភាគរយនៃការចុះឈ្មោះទាំងអស់', 'Share of all enrollments') }}</p>
            </div>

            <div class="space-y-3 mt-2 text-xs">
              <Link
                v-for="(dept, dIdx) in props.deptWiseEnrollment"
                :key="dept.id"
                href="/admin/academic-structure/departments"
                class="block p-1.5 -mx-1.5 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800/60 cursor-pointer transition-colors group"
              >
                <div class="flex items-center justify-between mb-1.5">
                  <span class="font-semibold text-slate-700 dark:text-slate-200 group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors truncate max-w-[210px]">{{ named(dept) }}</span>
                  <span class="font-bold text-slate-900 dark:text-white shrink-0 ml-2 tabular-nums">
                    {{ dept.count.toLocaleString() }} <span class="text-[11px] text-slate-400 font-normal">({{ dept.pct }}%)</span>
                  </span>
                </div>
                <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                  <div
                    class="h-full rounded-full transition-all duration-500"
                    :class="[
                      dIdx === 0 ? 'bg-blue-600' :
                      dIdx === 1 ? 'bg-emerald-500' :
                      dIdx === 2 ? 'bg-amber-500' :
                      dIdx === 3 ? 'bg-purple-500' : 'bg-rose-500'
                    ]"
                    :style="`width: ${dept.pct}%;`"
                  ></div>
                </div>
              </Link>
              <p v-if="!props.deptWiseEnrollment.length" class="py-6 text-center text-slate-400">{{ t('មិនទាន់មានការចុះឈ្មោះ', 'No enrollments yet') }}</p>
            </div>
          </div>

          <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-[11px] text-slate-400 font-medium mt-3">
            <span>0%</span>
            <span>50%</span>
            <span>100%</span>
          </div>
        </div>

      </div>

      <!-- What the system runs on -->
      <PlatformOverview v-if="platform" :platform="platform" :t="t" />

      <!-- ── REAL INTERACTIVE ACTION MODALS WITH DATABASE EXECUTION ── -->

      <!-- 1. At-Risk Students Intervention Modal -->
      <div v-if="activeModal === 'at_risk'" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs">
        <div class="relative w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden">
          <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between bg-rose-50/60 dark:bg-rose-950/30">
            <div class="flex items-center gap-2.5">
              <div class="w-8 h-8 rounded-lg bg-rose-600 text-white flex items-center justify-center font-bold text-sm">
                !
              </div>
              <div>
                <h3 class="font-bold text-sm text-slate-900 dark:text-white">{{ t('អន្តរាគមន៍និស្សិតប្រឈមហានិភ័យ', 'At-Risk Students Intervention') }} ({{ atRiskAlert?.count || 0 }})</h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ riskRule }}</p>
              </div>
            </div>
            <button @click="closeModal" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-white cursor-pointer">✕</button>
          </div>

          <div class="p-5 space-y-3 max-h-80 overflow-y-auto text-xs">
            <div v-for="st in atRiskAlert?.items" :key="st.id || st.name" class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/60 flex items-center justify-between">
              <div>
                <h5 class="font-bold text-slate-900 dark:text-white text-xs">{{ st.name }} <span class="text-[10px] text-blue-600 dark:text-blue-400 font-semibold ml-1">({{ majorOf(st) }})</span></h5>
                <p class="text-[10px] text-slate-500 dark:text-slate-400">{{ [st.idle_days !== null && t(`មិនរៀន ${st.idle_days} ថ្ងៃ`, `No learning for ${st.idle_days} days`), st.quiz_avg !== null && t('ពិន្ទុតេស្តទាប', 'Low quiz average')].filter(Boolean).join(' · ') }}</p>
              </div>
              <span v-if="st.quiz_avg !== null" class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400">{{ st.quiz_avg }}%</span>
            </div>
            <div v-if="!atRiskAlert?.items || atRiskAlert.items.length === 0" class="text-center py-6 text-slate-400">
              {{ t('គ្មាននិស្សិតប្រឈមហានិភ័យនៅពេលនេះទេ', 'No at-risk students currently.') }}
            </div>
          </div>

          <div class="p-4 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/60 flex flex-wrap items-center justify-between gap-2">
            <button
              @click="executeInterveneAtRisk"
              :disabled="isProcessingAction || !atRiskAlert?.count"
              class="px-4 py-2 rounded-xl text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white cursor-pointer transition-colors shadow-sm disabled:opacity-50"
            >
              <span v-if="isProcessingAction">{{ t('កំពុងបញ្ជូន...', 'Sending...') }}</span>
              <span v-else>{{ t('ផ្ញើសាររំលឹកទៅនិស្សិតទាំងអស់', 'Send a reminder to all of them') }}</span>
            </button>
            <Link href="/admin/user-management/students" @click="closeModal" class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-200 dark:bg-slate-800 hover:bg-slate-300 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 transition-colors">
              {{ t('បើកបញ្ជីនិស្សិត →', 'Open students →') }}
            </Link>
          </div>
        </div>
      </div>

      <!-- 2. Courses Waiting Review Modal (Real Live Action) -->
      <div v-if="activeModal === 'courses_review'" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs">
        <div class="relative w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden">
          <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between bg-amber-50/60 dark:bg-amber-950/30">
            <div class="flex items-center gap-2.5">
              <div class="w-8 h-8 rounded-lg bg-amber-500 text-white flex items-center justify-center font-bold text-sm">
                📚
              </div>
              <div>
                <h3 class="font-bold text-sm text-slate-900 dark:text-white">{{ t('វគ្គសិក្សាកំពុងរង់ចាំការអនុម័ត', 'Courses Waiting for Review') }} ({{ coursesReviewAlert?.count || 0 }})</h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ t('វគ្គដែលគ្រូបានដាក់ស្នើ', 'Courses handed in by teachers') }}</p>
              </div>
            </div>
            <button @click="closeModal" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-white cursor-pointer">✕</button>
          </div>

          <div class="p-5 space-y-2.5 max-h-80 overflow-y-auto text-xs">
            <div v-for="c in coursesReviewAlert?.items" :key="c.id || c.title" class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/60 flex items-center justify-between">
              <div>
                <h5 class="font-bold text-slate-900 dark:text-white text-xs">{{ c.title }}</h5>
                <p class="text-[10px] text-slate-500 dark:text-slate-400">{{ c.teacher || t('មិនទាន់មានគ្រូ', 'No teacher yet') }}</p>
              </div>
              <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-400">{{ majorOf(c) }}</span>
            </div>
            <div v-if="!coursesReviewAlert?.items || coursesReviewAlert.items.length === 0" class="text-center py-6 text-slate-400">
              {{ t('គ្មានវគ្គសិក្សារង់ចាំការអនុម័តទេ', 'No courses waiting for review.') }}
            </div>
          </div>

          <div class="p-4 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/60 flex flex-wrap items-center justify-between gap-2">
            <button
              @click="executeApproveCourses"
              :disabled="isProcessingAction || !coursesReviewAlert?.count"
              class="px-4 py-2 rounded-xl text-xs font-bold bg-amber-500 hover:bg-amber-600 text-white cursor-pointer transition-colors shadow-sm disabled:opacity-50"
            >
              <span v-if="isProcessingAction">{{ t('កំពុងអនុម័ត...', 'Approving...') }}</span>
              <span v-else>{{ t('អនុម័ត និងផ្សព្វផ្សាយទាំងអស់', 'Approve and publish all') }}</span>
            </button>
            <Link href="/admin/course-module/approval" @click="closeModal" class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-200 dark:bg-slate-800 hover:bg-slate-300 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 transition-colors">
              {{ t('ពិនិត្យម្ដងមួយវគ្គ →', 'Review one by one →') }}
            </Link>
          </div>
        </div>
      </div>

      <!-- 3. Teachers Accounts Verification Modal (Real Live Action) -->
      <div v-if="activeModal === 'teachers_review'" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs">
        <div class="relative w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden">
          <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between bg-blue-50/60 dark:bg-blue-950/30">
            <div class="flex items-center gap-2.5">
              <div class="w-8 h-8 rounded-lg bg-blue-600 text-white flex items-center justify-center font-bold text-sm">
                👨‍🏫
              </div>
              <div>
                <h3 class="font-bold text-sm text-slate-900 dark:text-white">{{ t('គណនីសាស្ត្រាចារ្យរង់ចាំការផ្ទៀងផ្ទាត់', 'Teacher Accounts Pending') }} ({{ teachersReviewAlert?.count || 0 }})</h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ t('គណនីដែលមិនទាន់ផ្ទៀងផ្ទាត់', 'Accounts not verified yet') }}</p>
              </div>
            </div>
            <button @click="closeModal" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-white cursor-pointer">✕</button>
          </div>

          <div class="p-5 space-y-2.5 max-h-80 overflow-y-auto text-xs">
            <div v-for="tch in teachersReviewAlert?.items" :key="tch.id || tch.name" class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/60 flex items-center justify-between">
              <div>
                <h5 class="font-bold text-slate-900 dark:text-white text-xs">{{ tch.name }}</h5>
                <p class="text-[10px] text-slate-500 dark:text-slate-400">{{ tch.email }}</p>
              </div>
              <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 dark:bg-blue-950/60 text-blue-700 dark:text-blue-400">{{ t('រង់ចាំ', 'Pending') }}</span>
            </div>
            <div v-if="!teachersReviewAlert?.items || teachersReviewAlert.items.length === 0" class="text-center py-6 text-slate-400">
              {{ t('គ្មានសាស្ត្រាចារ្យរង់ចាំការផ្ទៀងផ្ទាត់ទេ', 'All teachers verified.') }}
            </div>
          </div>

          <div class="p-4 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/60 flex flex-wrap items-center justify-between gap-2">
            <button
              @click="executeVerifyTeachers"
              :disabled="isProcessingAction || !teachersReviewAlert?.count"
              class="px-4 py-2 rounded-xl text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white cursor-pointer transition-colors shadow-sm disabled:opacity-50"
            >
              <span v-if="isProcessingAction">{{ t('កំពុងផ្ទៀងផ្ទាត់...', 'Verifying...') }}</span>
              <span v-else>{{ t('ផ្ទៀងផ្ទាត់ និងផ្តល់សិទ្ធិទាំងអស់', 'Verify and approve all') }}</span>
            </button>
            <Link href="/admin/user-management/teachers" @click="closeModal" class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-200 dark:bg-slate-800 hover:bg-slate-300 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 transition-colors">
              {{ t('គ្រប់គ្រងសាស្ត្រាចារ្យ →', 'Manage Teachers →') }}
            </Link>
          </div>
        </div>
      </div>

      <!-- 4. Announcements Schedule Modal (Real Live Action) -->
      <div v-if="activeModal === 'announcements'" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs">
        <div class="relative w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden">
          <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between bg-emerald-50/60 dark:bg-emerald-950/30">
            <div class="flex items-center gap-2.5">
              <div class="w-8 h-8 rounded-lg bg-emerald-600 text-white flex items-center justify-center font-bold text-sm">
                📢
              </div>
              <div>
                <h3 class="font-bold text-sm text-slate-900 dark:text-white">{{ t('សេចក្តីប្រកាសជូនដំណឹង', 'Scheduled Announcements') }} ({{ announcementsAlert?.count || 0 }})</h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ t('រង់ចាំផ្សព្វផ្សាយ', 'Waiting to be sent') }}</p>
              </div>
            </div>
            <button @click="closeModal" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-white cursor-pointer">✕</button>
          </div>

          <div class="p-5 space-y-2.5 max-h-80 overflow-y-auto text-xs">
            <div v-for="ann in announcementsAlert?.items" :key="ann.id || ann.title" class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/60 flex items-center justify-between">
              <div>
                <h5 class="font-bold text-slate-900 dark:text-white text-xs">{{ named({ name: ann.title, name_kh: ann.title_kh }) }}</h5>
                <p class="text-[10px] text-slate-500 dark:text-slate-400">{{ ann.at ? new Date(ann.at).toLocaleString(km ? 'km-KH' : 'en-GB', { dateStyle: 'medium', timeStyle: 'short' }) : '' }}</p>
              </div>
              <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400">{{ t('រង់ចាំ', 'Scheduled') }}</span>
            </div>
            <div v-if="!announcementsAlert?.items || announcementsAlert.items.length === 0" class="text-center py-6 text-slate-400">
              {{ t('គ្មានសេចក្តីប្រកាសរង់ចាំទេ', 'No scheduled announcements.') }}
            </div>
          </div>

          <div class="p-4 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/60 flex flex-wrap items-center justify-between gap-2">
            <button
              @click="executeBroadcastAnnouncement"
              :disabled="isProcessingAction || !announcementsAlert?.count"
              class="px-4 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white cursor-pointer transition-colors shadow-sm disabled:opacity-50"
            >
              <span v-if="isProcessingAction">{{ t('កំពុងផ្សាយ...', 'Broadcasting...') }}</span>
              <span v-else>{{ t('ផ្សព្វផ្សាយឥឡូវនេះ', 'Send now') }}</span>
            </button>
            <Link href="/admin/notifications/announcements" @click="closeModal" class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-200 dark:bg-slate-800 hover:bg-slate-300 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 transition-colors">
              {{ t('គ្រប់គ្រងសេចក្តីប្រកាស →', 'Announcement Center →') }}
            </Link>
          </div>
        </div>
      </div>

      <!-- 5. Course Quick Detail Modal (Real DB Course) -->
      <div v-if="activeModal === 'course_detail' && selectedCourse" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs">
        <div class="relative w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden">
          <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between bg-blue-50/60 dark:bg-blue-950/30">
            <div>
              <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 uppercase tracking-wide">{{ majorOf(selectedCourse) }}</span>
              <h3 class="font-bold text-sm text-slate-900 dark:text-white mt-1">{{ named(selectedCourse) }}</h3>
            </div>
            <button @click="closeModal" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-white cursor-pointer">✕</button>
          </div>

          <div class="p-5 space-y-3 text-xs">
            <div class="grid grid-cols-2 gap-3">
              <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/60">
                <span class="text-[10px] text-slate-400 block font-semibold uppercase">{{ t('និស្សិតចុះឈ្មោះ', 'Enrolled') }}</span>
                <span class="text-lg font-black text-slate-900 dark:text-white">{{ selectedCourse.students }} {{ t('នាក់', 'Students') }}</span>
              </div>
              <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/60">
                <span class="text-[10px] text-slate-400 block font-semibold uppercase">{{ t('អត្រាបញ្ចប់', 'Completion Rate') }}</span>
                <span class="text-lg font-black text-emerald-600 dark:text-emerald-400">{{ selectedCourse.pass }}</span>
              </div>
            </div>

            <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/60">
              <span class="text-[10px] text-slate-400 block font-semibold uppercase">{{ t('សាស្ត្រាចារ្យទទួលបន្ទុក', 'Instructor') }}</span>
              <span class="font-bold text-slate-800 dark:text-slate-200 text-xs">{{ selectedCourse.instructor || t('មិនទាន់មានគ្រូ', 'No teacher yet') }}</span>
            </div>
          </div>

          <div class="p-4 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/60 flex items-center justify-between gap-2">
            <button @click="downloadExportReport" class="px-4 py-2 rounded-xl text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white cursor-pointer transition-colors shadow-sm">
              {{ t('📄 ទាញយករបាយការណ៍ CSV', '📄 Export CSV Report') }}
            </button>
            <Link href="/admin/course-module/all" @click="closeModal" class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-200 dark:bg-slate-800 hover:bg-slate-300 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 transition-colors">
              {{ t('បើកទំព័រវគ្គសិក្សា →', 'Open Course Module →') }}
            </Link>
          </div>
        </div>
      </div>

      <!-- Action Success Toast Notification -->
      <transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="opacity-0 translate-y-3"
        enter-to-class="opacity-100 translate-y-0"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="opacity-100 translate-y-0"
        leave-to-class="opacity-0 translate-y-3"
      >
        <div v-if="actionToast" class="fixed bottom-6 right-6 z-50 bg-emerald-600 text-white px-5 py-3 rounded-2xl shadow-2xl font-bold flex items-center gap-2.5 text-xs">
          <span>✓</span>
          <span>{{ actionToast }}</span>
        </div>
      </transition>

    </div>
  </AdminLayout>
</template>
