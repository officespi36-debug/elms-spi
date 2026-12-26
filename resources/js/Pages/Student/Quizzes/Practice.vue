<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { CalendarClock, ChevronDown, Clock, ListChecks, Search } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import CourseMark from '@/Components/Student/CourseMark.vue'
import DashCard from '@/Components/Student/DashCard.vue'
import { useLanguage } from '@/Services/i18n'
import { formatMoment } from '@/composables/cambodiaTime'

interface QuizCard {
  id: number
  title: string
  type: 'practice' | 'pre_test' | 'post_test'
  course: string | null
  course_km: string | null
  level: string | null
  module: string | null
  questions: number
  points: number
  minutes: number
  passing_score: number
  attempts_used: number
  max_attempts: number | null
  best_score: number | null
  passed: boolean
  href: string
  waiting: boolean
  due_at: string | null
  state: 'open' | 'resume' | 'used_up' | 'closed' | 'empty'
}

const props = defineProps<{
  quizzes: QuizCard[]
  upcoming: Array<{ id: number; title: string; course: string | null; course_km: string | null; due_at: string }>
}>()

const { currentLang } = useLanguage()
const km = computed(() => currentLang.value === 'km')
const courseName = (r: { course: string | null; course_km: string | null }) => (km.value ? r.course_km || r.course : r.course) || ''

const types = computed(() => [
  { key: 'all', label: km.value ? 'ទាំងអស់' : 'All' },
  { key: 'practice', label: km.value ? 'លំហាត់អនុវត្ត' : 'Practice' },
  { key: 'pre_test', label: km.value ? 'តេស្តមុនរៀន' : 'Pre-test' },
  { key: 'post_test', label: km.value ? 'ប្រឡង' : 'Exams' },
].map((t) => ({ ...t, count: t.key === 'all' ? props.quizzes.length : props.quizzes.filter((q) => q.type === t.key).length })))
const typeName = (type: string) => types.value.find((t) => t.key === type)?.label

const notice = computed(() => {
  const why = typeof window === 'undefined' ? '' : new URLSearchParams(window.location.search).get('notice')
  if (why === 'no-quiz') return km.value ? 'កម្រងសំណួរនោះមិនមានទៀតទេ ឬគ្រូបានលាក់វា។' : 'That quiz is no longer there, or your teacher has hidden it.'
  if (why === 'quiz-enrol') return km.value ? 'សូមចុះឈ្មោះវគ្គសិក្សានោះជាមុនសិន ដើម្បីធ្វើកម្រងសំណួររបស់វា។' : 'Enrol in that course first to take its quizzes.'
  return ''
})
const away = (q: QuizCard) => (q.state === 'empty' ? (km.value ? 'គ្រូមិនទាន់ដាក់សំណួរ' : 'No questions added yet') : q.state === 'closed' ? (km.value ? 'បានបិទហើយ' : 'Closed') : km.value ? 'អស់ចំនួនដងហើយ' : 'No tries left')
const asked = typeof window === 'undefined' ? '' : new URLSearchParams(window.location.search).get('type') || ''
const type = ref(['practice', 'pre_test', 'post_test'].includes(asked) ? asked : 'all')
const course = ref('all')
const search = ref('')
const courses = computed(() => [...new Map(props.quizzes.filter((q) => q.course).map((q) => [q.course, q])).values()])
const shown = computed(() => {
  const text = search.value.trim().toLowerCase()
  return props.quizzes.filter((q) =>
    (type.value === 'all' || q.type === type.value) && (course.value === 'all' || q.course === course.value)
    && (!text || `${q.title} ${q.course} ${q.course_km} ${q.module}`.toLowerCase().includes(text)))
})
const clear = () => { type.value = 'all'; course.value = 'all'; search.value = '' }

const ready = computed(() => props.quizzes.filter((q) => q.state === 'open' || q.state === 'resume').length)
const summary = computed(() => {
  if (!props.quizzes.length) return km.value ? 'Quiz ពីវគ្គដែលអ្នកចុះឈ្មោះនឹងបង្ហាញនៅទីនេះ' : 'Quizzes of your courses appear here'
  return km.value ? `${props.quizzes.length} Quiz ពីវគ្គរបស់អ្នក · អាចធ្វើបានឥឡូវ ${ready.value}` : `${props.quizzes.length} quizzes from your courses · ${ready.value} ready to take`
})
</script>

