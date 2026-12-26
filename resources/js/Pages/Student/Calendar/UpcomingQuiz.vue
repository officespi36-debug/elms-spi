<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { Link } from '@inertiajs/vue3'
import { i18n } from '@/Services/i18n'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import {
  FileCheck2,
  Clock,
  CheckCircle2,
  ArrowLeft,
  Bell,
  BellRing,
  BookOpen,
  Award,
} from 'lucide-vue-next'

interface CourseOption {
  id: number
  title: string
  title_kh?: string
  code?: string | null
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

const props = withDefaults(defineProps<{
  enrolledCourses?: CourseOption[]
  upcomingQuizzes?: UpcomingQuizItem[]
}>(), {
  enrolledCourses: () => [],
  upcomingQuizzes: () => [],
})

const isKm = computed(() => i18n.locale.value === 'km')

const selectedCourseId = ref('all')
const selectedStatus = ref<'all' | 'pending' | 'passed'>('all')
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
    // ignore
  }
}

const filteredQuizzes = computed(() => {
  return (props.upcomingQuizzes || []).filter((q) => {
    if (selectedCourseId.value !== 'all' && String(q.course_id ?? '') !== selectedCourseId.value) return false
    if (selectedStatus.value === 'pending' && q.passed) return false
    if (selectedStatus.value === 'passed' && !q.passed) return false
    return true
  })
})

onMounted(() => {
  try {
    const saved = localStorage.getItem(REMINDER_KEY)
    if (saved) reminders.value = JSON.parse(saved)
  } catch {
    // ignore
  }
})
</script>

<template>
  <StudentLayout :title="isKm ? 'តេស្តខាងមុខ' : 'Upcoming Quizzes'">
    <div class="space-y-6 pb-8">
      <!-- Header -->
      <div class="rounded-3xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-5 md:p-6 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-start gap-3.5">
          <div class="w-11 h-11 rounded-2xl bg-emerald-500/12 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
            <FileCheck2 class="w-6 h-6" />
          </div>
          <div>
            <h1 class="text-xl md:text-2xl font-bold text-slate-900 dark:text-white">
              {{ isKm ? 'កាលវិភាគតេស្ត និងប្រឡង' : 'Upcoming Quizzes' }}
            </h1>
            <p class="text-xs md:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
              {{ isKm ? 'កាលបរិច្ឆេទ Practice Quiz និង Post-Test សម្រាប់វគ្គសិក្សារបស់អ្នក' : 'Practice quizzes, post-tests, and assessment deadlines for your enrolled courses' }}
            </p>
          </div>
        </div>

        <Link
          href="/student/calendar"
          class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 dark:border-student-line bg-slate-50 dark:bg-student-raised text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-[#313338] transition self-start md:self-auto"
        >
          <ArrowLeft class="w-3.5 h-3.5" />
          <span>{{ isKm ? 'ត្រឡប់ទៅប្រតិទិន' : 'Back to Calendar' }}</span>
        </Link>
      </div>

      <!-- Filters -->
      <div class="flex flex-wrap items-center gap-2">
        <select :aria-label="isKm ? 'វគ្គសិក្សា' : 'Course'"
          v-model="selectedCourseId"
          class="rounded-xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel px-3 py-2 text-xs font-medium text-slate-800 dark:text-slate-200"
        >
          <option value="all">{{ isKm ? 'វគ្គសិក្សាទាំងអស់' : 'All Courses' }}</option>
          <option v-for="c in enrolledCourses" :key="c.id" :value="String(c.id)">
            {{ isKm ? (c.title_kh || c.title) : c.title }}
          </option>
        </select>

        <select :aria-label="isKm ? 'ស្ថានភាព' : 'Status'"
          v-model="selectedStatus"
          class="rounded-xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel px-3 py-2 text-xs font-medium text-slate-800 dark:text-slate-200"
        >
          <option value="all">{{ isKm ? 'ស្ថានភាព៖ ទាំងអស់' : 'Status: All' }}</option>
          <option value="pending">{{ isKm ? 'មិនទាន់ជាប់' : 'Not Passed Yet' }}</option>
          <option value="passed">{{ isKm ? 'បានជាប់' : 'Passed' }}</option>
        </select>
      </div>

      <!-- Quiz Cards -->
      <div
        v-if="filteredQuizzes.length === 0"
        class="rounded-3xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-12 text-center"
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
          <div class="space-y-2.5">
            <div class="flex items-center justify-between gap-2">
              <span
                :class="[
                  q.passed
                    ? 'bg-emerald-500/12 text-emerald-600 dark:text-emerald-300'
                    : q.is_post_test
                      ? 'bg-rose-500/12 text-rose-600 dark:text-rose-300'
                      : 'bg-[#7045F5]/12 text-[#7045F5] dark:text-[#b49bff]',
                  'px-2.5 py-1 rounded-full text-[11px] font-semibold inline-flex items-center gap-1',
                ]"
              >
                <CheckCircle2 v-if="q.passed" class="w-3 h-3" />
                <Clock v-else class="w-3 h-3" />
                <span>{{ q.passed ? (isKm ? 'បានជាប់' : 'Passed') : (q.due_label || (isKm ? 'អាចធ្វើបាន' : 'Available')) }}</span>
              </span>
              <span v-if="q.due_date_formatted" class="text-xs text-slate-500 dark:text-slate-400">{{ q.due_date_formatted }}</span>
            </div>

            <h3 class="text-base font-bold text-slate-900 dark:text-white">{{ q.title }}</h3>
            <p class="text-xs text-slate-600 dark:text-slate-400 flex items-center gap-1.5">
              <BookOpen class="w-3.5 h-3.5 shrink-0" />
              <span>{{ isKm ? (q.course_title_kh || q.course_title) : q.course_title }}</span>
            </p>

            <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 dark:text-slate-400">
              <span v-if="q.questions_count">{{ q.questions_count }} {{ isKm ? 'សំណួរ' : 'questions' }}</span>
              <span v-if="q.time_limit_minutes">{{ q.time_limit_minutes }} {{ isKm ? 'នាទី' : 'min' }}</span>
              <span v-if="q.passing_score != null">{{ isKm ? 'ពិន្ទុជាប់៖' : 'Pass:' }} {{ q.passing_score }}%</span>
              <span v-if="q.best_score != null" class="inline-flex items-center gap-1 text-emerald-600 dark:text-emerald-400 font-semibold">
                <Award class="w-3.5 h-3.5" /> {{ q.best_score }}%
              </span>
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
  </StudentLayout>
</template>
