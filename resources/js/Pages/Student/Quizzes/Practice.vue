<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { CalendarClock, ChevronDown, Clock, ListChecks, Search } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import CourseMark from '@/Components/Student/CourseMark.vue'
import { until, useElapsed } from '@/Components/Student/quizTime'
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
  opens_at: string | null
  opens_in: number | null
  seconds_left: number | null
  last_at: string | null
  state: 'open' | 'resume' | 'soon' | 'used_up' | 'closed' | 'empty'
}
type Tab = 'available' | 'upcoming' | 'completed'

const props = defineProps<{
  quizzes: QuizCard[]
  upcoming: Array<{ id: number; title: string; course: string | null; course_km: string | null; due_at: string }>
}>()

const { currentLang } = useLanguage()
const km = computed(() => currentLang.value === 'km')
const t = (k: string, e: string) => (km.value ? k : e)
const courseName = (r: { course: string | null; course_km: string | null }) => (km.value ? r.course_km || r.course : r.course) || ''
const address = new URLSearchParams(typeof window === 'undefined' ? '' : window.location.search)

const notice = computed(() => ({
  'no-quiz': t('កម្រងសំណួរនោះមិនមានទៀតទេ ឬគ្រូបានលាក់វា។', 'That quiz is no longer there, or your teacher has hidden it.'),
  'quiz-enrol': t('សូមចុះឈ្មោះវគ្គសិក្សានោះជាមុនសិន ដើម្បីធ្វើកម្រងសំណួររបស់វា។', 'Enrol in that course first to take its quizzes.'),
}[address.get('notice') ?? '']))

// ---- Where each quiz belongs. A quiz that was not passed stays available while there are tries left.
const place = (q: QuizCard): Tab =>
  q.state === 'resume' ? 'available'
    : q.state === 'soon' || q.state === 'empty' ? 'upcoming'
      : q.state === 'open' && !q.passed && !q.waiting ? 'available' : 'completed'

const types = computed(() => [
  { key: 'practice', label: t('លំហាត់អនុវត្ត', 'Practice') },
  { key: 'pre_test', label: t('តេស្តមុនរៀន', 'Pre-test') },
  { key: 'post_test', label: t('ប្រឡង', 'Exam') },
])
const typeName = (key: string) => types.value.find(row => row.key === key)?.label

const type = ref(types.value.some(row => row.key === address.get('type')) ? address.get('type')! : '')
const course = ref('')
const search = ref('')
const courses = computed(() => [...new Map(props.quizzes.filter(q => q.course).map(q => [q.course, q])).values()])
const matching = computed(() => {
  const text = search.value.trim().toLowerCase()
  return props.quizzes.filter(q => (!type.value || q.type === type.value) && (!course.value || q.course === course.value)
    && (!text || `${q.title} ${q.course} ${q.course_km} ${q.module}`.toLowerCase().includes(text)))
})
const filtered = computed(() => !!(type.value || course.value || search.value.trim()))
const clear = () => { type.value = ''; course.value = ''; search.value = '' }

const lists = computed(() => ({
  available: matching.value.filter(q => place(q) === 'available'),
  upcoming: matching.value.filter(q => place(q) === 'upcoming').sort((a, b) => (a.opens_in ?? Infinity) - (b.opens_in ?? Infinity)),
  completed: matching.value.filter(q => place(q) === 'completed').sort((a, b) => (b.last_at ?? '').localeCompare(a.last_at ?? '')),
}))
const dates = computed(() => (filtered.value ? [] : props.upcoming))
const tabs = computed(() => [
  { key: 'available' as Tab, label: t('អាចធ្វើបាន', 'Available'), count: lists.value.available.length },
  { key: 'upcoming' as Tab, label: t('ខាងមុខ', 'Upcoming'), count: lists.value.upcoming.length + dates.value.length },
  { key: 'completed' as Tab, label: t('បានបញ្ចប់', 'Completed'), count: lists.value.completed.length },
])
const asked = address.get('tab') as Tab
const tab = ref<Tab>(['available', 'upcoming', 'completed'].includes(asked) ? asked : tabs.value.find(row => row.count)?.key ?? 'available')
const choose = (key: Tab) => {
  tab.value = key
  const url = new URL(window.location.href)
  url.searchParams.set('tab', key)
  url.searchParams.delete('notice')
  window.history.replaceState(window.history.state, '', url)
}
const step = (event: KeyboardEvent, by: number) => {
  const at = tabs.value.findIndex(row => row.key === tab.value)
  choose(tabs.value[(at + by + tabs.value.length) % tabs.value.length].key)
  const bar = (event.currentTarget as HTMLElement)
  requestAnimationFrame(() => bar.querySelector<HTMLElement>('[aria-selected=true]')?.focus())
}
const nothing = computed(() => ({
  available: t('គ្មានអ្វីត្រូវធ្វើឥឡូវនេះទេ', 'Nothing to take right now'),
  upcoming: t('គ្មានការប្រឡងខាងមុខទេ', 'No exams coming up'),
  completed: t('អ្នកមិនទាន់បានធ្វើកម្រងសំណួរណាទេ', 'You have not finished any quiz yet'),
}[tab.value]))

