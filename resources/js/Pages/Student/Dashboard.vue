<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { i18n } from '@/Services/i18n'
import {
  BookOpen,
  CalendarClock,
  GraduationCap,
  IdCard,
  CalendarDays,
  User,
  Award,
  ArrowRight,
  RefreshCw,
} from 'lucide-vue-next'

interface StudentHeader {
  id: number
  student_code: string
  full_name: string
  full_name_kh: string
  major: string | null
  major_kh: string | null
  semester_en: string | null
  semester_km: string | null
}

interface EnrolledCourse {
  id: number
  enrollment_id: number
  code: string | null
  title: string
  title_kh: string
  instructor: string | null
  instructor_kh: string | null
  semester: string | null
  status: string
  href: string
  overview_href: string
}

interface PendingDeadline {
  id: number
  course_id: number
  course_code: string | null
  course_en: string | null
  course_kh: string | null
  title: string
  type: string
  due_at: string | null
  due_label: string | null
  is_urgent: boolean
  href: string
}

interface GradesSummary {
  gpa: number | null
  total_credits: number | null
  average_score: number | null
  graded_count: number
  graded_assignments_count: number
  graded_quizzes_count: number
}

const props = withDefaults(
  defineProps<{
    studentHeader?: StudentHeader | null
    enrolledCourses?: EnrolledCourse[]
    pendingDeadlines?: PendingDeadline[]
    gradesSummary?: GradesSummary | null
  }>(),
  {
    studentHeader: null,
    enrolledCourses: () => [],
    pendingDeadlines: () => [],
    gradesSummary: null,
  }
)

const currentLang = computed<'km' | 'en'>(() => (i18n.locale.value === 'km' ? 'km' : 'en'))
const isRefreshing = ref(false)

const studentName = computed(() => {
  if (!props.studentHeader) return ''
  return currentLang.value === 'km'
    ? props.studentHeader.full_name_kh || props.studentHeader.full_name
    : props.studentHeader.full_name
})

const studentMajor = computed(() => {
  if (!props.studentHeader) return null
  return currentLang.value === 'km'
    ? props.studentHeader.major_kh || props.studentHeader.major
    : props.studentHeader.major || props.studentHeader.major_kh
})

const studentSemester = computed(() => {
  if (!props.studentHeader) return null
  return currentLang.value === 'km'
    ? props.studentHeader.semester_km || props.studentHeader.semester_en
    : props.studentHeader.semester_en || props.studentHeader.semester_km
})

const hasGradesData = computed(() => {
  const g = props.gradesSummary
  if (!g) return false
  return g.gpa !== null || g.average_score !== null || g.graded_count > 0
})

const refreshDashboard = () => {
  if (isRefreshing.value) return
  isRefreshing.value = true
  router.get(
    '/student/dashboard',
    { refresh: 1 },
    {
      preserveScroll: true,
      preserveState: true,
      onFinish: () => {
        isRefreshing.value = false
      },
    }
  )
}
</script>