<template>
  <StudentLayout :title="km ? 'កម្រងសំណួរ និងប្រឡង' : 'Quizzes & Exams'">
    <div class="mx-auto max-w-7xl space-y-6 pb-10 text-(color:--d-ink)">
      <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 class="text-2xl font-normal leading-normal sm:text-3xl">{{ km ? 'កម្រងសំណួរ និងប្រឡង' : 'Quizzes & Exams' }}</h1>
          <p class="mt-1 text-sm text-(color:--d-muted)">{{ summary }}</p>
        </div>
        <Link href="/student/quizzes/scores" class="dash-outline h-10 px-5 text-sm">{{ km ? 'មើលលទ្ធផល' : 'My results' }}</Link>
      </header>

      <p v-if="notice" class="rounded-[18px] border border-(--d-line-strong) bg-(--d-panel) px-5 py-4 text-sm leading-relaxed" role="status" data-notice>{{ notice }}</p>

      <template v-if="quizzes.length">
        <div class="flex flex-wrap items-center gap-2">
          <button
            v-for="t in types" :key="t.key" type="button" :aria-pressed="type === t.key"
            class="h-9 rounded-full border px-4 text-[13px] transition-colors"
            :class="type === t.key ? 'border-(--d-accent) text-(color:--d-accent)' : 'border-(--d-line-strong) text-(color:--d-muted) hover:text-(color:--d-ink)'"
            @click="type = t.key"
          >{{ t.label }} <span class="tabular-nums">{{ t.count }}</span></button>
          <div class="flex w-full flex-wrap gap-2 lg:ml-auto lg:w-auto">
            <label class="relative min-w-48 flex-1">
              <span class="sr-only">{{ km ? 'ស្វែងរក Quiz' : 'Search quizzes' }}</span>
              <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" />
              <input v-model="search" type="search" :placeholder="km ? 'ស្វែងរក Quiz' : 'Search quizzes'" class="h-10 w-full rounded-[10px] border border-(--d-line-strong) bg-(--d-panel) pl-9 pr-3 text-sm placeholder:text-(color:--d-muted)" />
            </label>
            <label class="relative max-sm:w-full">
              <span class="sr-only">{{ km ? 'វគ្គសិក្សា' : 'Course' }}</span>
              <select v-model="course" class="h-10 w-full appearance-none truncate rounded-[10px] border border-(--d-line-strong) pl-3 pr-9 text-sm sm:max-w-60">
                <option value="all">{{ km ? 'វគ្គទាំងអស់' : 'All courses' }}</option>
                <option v-for="c in courses" :key="c.id" :value="c.course">{{ courseName(c) }}</option>
              </select>
              <ChevronDown class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" />
            </label>
          </div>
        </div>

        <ul v-if="shown.length" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
          <li v-for="q in shown" :key="q.id" class="flex min-w-0 flex-col rounded-[18px] border border-(--d-line) bg-(--d-panel) p-5">
            <div class="flex items-start gap-3">
              <span class="dash-tile h-12 w-12 rounded-xl"><CourseMark :title="q.course || q.title" class="h-7 w-7" /></span>
              <div class="min-w-0">
                <p class="text-[13px] text-(color:--d-accent)">{{ typeName(q.type) }}</p>
                <h2 class="line-clamp-2 text-base leading-normal">{{ q.title }}</h2>
                <p class="line-clamp-2 text-[13px] leading-relaxed text-(color:--d-muted)">{{ courseName(q) }}</p>
              </div>
            </div>
            <div class="mt-4 flex flex-wrap gap-x-4 gap-y-1 text-[13px] text-(color:--d-muted)">
              <span class="inline-flex items-center gap-1.5"><ListChecks class="h-4 w-4" aria-hidden="true" />{{ km ? `${q.questions} សំណួរ` : `${q.questions} questions` }}</span>
              <span class="inline-flex items-center gap-1.5"><Clock class="h-4 w-4" aria-hidden="true" />{{ q.minutes ? (km ? `${q.minutes} នាទី` : `${q.minutes} min`) : (km ? 'មិនកំណត់ពេល' : 'No time limit') }}</span>
              <span>{{ km ? `ពិន្ទុជាប់ ${q.passing_score}%` : `Pass mark ${q.passing_score}%` }}</span>
            </div>
            <p v-if="q.due_at && q.state !== 'closed'" class="mt-2 inline-flex items-center gap-1.5 text-[13px] text-(color:--d-muted)"><CalendarClock class="h-4 w-4" aria-hidden="true" />{{ km ? `ផុតកំណត់ ${formatMoment(q.due_at, true)}` : `Due ${formatMoment(q.due_at, false)}` }}</p>
            <div class="mt-auto flex flex-wrap items-center justify-between gap-3 pt-5">
              <p class="text-[13px]">
                <span v-if="q.best_score !== null" :class="q.passed ? 'text-(color:--d-done)' : 'text-(color:--d-accent)'">{{ km ? `ពិន្ទុល្អបំផុត ${q.best_score}%` : `Best score ${q.best_score}%` }}</span>
                <span v-if="q.waiting" class="block">{{ km ? 'រង់ចាំគ្រូពិនិត្យ' : 'Waiting for your teacher' }}</span>
                <span v-if="q.max_attempts" class="block text-(color:--d-muted)">{{ km ? `បានធ្វើ ${q.attempts_used}/${q.max_attempts} ដង` : `${q.attempts_used} of ${q.max_attempts} tries used` }}</span>
              </p>
              <Link v-if="q.state === 'open' || q.state === 'resume'" :href="q.href" class="h-10 px-5 text-sm" :class="q.passed || q.waiting ? 'dash-outline' : 'dash-solid'">{{ q.state === 'resume' ? (km ? 'បន្តធ្វើ' : 'Continue') : q.attempts_used ? (km ? 'ធ្វើម្ដងទៀត' : 'Try again') : (km ? 'ចាប់ផ្តើម' : 'Start') }}</Link>
              <span v-else class="text-[13px] text-(color:--d-muted)">{{ away(q) }}</span>
            </div>
          </li>
        </ul>
        <div v-else class="dash-glow flex flex-col items-center gap-3 rounded-[18px] px-6 py-12 text-center">
          <p class="text-sm text-(color:--d-muted)">{{ km ? 'គ្មាន Quiz ត្រូវនឹងការស្វែងរកនេះទេ' : 'No quizzes match this search' }}</p>
          <button type="button" class="dash-outline h-9 px-4 text-[13px]" @click="clear">{{ km ? 'សម្អាតតម្រង' : 'Clear filters' }}</button>
        </div>
      </template>

      <section v-else class="dash-glow flex flex-col items-center gap-3 rounded-[18px] px-6 py-14 text-center">
        <span class="dash-tile h-14 w-14 rounded-2xl"><ListChecks class="h-6 w-6 text-(color:--d-accent)" aria-hidden="true" /></span>
        <h2 class="text-lg">{{ km ? 'មិនទាន់មាន Quiz ទេ' : 'No quizzes yet' }}</h2>
        <p class="max-w-md text-sm leading-relaxed text-(color:--d-muted)">{{ km ? 'ចុះឈ្មោះវគ្គសិក្សា ដើម្បីទទួលបាន Quiz និងតេស្តរបស់វគ្គនោះ។' : 'Enrol in a course to get its quizzes and tests.' }}</p>
        <Link href="/student/browse" class="dash-solid h-10 px-5 text-sm">{{ km ? 'ស្វែងរកវគ្គសិក្សា' : 'Browse courses' }}</Link>
      </section>

      <DashCard v-if="upcoming.length" :title="km ? 'កាលកំណត់ខាងមុខ' : 'Coming up'" href="/student/calendar" :href-label="km ? 'ប្រតិទិន' : 'Calendar'">
        <ul class="divide-y divide-(--d-line)">
          <li v-for="u in upcoming" :key="u.id" class="flex items-center gap-4 py-3">
            <CalendarClock class="h-5 w-5 shrink-0 text-(color:--d-accent)" aria-hidden="true" />
            <span class="min-w-0 flex-1"><span class="line-clamp-2 text-sm leading-relaxed">{{ u.title }}</span><span class="block truncate text-[13px] text-(color:--d-muted)">{{ courseName(u) }}</span></span>
            <time :datetime="u.due_at" class="shrink-0 text-right text-[13px] text-(color:--d-muted)">{{ formatMoment(u.due_at, km) }}</time>
          </li>
        </ul>
      </DashCard>
    </div>
  </StudentLayout>
</template>