// ---- Clocks. When one reaches zero the server is asked what is open now.
const { elapsed, restart } = useElapsed()
const left = (seconds: number | null) => Math.max(0, (seconds ?? 0) - elapsed.value)
const nearest = computed(() => Math.min(...props.quizzes.flatMap(q => [q.opens_in, q.seconds_left]).filter((n): n is number => n !== null)))
let asking = false
watch(elapsed, now => {
  if (asking || now <= Math.max(nearest.value, 4)) return
  asking = true
  router.reload({ only: ['quizzes', 'upcoming'], onSuccess: restart, onFinish: () => { asking = false } })
})

const day = (at: string) => {
  const [date, time] = formatMoment(at, km.value).split(', ')
  const [number, ...rest] = date.split(' ')
  return { number, month: rest.join(' '), time }
}
const tries = (q: QuizCard) => (q.max_attempts ? t(`ធ្វើបាន ${q.attempts_used}/${q.max_attempts} ដង`, `${q.attempts_used} of ${q.max_attempts} tries used`) : q.attempts_used ? t(`ធ្វើបាន ${q.attempts_used} ដង`, `${q.attempts_used} ${q.attempts_used === 1 ? 'try' : 'tries'}`) : '')
const facts = (q: QuizCard) => [
  t(`${q.questions} សំណួរ`, `${q.questions} ${q.questions === 1 ? 'question' : 'questions'}`),
  q.minutes ? t(`${q.minutes} នាទី`, `${q.minutes} min`) : t('មិនកំណត់ពេល', 'No time limit'),
  t(`ពិន្ទុជាប់ ${q.passing_score}%`, `Pass mark ${q.passing_score}%`),
]
const ending = (q: QuizCard) => (q.waiting ? t('រង់ចាំលទ្ធផល', 'Waiting for the result') : q.passed ? t('ជាប់', 'Passed') : q.attempts_used ? t('មិនជាប់', 'Not passed') : t('ផុតកំណត់ មិនបានធ្វើ', 'Missed'))
</script>