<template>
  <StudentLayout
    :title="currentLang === 'km' ? 'ផ្ទាំងគ្រប់គ្រងសិស្ស' : 'Student Dashboard'"
    :breadcrumbs="[
      { label: currentLang === 'km' ? 'ផ្ទាំងដើម' : 'Home' },
      { label: currentLang === 'km' ? 'ផ្ទាំងគ្រប់គ្រងសិស្ស' : 'Student Dashboard' },
    ]"
  >
    <div class="max-w-6xl mx-auto space-y-6 pb-16 font-khmer">
      <!-- 1. STUDENT HEADER -->
      <section
        class="bg-white dark:bg-[#1e1f20] border border-slate-200 dark:border-[#2d2f31] rounded-2xl p-5 sm:p-6 shadow-2xs"
      >
        <div v-if="isRefreshing" class="animate-pulse space-y-3" aria-busy="true">
          <div class="h-6 w-56 bg-slate-200 dark:bg-slate-700 rounded"></div>
          <div class="flex gap-2">
            <div class="h-5 w-28 bg-slate-100 dark:bg-slate-800 rounded-full"></div>
            <div class="h-5 w-40 bg-slate-100 dark:bg-slate-800 rounded-full"></div>
          </div>
        </div>

        <div v-else class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div class="space-y-2 min-w-0">
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight truncate">
              {{ studentName }}
            </h1>

            <div class="flex flex-wrap items-center gap-2 text-xs">
              <span
                v-if="studentHeader?.student_code"
                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-semibold border border-slate-200/80 dark:border-slate-700"
              >
                <IdCard class="w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400 shrink-0" />
                <span>{{ studentHeader.student_code }}</span>
              </span>

              <span
                v-if="studentMajor"
                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 font-semibold border border-indigo-200/70 dark:border-indigo-800/50"
              >
                <GraduationCap class="w-3.5 h-3.5 shrink-0" />
                <span>{{ studentMajor }}</span>
              </span>

              <span
                v-if="studentSemester"
                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 font-semibold border border-emerald-200/70 dark:border-emerald-800/50"
              >
                <CalendarDays class="w-3.5 h-3.5 shrink-0" />
                <span>{{ studentSemester }}</span>
              </span>
            </div>
          </div>

          <button
            type="button"
            @click="refreshDashboard"
            :disabled="isRefreshing"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white dark:bg-[#131314] border border-slate-200 dark:border-[#2d2f31] hover:border-indigo-500 text-slate-600 dark:text-slate-300 hover:text-indigo-600 text-xs font-semibold transition-colors cursor-pointer disabled:opacity-50 self-start sm:self-center shrink-0"
          >
            <RefreshCw class="w-3.5 h-3.5" :class="{ 'animate-spin': isRefreshing }" />
            <span>{{ currentLang === 'km' ? 'ផ្ទុកឡើងវិញ' : 'Refresh' }}</span>
          </button>
        </div>
      </section>

      <!-- 2. GRADES SUMMARY (ONLY DB-STORED METRICS) -->
      <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div
          class="bg-white dark:bg-[#1e1f20] border border-slate-200 dark:border-[#2d2f31] rounded-2xl p-4 shadow-2xs flex items-center justify-between"
        >
          <div>
            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">
              {{ currentLang === 'km' ? 'វគ្គសិក្សាកំពុងសិក្សា' : 'Active Courses' }}
            </p>
            <p class="text-2xl font-bold text-slate-900 dark:text-white mt-1 tabular-nums">
              {{ enrolledCourses.length }}
            </p>
          </div>
          <div class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
            <BookOpen class="w-5 h-5" />
          </div>
        </div>

        <div
          class="bg-white dark:bg-[#1e1f20] border border-slate-200 dark:border-[#2d2f31] rounded-2xl p-4 shadow-2xs flex items-center justify-between"
        >
          <div>
            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">
              {{ currentLang === 'km' ? 'កិច្ចការដែលត្រូវប្រគល់' : 'Pending Deadlines' }}
            </p>
            <p class="text-2xl font-bold text-slate-900 dark:text-white mt-1 tabular-nums">
              {{ pendingDeadlines.length }}
            </p>
          </div>
          <div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center">
            <CalendarClock class="w-5 h-5" />
          </div>
        </div>

        <div
          class="bg-white dark:bg-[#1e1f20] border border-slate-200 dark:border-[#2d2f31] rounded-2xl p-4 shadow-2xs flex items-center justify-between"
        >
          <div class="min-w-0">
            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">
              {{
                gradesSummary?.gpa !== null && gradesSummary?.gpa !== undefined
                  ? (currentLang === 'km' ? 'ពិន្ទុមធ្យមភាគ (GPA)' : 'Current GPA')
                  : (currentLang === 'km' ? 'ពិន្ទុមធ្យមសរុប' : 'Average Grade')
              }}
            </p>
            <p class="text-2xl font-bold text-slate-900 dark:text-white mt-1 tabular-nums">
              <template v-if="gradesSummary?.gpa !== null && gradesSummary?.gpa !== undefined">
                {{ gradesSummary.gpa.toFixed(2) }}
              </template>
              <template v-else-if="gradesSummary?.average_score !== null && gradesSummary?.average_score !== undefined">
                {{ gradesSummary.average_score }}%
              </template>
              <template v-else>—</template>
            </p>
            <p v-if="hasGradesData && gradesSummary?.graded_count" class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
              {{ gradesSummary.graded_count }} {{ currentLang === 'km' ? 'លទ្ធផលបានដាក់ពិន្ទុ' : 'graded items' }}
            </p>
            <p v-else-if="!hasGradesData" class="text-[11px] text-slate-400 mt-0.5">
              {{ currentLang === 'km' ? 'មិនទាន់មានពិន្ទុក្នុងប្រព័ន្ធ' : 'No grades recorded yet' }}
            </p>
          </div>
          <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
            <Award class="w-5 h-5" />
          </div>
        </div>
      </section>

      <!-- MAIN 2-COLUMN CONTENT: ENROLLED COURSES + UPCOMING PENDING DEADLINES -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- 3. ENROLLED COURSES -->
        <section
          class="lg:col-span-7 bg-white dark:bg-[#1e1f20] border border-slate-200 dark:border-[#2d2f31] rounded-2xl shadow-2xs overflow-hidden"
        >
          <div class="px-5 py-4 border-b border-slate-100 dark:border-white/5 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
              <BookOpen class="w-4 h-4 text-indigo-600 dark:text-indigo-400 shrink-0" />
              <h2 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white">
                {{ currentLang === 'km' ? 'វគ្គសិក្សាដែលបានចុះឈ្មោះ' : 'Enrolled Courses' }}
              </h2>
            </div>
            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 tabular-nums">
              {{ enrolledCourses.length }}
            </span>
          </div>

          <!-- Loading Skeleton -->
          <div v-if="isRefreshing" class="p-5 space-y-3 animate-pulse" aria-busy="true">
            <div v-for="n in 3" :key="n" class="h-16 rounded-xl bg-slate-100 dark:bg-slate-800"></div>
          </div>

          <!-- Active Courses List -->
          <ul v-else-if="enrolledCourses.length > 0" class="divide-y divide-slate-100 dark:divide-white/5">
            <li v-for="course in enrolledCourses" :key="course.enrollment_id">
              <Link
                :href="course.href"
                class="flex items-center justify-between gap-4 px-5 py-4 hover:bg-slate-50 dark:hover:bg-white/[0.03] transition-colors group"
              >
                <div class="min-w-0 space-y-1">
                  <div class="flex items-center gap-2 flex-wrap">
                    <span
                      v-if="course.code"
                      class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-[11px] font-bold tracking-wide"
                    >
                      {{ course.code }}
                    </span>
                    <span class="text-sm font-bold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors truncate">
                      {{ currentLang === 'km' ? course.title_kh : course.title }}
                    </span>
                  </div>

                  <p
                    v-if="course.instructor || course.instructor_kh"
                    class="inline-flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400"
                  >
                    <User class="w-3.5 h-3.5 shrink-0" />
                    <span>{{ currentLang === 'km' ? (course.instructor_kh || course.instructor) : (course.instructor || course.instructor_kh) }}</span>
                  </p>
                </div>

                <ArrowRight class="w-4 h-4 text-slate-400 group-hover:text-indigo-600 dark:group-hover:text-indigo-400 shrink-0 transition-transform group-hover:translate-x-0.5" />
              </Link>
            </li>
          </ul>

          <!-- Empty State -->
          <div v-else class="p-8 text-center space-y-2">
            <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">
              {{ currentLang === 'km' ? 'មិនទាន់មានវគ្គសិក្សាសកម្មទេ។' : 'No active enrolled courses.' }}
            </p>
            <Link
              href="/student/browse"
              class="inline-flex items-center gap-1 text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline"
            >
              <span>{{ currentLang === 'km' ? 'ស្វែងរកវគ្គសិក្សា' : 'Browse Courses' }}</span>
              <ArrowRight class="w-3.5 h-3.5" />
            </Link>
          </div>
        </section>

        <!-- 4. UPCOMING PENDING DEADLINES / ASSIGNMENTS -->
        <section
          class="lg:col-span-5 bg-white dark:bg-[#1e1f20] border border-slate-200 dark:border-[#2d2f31] rounded-2xl shadow-2xs overflow-hidden"
        >
          <div class="px-5 py-4 border-b border-slate-100 dark:border-white/5 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
              <CalendarClock class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0" />
              <h2 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white">
                {{ currentLang === 'km' ? 'កាលកំណត់កិច្ចការខាងមុខ' : 'Upcoming Deadlines' }}
              </h2>
            </div>
            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 tabular-nums">
              {{ pendingDeadlines.length }}
            </span>
          </div>

          <!-- Loading Skeleton -->
          <div v-if="isRefreshing" class="p-5 space-y-3 animate-pulse" aria-busy="true">
            <div v-for="n in 3" :key="n" class="h-14 rounded-xl bg-slate-100 dark:bg-slate-800"></div>
          </div>

          <!-- Pending Deadlines List (sorted by due_at ASC) -->
          <ul v-else-if="pendingDeadlines.length > 0" class="divide-y divide-slate-100 dark:divide-white/5">
            <li v-for="item in pendingDeadlines" :key="item.id">
              <Link
                :href="item.href"
                class="block px-5 py-3.5 hover:bg-slate-50 dark:hover:bg-white/[0.03] transition-colors group space-y-1"
              >
                <div class="flex items-center justify-between gap-2">
                  <span
                    class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wide"
                    :class="item.type === 'quiz'
                      ? 'bg-purple-50 text-purple-700 dark:bg-purple-950/50 dark:text-purple-300'
                      : 'bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300'"
                  >
                    {{ item.type }}
                  </span>
                  <span
                    v-if="item.due_label"
                    class="text-[11px] font-semibold tabular-nums"
                    :class="item.is_urgent ? 'text-rose-600 dark:text-rose-400' : 'text-slate-500 dark:text-slate-400'"
                  >
                    {{ item.due_label }}
                  </span>
                </div>

                <p class="text-sm font-bold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors line-clamp-1">
                  {{ item.title }}
                </p>

                <p v-if="item.course_kh || item.course_en" class="text-xs text-slate-500 dark:text-slate-400 truncate">
                  <span v-if="item.course_code" class="font-semibold">{{ item.course_code }} · </span>
                  <span>{{ currentLang === 'km' ? (item.course_kh || item.course_en) : (item.course_en || item.course_kh) }}</span>
                </p>
              </Link>
            </li>
          </ul>

          <!-- Empty State -->
          <div v-else class="p-8 text-center">
            <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">
              {{ currentLang === 'km' ? 'មិនមានកិច្ចការដែលត្រូវប្រគល់ខាងមុខទេ។' : 'No pending assignments due.' }}
            </p>
          </div>
        </section>
      </div>
    </div>
  </StudentLayout>
</template>
