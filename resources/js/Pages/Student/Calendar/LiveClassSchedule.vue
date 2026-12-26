<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { Link } from '@inertiajs/vue3'
import { i18n } from '@/Services/i18n'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import {
  Video,
  Clock,
  MapPin,
  BookOpen,
  ExternalLink,
  Bell,
  BellRing,
  ArrowLeft,
  CalendarDays,
  User as UserIcon,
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

const props = withDefaults(defineProps<{
  enrolledCourses?: CourseOption[]
  liveSchedules?: LiveScheduleItem[]
}>(), {
  enrolledCourses: () => [],
  liveSchedules: () => [],
})

const isKm = computed(() => i18n.locale.value === 'km')

const selectedCourseId = ref('all')
const selectedStatus = ref<'all' | 'upcoming' | 'completed'>('all')
const reminders = ref<Record<string, boolean>>({})
const nowTs = ref(Date.now())
let timer: number | undefined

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

const filteredSchedules = computed(() => {
  return (props.liveSchedules || []).filter((s) => {
    if (selectedCourseId.value !== 'all' && String(s.course_id ?? '') !== selectedCourseId.value) return false
    if (selectedStatus.value === 'upcoming' && !s.is_upcoming) return false
    if (selectedStatus.value === 'completed' && s.is_upcoming) return false
    return true
  })
})

const nextUpcoming = computed(() => {
  return (props.liveSchedules || []).find((s) => s.is_upcoming && s.start_at) || null
})

const countdownText = computed(() => {
  if (!nextUpcoming.value?.start_at) return null
  const diff = new Date(nextUpcoming.value.start_at).getTime() - nowTs.value
  if (diff <= 0) return isKm.value ? 'កំពុងផ្សាយផ្ទាល់ឥឡូវនេះ' : 'Live Now'
  const totalSec = Math.floor(diff / 1000)
  const days = Math.floor(totalSec / 86400)
  const hrs = Math.floor((totalSec % 86400) / 3600)
  const mins = Math.floor((totalSec % 3600) / 60)
  const secs = totalSec % 60
  const pad = (n: number) => String(n).padStart(2, '0')
  return days > 0 ? `${days}d ${pad(hrs)}:${pad(mins)}:${pad(secs)}` : `${pad(hrs)}:${pad(mins)}:${pad(secs)}`
})

onMounted(() => {
  try {
    const saved = localStorage.getItem(REMINDER_KEY)
    if (saved) reminders.value = JSON.parse(saved)
  } catch {
    // ignore
  }
  timer = window.setInterval(() => {
    nowTs.value = Date.now()
  }, 1000)
})

onUnmounted(() => {
  if (timer) window.clearInterval(timer)
})
</script>

<template>
  <StudentLayout :title="isKm ? 'កាលវិភាគថ្នាក់រៀនផ្ទាល់' : 'Live Class Schedule'">
    <div class="space-y-6 pb-8">
      <!-- Header -->
      <div class="rounded-3xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-5 md:p-6 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-start gap-3.5">
          <div class="w-11 h-11 rounded-2xl bg-blue-500/12 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
            <Video class="w-6 h-6" />
          </div>
          <div>
            <h1 class="text-xl md:text-2xl font-bold text-slate-900 dark:text-white">
              {{ isKm ? 'កាលវិភាគថ្នាក់រៀនផ្ទាល់' : 'Live Class Schedule' }}
            </h1>
            <p class="text-xs md:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
              {{ isKm ? 'ថ្នាក់បង្រៀនផ្ទាល់ Q&A និងម៉ោងពិគ្រោះជាមួយគ្រូ' : 'Instructor-led live sessions, Q&A, and office hours' }}
            </p>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <Link
            href="/student/calendar"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 dark:border-student-line bg-slate-50 dark:bg-student-raised text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-[#313338] transition"
          >
            <ArrowLeft class="w-3.5 h-3.5" />
            <span>{{ isKm ? 'ត្រឡប់ទៅប្រតិទិន' : 'Back to Calendar' }}</span>
          </Link>
        </div>
      </div>

      <!-- Next Upcoming Highlight -->
      <div
        v-if="nextUpcoming"
        class="rounded-3xl border border-blue-500/30 bg-blue-50/70 dark:bg-blue-950/25 p-5 md:p-6 flex flex-col md:flex-row md:items-center justify-between gap-4"
      >
        <div class="space-y-1.5">
          <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-blue-600 text-white text-[11px] font-semibold">
            <Clock class="w-3 h-3" />
            <span>{{ isKm ? 'ថ្នាក់ផ្ទាល់បន្ទាប់' : 'Next Live Session' }} · {{ countdownText }}</span>
          </span>
          <h2 class="text-lg font-bold text-slate-900 dark:text-white">{{ nextUpcoming.title }}</h2>
          <p class="text-xs text-slate-600 dark:text-slate-300">
            {{ isKm ? (nextUpcoming.course_title_kh || nextUpcoming.course_title) : nextUpcoming.course_title }}
            · {{ nextUpcoming.date_label }} · {{ nextUpcoming.time_label }}
          </p>
        </div>
        <a
          v-if="nextUpcoming.meeting_link"
          :href="nextUpcoming.meeting_link"
          target="_blank"
          rel="noopener noreferrer"
          class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold shadow-sm transition self-start md:self-center shrink-0"
        >
          <span>{{ isKm ? 'ចូលរួមផ្ទាល់' : 'Join Live Session' }}</span>
          <ExternalLink class="w-4 h-4" />
        </a>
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
          <option value="upcoming">{{ isKm ? 'ខាងមុខ' : 'Upcoming' }}</option>
          <option value="completed">{{ isKm ? 'បានបញ្ចប់' : 'Completed' }}</option>
        </select>
      </div>

      <!-- Schedule List -->
      <div
        v-if="filteredSchedules.length === 0"
        class="rounded-3xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-12 text-center"
      >
        <CalendarDays class="w-10 h-10 mx-auto text-slate-300 dark:text-slate-600 mb-3" />
        <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">
          {{ isKm ? 'មិនទាន់មានកាលវិភាគថ្នាក់ផ្ទាល់នៅឡើយទេ' : 'No live class schedules found' }}
        </p>
      </div>

      <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div
          v-for="sched in filteredSchedules"
          :key="sched.id"
          class="rounded-3xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-5 shadow-sm flex flex-col justify-between gap-4"
        >
          <div class="space-y-2">
            <div class="flex items-center justify-between gap-2">
              <span
                :class="[
                  sched.is_ongoing
                    ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-300'
                    : sched.is_upcoming
                      ? 'bg-blue-500/15 text-blue-600 dark:text-blue-300'
                      : 'bg-slate-500/15 text-slate-600 dark:text-slate-400',
                  'px-2.5 py-1 rounded-full text-[11px] font-semibold',
                ]"
              >
                {{ sched.is_ongoing ? (isKm ? 'កំពុងផ្សាយផ្ទាល់' : 'Live Now') : (sched.is_upcoming ? (isKm ? 'ខាងមុខ' : 'Upcoming') : (isKm ? 'បានបញ្ចប់' : 'Completed')) }}
              </span>
              <span class="text-xs text-slate-500 dark:text-slate-400">{{ sched.date_label }}</span>
            </div>

            <h3 class="text-base font-bold text-slate-900 dark:text-white">{{ sched.title }}</h3>
            <p v-if="sched.description" class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2">{{ sched.description }}</p>

            <div class="space-y-1 text-xs text-slate-600 dark:text-slate-400 pt-1">
              <p v-if="sched.course_title" class="flex items-center gap-1.5">
                <BookOpen class="w-3.5 h-3.5 shrink-0" />
                <span>{{ isKm ? (sched.course_title_kh || sched.course_title) : sched.course_title }}</span>
              </p>
              <p v-if="sched.teacher_name" class="flex items-center gap-1.5">
                <UserIcon class="w-3.5 h-3.5 shrink-0" />
                <span>{{ isKm ? (sched.teacher_name_kh || sched.teacher_name) : sched.teacher_name }}</span>
              </p>
              <div class="flex flex-wrap items-center gap-3 pt-0.5">
                <span class="inline-flex items-center gap-1"><Clock class="w-3.5 h-3.5" /> {{ sched.time_label }}</span>
                <span class="inline-flex items-center gap-1"><MapPin class="w-3.5 h-3.5" /> {{ sched.location_label }}</span>
              </div>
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
              class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-semibold transition"
            >
              <span>{{ isKm ? 'ចូលរួមផ្ទាល់' : 'Join Live' }}</span>
              <ExternalLink class="w-3.5 h-3.5" />
            </a>
          </div>
        </div>
      </div>
    </div>
  </StudentLayout>
</template>