<template>
  <StudentLayout :title="t('កម្រងសំណួរ និងប្រឡង', 'Quizzes & Exams')">
    <div class="mx-auto max-w-7xl space-y-6 pb-10 text-(color:--d-ink)">
      <header class="flex flex-wrap items-end justify-between gap-4">
        <h1 class="text-2xl font-normal leading-normal sm:text-3xl">{{ t('កម្រងសំណួរ និងប្រឡង', 'Quizzes & Exams') }}</h1>
        <Link href="/student/quizzes/scores" class="dash-outline h-11 px-5 text-sm">{{ t('លទ្ធផលរបស់ខ្ញុំ', 'My results') }}</Link>
      </header>

      <p v-if="notice" class="rounded-[18px] border border-(--d-line-strong) bg-(--d-panel) px-5 py-4 text-sm leading-relaxed" role="status" data-notice>{{ notice }}</p>

      <template v-if="quizzes.length || upcoming.length">
        <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-4 border-b border-(--d-line)">
          <div role="tablist" :aria-label="t('ស្ថានភាព', 'Status')" class="flex gap-6 sm:gap-8" @keydown.right.prevent="step($event, 1)" @keydown.left.prevent="step($event, -1)">
            <button v-for="row in tabs" :id="`tab-${row.key}`" :key="row.key" type="button" role="tab" aria-controls="quiz-list" :aria-selected="tab === row.key" :tabindex="tab === row.key ? 0 : -1" :data-tab="row.key"
              class="-mb-px h-12 whitespace-nowrap border-b-2 text-[15px] transition-colors" :class="tab === row.key ? 'border-(--d-accent) text-(color:--d-ink)' : 'border-transparent text-(color:--d-muted) hover:text-(color:--d-ink)'" @click="choose(row.key)"
            >{{ row.label }} <span class="ml-1 tabular-nums" :class="tab === row.key ? 'text-(color:--d-accent)' : ''">{{ row.count }}</span></button>
          </div>
          <div v-if="quizzes.length > 3 || filtered" class="flex w-full flex-wrap gap-2 pb-3 lg:w-auto">
            <label class="relative min-w-48 flex-1 max-sm:w-full max-sm:flex-none">
              <span class="sr-only">{{ t('ស្វែងរក', 'Search') }}</span>
              <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" />
              <input v-model="search" type="search" :placeholder="t('ស្វែងរក', 'Search')" class="h-11 w-full rounded-[10px] border border-(--d-line-strong) bg-(--d-panel) pl-9 pr-3 text-sm placeholder:text-(color:--d-muted)" />
            </label>
            <label class="relative flex-1 sm:flex-none">
              <span class="sr-only">{{ t('ប្រភេទ', 'Type') }}</span>
              <select v-model="type" class="h-11 w-full appearance-none rounded-[10px] border border-(--d-line-strong) bg-(--d-panel) pl-3 pr-9 text-sm">
                <option value="">{{ t('គ្រប់ប្រភេទ', 'All types') }}</option>
                <option v-for="row in types" :key="row.key" :value="row.key">{{ row.label }}</option>
              </select>
              <ChevronDown class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" />
            </label>
            <label v-if="courses.length > 1" class="relative flex-1 sm:flex-none">
              <span class="sr-only">{{ t('វគ្គសិក្សា', 'Course') }}</span>
              <select v-model="course" class="h-11 w-full appearance-none truncate rounded-[10px] border border-(--d-line-strong) bg-(--d-panel) pl-3 pr-9 text-sm sm:max-w-56">
                <option value="">{{ t('វគ្គទាំងអស់', 'All courses') }}</option>
                <option v-for="c in courses" :key="c.id" :value="c.course">{{ courseName(c) }}</option>
              </select>
              <ChevronDown class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" />
            </label>
          </div>
        </div>

        <div id="quiz-list" role="tabpanel" :aria-labelledby="`tab-${tab}`" data-list>
          <!-- Available -->
          <ul v-if="tab === 'available' && lists.available.length" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <li v-for="q in lists.available" :key="q.id" :data-quiz="q.id" class="flex min-w-0 flex-col rounded-[18px] border bg-(--d-panel) p-5 sm:p-6" :class="q.state === 'resume' ? 'border-(--d-accent)' : 'border-(--d-line)'">
              <div class="flex items-start gap-4">
                <span class="dash-tile h-12 w-12 shrink-0 rounded-xl"><CourseMark :title="q.course || q.title" class="h-7 w-7" /></span>
                <div class="min-w-0">
                  <p class="text-[13px] text-(color:--d-accent)">{{ typeName(q.type) }}</p>
                  <h2 class="line-clamp-2 text-[17px] leading-normal">{{ q.title }}</h2>
                  <p class="line-clamp-1 text-[13px] leading-relaxed text-(color:--d-muted)">{{ courseName(q) }}</p>
                </div>
              </div>
              <ul class="mt-5 flex flex-wrap gap-x-4 gap-y-1 text-[13px] text-(color:--d-muted)"><li v-for="fact in facts(q)" :key="fact">{{ fact }}</li></ul>
              <p v-if="q.state === 'resume'" class="mt-3 flex items-center gap-2 text-sm" data-running><Clock class="h-4 w-4 text-(color:--d-accent)" aria-hidden="true" />{{ q.seconds_left === null ? t('កំពុងធ្វើ', 'In progress') : t('កំពុងធ្វើ នៅសល់', 'In progress, time left') }}<span v-if="q.seconds_left !== null" class="tabular-nums text-(color:--d-accent)">{{ until(left(q.seconds_left), km) }}</span></p>
              <p v-else-if="q.due_at" class="mt-3 flex items-center gap-2 text-sm"><CalendarClock class="h-4 w-4 text-(color:--d-muted)" aria-hidden="true" />{{ t('បិទនៅ', 'Closes') }} {{ formatMoment(q.due_at, km) }}</p>
              <div class="mt-auto flex flex-wrap items-end justify-between gap-3 pt-6">
                <p class="text-[13px] leading-relaxed text-(color:--d-muted)"><span v-if="q.best_score !== null" class="block">{{ t(`ពិន្ទុល្អបំផុត ${q.best_score}%`, `Best score ${q.best_score}%`) }}</span>{{ tries(q) }}</p>
                <Link :href="q.href" class="dash-solid h-11 px-6 text-sm">{{ q.state === 'resume' ? t('បន្តធ្វើ', 'Continue') : q.attempts_used ? t('ធ្វើម្ដងទៀត', 'Try again') : t('ចាប់ផ្ដើម', 'Start') }}</Link>
              </div>
            </li>
          </ul>

          <!-- Upcoming -->
          <ol v-else-if="tab === 'upcoming' && (lists.upcoming.length || dates.length)" class="divide-y divide-(--d-line) rounded-[18px] border border-(--d-line) bg-(--d-panel)">
            <li v-for="q in lists.upcoming" :key="q.id" :data-quiz="q.id">
              <Link :href="q.href" class="grid grid-cols-[4.5rem_minmax(0,1fr)] items-center gap-x-5 gap-y-3 rounded-[18px] p-5 transition-colors hover:bg-(--d-raised) sm:grid-cols-[5.5rem_minmax(0,1fr)_auto] sm:px-7">
                <span class="self-start border-r border-(--d-line) pr-4"><template v-if="q.opens_at"><span class="block text-3xl font-light leading-none tabular-nums sm:text-4xl">{{ day(q.opens_at).number }}</span><span class="mt-1.5 block text-[13px] leading-snug text-(color:--d-muted)">{{ day(q.opens_at).month }}</span></template><CalendarClock v-else class="h-7 w-7 text-(color:--d-muted)" aria-hidden="true" /></span>
                <span class="min-w-0">
                  <span class="block text-[13px] text-(color:--d-accent)">{{ typeName(q.type) }}</span>
                  <span class="line-clamp-2 text-[17px] leading-normal">{{ q.title }}</span>
                  <span class="block text-[13px] leading-relaxed text-(color:--d-muted)">{{ [courseName(q), ...facts(q)].filter(Boolean).join(' · ') }}</span>
                </span>
                <span class="max-sm:col-start-2 sm:text-right">
                  <template v-if="q.opens_at"><span class="block text-[13px] text-(color:--d-muted)">{{ t(`បើកម៉ោង ${day(q.opens_at).time} នៅសល់`, `Opens at ${day(q.opens_at).time}, in`) }}</span><span class="block text-xl font-light tabular-nums" data-opens-in>{{ until(left(q.opens_in), km) }}</span></template>
                  <span v-else class="text-[13px] text-(color:--d-muted)">{{ t('គ្រូមិនទាន់ដាក់សំណួរ', 'No questions added yet') }}</span>
                </span>
              </Link>
            </li>
            <li v-for="u in dates" :key="`d${u.id}`" class="grid grid-cols-[4.5rem_minmax(0,1fr)] items-center gap-x-5 p-5 sm:grid-cols-[5.5rem_minmax(0,1fr)_auto] sm:px-7">
              <span class="self-start border-r border-(--d-line) pr-4"><span class="block text-3xl font-light leading-none tabular-nums sm:text-4xl">{{ day(u.due_at).number }}</span><span class="mt-1.5 block text-[13px] leading-snug text-(color:--d-muted)">{{ day(u.due_at).month }}</span></span>
              <span class="min-w-0"><span class="line-clamp-2 text-[17px] leading-normal">{{ u.title }}</span><span class="block text-[13px] leading-relaxed text-(color:--d-muted)">{{ courseName(u) }}</span></span>
              <span class="text-[13px] text-(color:--d-muted) max-sm:col-start-2">{{ t('ម៉ោង', 'At') }} {{ day(u.due_at).time }}</span>
            </li>
          </ol>

          <!-- Completed -->
          <ul v-else-if="tab === 'completed' && lists.completed.length" class="divide-y divide-(--d-line) rounded-[18px] border border-(--d-line) bg-(--d-panel)">
            <li v-for="q in lists.completed" :key="q.id" :data-quiz="q.id" class="grid grid-cols-[4.5rem_minmax(0,1fr)] items-center gap-x-5 gap-y-3 p-5 sm:grid-cols-[5.5rem_minmax(0,1fr)_auto] sm:px-7">
              <span class="self-start text-3xl font-light leading-tight tabular-nums" :class="q.best_score === null ? 'text-(color:--d-muted)' : q.passed ? 'text-(color:--d-done)' : 'text-(color:--d-accent)'">{{ q.best_score === null ? '–' : `${q.best_score}%` }}</span>
              <div class="min-w-0">
                <h2 class="line-clamp-2 text-[17px] leading-normal">{{ q.title }}</h2>
                <p class="text-[13px] leading-relaxed text-(color:--d-muted)">{{ [typeName(q.type), courseName(q)].filter(Boolean).join(' · ') }}</p>
                <p class="text-[13px] leading-relaxed text-(color:--d-muted)"><span class="text-(color:--d-ink)">{{ ending(q) }}</span><template v-if="q.last_at"> · {{ formatMoment(q.last_at, km) }}</template><template v-if="tries(q)"> · {{ tries(q) }}</template></p>
              </div>
              <div class="flex flex-wrap gap-2 max-sm:col-start-2">
                <Link v-if="q.state === 'open'" :href="q.href" class="dash-outline h-11 px-5 text-sm">{{ t('ធ្វើម្ដងទៀត', 'Try again') }}</Link>
                <Link v-if="q.best_score !== null" :href="`/student/quizzes/scores?search=${encodeURIComponent(q.title)}`" class="dash-outline h-11 px-5 text-sm">{{ t('មើលលទ្ធផល', 'See result') }}</Link>
              </div>
            </li>
          </ul>

          <div v-else class="flex flex-col items-center gap-4 rounded-[18px] border border-(--d-line) bg-(--d-panel) px-6 py-14 text-center">
            <p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ filtered ? t('គ្មានអ្វីត្រូវនឹងការស្វែងរកនេះទេ', 'Nothing matches this search') : nothing }}</p>
            <button v-if="filtered" type="button" class="dash-outline h-11 px-5 text-sm" @click="clear">{{ t('សម្អាតតម្រង', 'Clear filters') }}</button>
          </div>
        </div>
      </template>

      <section v-else class="flex flex-col items-center gap-3 rounded-[18px] border border-(--d-line) bg-(--d-panel) px-6 py-14 text-center">
        <span class="dash-tile h-14 w-14 rounded-2xl"><ListChecks class="h-6 w-6 text-(color:--d-accent)" aria-hidden="true" /></span>
        <h2 class="text-lg">{{ t('មិនទាន់មានកម្រងសំណួរទេ', 'No quizzes yet') }}</h2>
        <p class="max-w-md text-sm leading-relaxed text-(color:--d-muted)">{{ t('ពេលគ្រូនៃវគ្គរបស់អ្នកផ្សាយកម្រងសំណួរ ឬប្រឡង វានឹងបង្ហាញនៅទីនេះ។', 'When a teacher of your courses publishes a quiz or an exam, it appears here.') }}</p>
        <Link href="/student/browse" class="dash-solid mt-1 h-11 px-5 text-sm">{{ t('ស្វែងរកវគ្គសិក្សា', 'Browse courses') }}</Link>
      </section>
    </div>
  </StudentLayout>
</template>
