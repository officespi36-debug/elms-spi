<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { Link } from '@inertiajs/vue3'
import { i18n } from '@/Services/i18n'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import {
  ClipboardList,
  AlertCircle,
  CheckCircle2,
  Clock,
  ArrowLeft,
  Bell,
  BellRing,
  BookOpen,
} from 'lucide-vue-next'

interface CourseOption {
  id: number
  title: string
  title_kh?: string
  code?: string | null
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

const props = withDefaults(defineProps<{
  enrolledCourses?: CourseOption[]
  assignmentsDue?: AssignmentDueItem[]
}>(), {
  enrolledCourses: () => [],
  assignmentsDue: () => [],
})

const isKm = computed(() => i18n.locale.value === 'km')

const selectedCourseId = ref('all')
const selectedStatus = ref<'all' | 'pending' | 'overdue' | 'submitted'>('all')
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

const filteredAssignments = computed(() => {
  return (props.assignmentsDue || []).filter((a) => {
    if (selectedCourseId.value !== 'all' && String(a.course_id ?? '') !== selectedCourseId.value) return false
    const isSubmitted = a.submission_status === 'submitted' || a.submission_status === 'graded'
    if (selectedStatus.value === 'submitted' && !isSubmitted) return false
    if (selectedStatus.value === 'overdue' && !a.is_overdue) return false
    if (selectedStatus.value === 'pending' && (isSubmitted || a.is_overdue)) return false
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
  <StudentLayout :title="isKm ? 'កិច្ចការដល់កំណត់' : 'Assignments Due'">
    <div class="space-y-6 pb-8">
      <!-- Header -->
      <div class="rounded-3xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-5 md:p-6 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-start gap-3.5">
          <div class="w-11 h-11 rounded-2xl bg-amber-500/12 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
            <ClipboardList class="w-6 h-6" />
          </div>
          <div>
            <h1 class="text-xl md:text-2xl font-bold text-slate-900 dark:text-white">
              {{ isKm ? 'កិច្ចការដល់កំណត់' : 'Assignments Due' }}
            </h1>
            <p class="text-xs md:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
              {{ isKm ? 'កាលកំណត់បញ្ជូនកិច្ចការ និងស្ថានភាពការដាក់ស្នើរបស់អ្នក' : 'Assignment submission deadlines, late policies, and submission status' }}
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
          <option value="pending">{{ isKm ? 'រង់ចាំបញ្ជូន' : 'Pending' }}</option>
          <option value="overdue">{{ isKm ? 'ហួសកំណត់' : 'Overdue' }}</option>
          <option value="submitted">{{ isKm ? 'បានបញ្ជូន' : 'Submitted' }}</option>
        </select>
      </div>

      <!-- Assignment Cards -->
      <div
        v-if="filteredAssignments.length === 0"
        class="rounded-3xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-12 text-center"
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
          :class="[
            a.is_overdue ? 'border-rose-500/40' : 'border-slate-200 dark:border-student-line',
            'rounded-3xl border bg-white dark:bg-student-panel p-5 shadow-sm flex flex-col justify-between gap-4',
          ]"
        >
          <div class="space-y-2.5">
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
                <CheckCircle2 v-else-if="a.submission_status === 'submitted' || a.submission_status === 'graded'" class="w-3 h-3" />
                <Clock v-else class="w-3 h-3" />
                <span>{{ a.due_label || a.submission_status }}</span>
              </span>
              <span v-if="a.due_date_formatted" class="text-xs text-slate-500 dark:text-slate-400">{{ a.due_date_formatted }}</span>
            </div>

            <h3 class="text-base font-bold text-slate-900 dark:text-white">{{ a.title }}</h3>
            <p class="text-xs text-slate-600 dark:text-slate-400 flex items-center gap-1.5">
              <BookOpen class="w-3.5 h-3.5 shrink-0" />
              <span>{{ isKm ? (a.course_title_kh || a.course_title) : a.course_title }}</span>
            </p>
            <p v-if="isKm ? a.message_kh : a.message_en" class="text-xs text-slate-500 dark:text-slate-400">
              {{ isKm ? a.message_kh : a.message_en }}
            </p>
            <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 dark:text-slate-400">
              <span v-if="a.grace_days">{{ isKm ? 'អនុគ្រោះ៖' : 'Grace:' }} {{ a.grace_days }}d</span>
              <span v-if="a.penalty_percent">{{ isKm ? 'កាត់ពិន្ទុ៖' : 'Penalty:' }} {{ a.penalty_percent }}%</span>
              <span v-if="a.submitted_score != null" class="text-emerald-600 dark:text-emerald-400 font-semibold">
                {{ isKm ? 'ពិន្ទុ៖' : 'Score:' }} {{ a.submitted_score }}
              </span>
            </div>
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
              {{ a.is_overdue ? (isKm ? 'បញ្ជូនយឺត' : 'Submit Late') : (isKm ? 'បើកកិច្ចការ' : 'Open Assignment') }}
            </Link>
          </div>
        </div>
      </div>
    </div>
  </StudentLayout>
</template>
