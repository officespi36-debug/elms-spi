<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { Check, ChevronDown, ChevronLeft, ChevronRight, FileSpreadsheet, MessageSquareText, Minus, Printer, RotateCcw, Search, X } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import DashCard from '@/Components/Student/DashCard.vue'
import PageEmpty from '@/Components/Student/PageEmpty.vue'
import CourseMark from '@/Components/Student/CourseMark.vue'
import { useLanguage } from '@/Services/i18n'
import { formatMoment } from '@/composables/cambodiaTime'
import { partName, percent, termName, verdict, type CourseResult, type StudyTerm } from '@/Components/courseResult'

interface Review { question: string; type: string; answer: string; correct: boolean | null; right: string | null; earned: number | null; points: number }
interface ResultRow {
  key: string
  kind: 'quiz' | 'assignment'
  quiz_id: number
  title: string
  course: string | null
  course_km: string | null
  score: number
  passing_score?: number
  passed: boolean | null
  attempt?: number
  max_attempts?: number | null
  can_retry?: boolean
  seconds?: number | null
  at: string | null
  href: string
  feedback?: string | null
  reveal?: boolean
  questions?: Review[]
}

const props = defineProps<{
  analytics: {
    summary: { average: number | null; best: { score: number; title: string } | null; attempts: number; quizzes: number; passed: number; assignments: number }
    waiting: Array<{ id: number; title: string; course: string | null; course_km: string | null; at: string }>
    trend: Array<{ key: string; title: string; score: number; at: string | null }>
    improve: Array<{ quiz_id: number; title: string; course: string | null; course_km: string | null; score: number; passing_score: number; can_retry: boolean; href: string }>
    results: ResultRow[]
    total: number
    page: number
    last_page: number
    per_page: number
  }
  filters: { status: string; search: string; term: string; course: number | 'all' }
  choices: { terms: StudyTerm[]; courses: Array<{ id: number; title: string; title_km: string | null; term: string | null }> }
  courses: CourseResult[]
  official: { gpa: string; credits: number | null } | null
}>()

const { currentLang } = useLanguage()
const km = computed(() => currentLang.value === 'km')
const courseName = (r: { course: string | null; course_km: string | null }) => (km.value ? r.course_km || r.course : r.course) || ''
const when = (at: string | null, withTime = true) => (at ? formatMoment(at, km.value, withTime) : '')
const duration = (s: number) => {
  const m = Math.floor(s / 60)
  return km.value ? `${m} នាទី ${s % 60} វិនាទី` : `${m}m ${s % 60}s`
}

const answerText = (type: string, value: string | null) => {
  const text = value || ''
  if (type !== 'true_false' || !/^(true|false)$/i.test(text)) return text
  return text.toLowerCase() === 'true' ? (km.value ? 'ត្រូវ' : 'True') : km.value ? 'ខុស' : 'False'
}

const s = computed(() => props.analytics.summary)
const hasResults = computed(() => s.value.attempts + s.value.assignments > 0)
const mark = (q: Review) => (q.earned === null ? '' : km.value ? `គ្រូដាក់ ${q.earned}/${q.points} ពិន្ទុ` : `${q.earned} of ${q.points} points from your teacher`)
const tone = (c: CourseResult) => (c.result?.passed ? 'text-(color:--d-done)' : c.result?.passed === false ? 'text-(color:--d-accent)' : 'text-(color:--d-muted)')
const sum = (pick: (c: CourseResult) => number) => props.courses.reduce((n, c) => n + pick(c), 0)
const figures = computed(() => {
  const total = sum(c => c.quizzes.total + c.assignments.total)
  const waiting = Math.max(sum(c => c.waiting), props.analytics.waiting.length)
  return [
    { label: km.value ? 'ការងារបានធ្វើ' : 'Work done', value: total ? `${sum(c => c.quizzes.done + c.assignments.done)}/${total}` : '–', note: km.value ? 'កម្រងសំណួរ និងកិច្ចការ' : 'Quizzes and assignments' },
    { label: km.value ? 'កម្រងសំណួរជាប់' : 'Quizzes passed', value: s.value.quizzes ? `${s.value.passed}/${s.value.quizzes}` : '–', note: s.value.quizzes ? (km.value ? `ធ្វើសរុប ${s.value.attempts} ដង` : `${s.value.attempts} attempts in all`) : km.value ? 'មិនទាន់ធ្វើ' : 'None taken yet' },
    { label: km.value ? 'ពិន្ទុខ្ពស់បំផុត' : 'Highest score', value: s.value.best ? `${s.value.best.score}%` : '–', note: s.value.best?.title || (km.value ? 'មិនទាន់មាន' : 'None yet') },
    { label: km.value ? 'រង់ចាំពិន្ទុ' : 'Waiting for a mark', value: String(waiting), note: waiting ? (km.value ? 'គ្រូកំពុងពិនិត្យ' : 'With your teacher') : km.value ? 'គ្មានការងាររង់ចាំ' : 'Nothing waiting' },
  ]
})
// Nothing is marked yet: say so once, and lead to the work that is open.
const nothing = computed(() => !hasResults.value && !props.analytics.waiting.length)
const todo = computed(() => {
  const quizzes = sum(c => c.quizzes.total - c.quizzes.done)
  const assignments = sum(c => c.assignments.total - c.assignments.done)
  if (quizzes) return { href: '/student/quizzes/practice', text: km.value ? `ធ្វើកម្រងសំណួរ (${quizzes})` : `Take a quiz (${quizzes})` }
  if (assignments) return { href: '/student/assignments', text: km.value ? `ធ្វើកិច្ចការ (${assignments})` : `Do an assignment (${assignments})` }
  return { href: '/student/my-courses/enrolled', text: km.value ? 'ទៅវគ្គរបស់ខ្ញុំ' : 'Go to my courses' }
})
const RING = 2 * Math.PI * 52

const tabs = computed(() => [
  { key: 'all', label: km.value ? 'ទាំងអស់' : 'All' },
  { key: 'passed', label: km.value ? 'ជាប់' : 'Passed' },
  { key: 'failed', label: km.value ? 'មិនទាន់ជាប់' : 'Not passed' },
  { key: 'assignment', label: km.value ? 'កិច្ចការ' : 'Assignments' },
  { key: 'feedback', label: km.value ? 'មានមតិគ្រូ' : 'With feedback' },
])
const search = ref(props.filters.search)
const term = ref(props.filters.term)
const course = ref(props.filters.course)
watch(() => props.filters, (f) => { search.value = f.search; term.value = f.term; course.value = f.course })
const subjects = computed(() => props.choices.courses.filter(c => term.value === 'all' || c.term === term.value))
const chosen = computed(() => props.filters.term !== 'all' || props.filters.course !== 'all')
// The report and the file hold what the page shows.
const scope = computed(() => {
  const q = new URLSearchParams()
  if (props.filters.term !== 'all') q.set('term', props.filters.term)
  if (props.filters.course !== 'all') q.set('course', String(props.filters.course))
  return q.toString() ? `?${q}` : ''
})
const busy = ref(false)
const load = (change: { status?: string; page?: number } = {}) => {
  const params: Record<string, string | number> = {}
  const status = change.status ?? props.filters.status
  if (status !== 'all') params.status = status
  if (term.value !== 'all') params.term = term.value
  if (course.value !== 'all') params.course = course.value
  if (search.value.trim()) params.search = search.value.trim()
  if ((change.page ?? 1) > 1) params.page = change.page!
  router.get('/student/quizzes/scores', params, { preserveState: true, preserveScroll: true, replace: true, only: ['analytics', 'filters', 'courses'], onStart: () => { busy.value = true }, onFinish: () => { busy.value = false } })
}
const pickTerm = () => { if (!subjects.value.some(c => c.id === course.value)) course.value = 'all'; load() }
const clear = () => { search.value = ''; load({ status: 'all' }) }
const showAll = () => { term.value = 'all'; course.value = 'all'; load() }
const first = computed(() => (props.analytics.page - 1) * props.analytics.per_page + 1)
// A notification or a finished quiz leads to its own result.
const open = ref<string | null>(typeof window === 'undefined' ? null : new URLSearchParams(window.location.search).get('open'))
onMounted(() => { if (open.value) document.querySelector(`[data-result="${CSS.escape(open.value)}"]`)?.scrollIntoView({ block: 'center' }) })
</script>

<template>
  <StudentLayout :title="km ? 'លទ្ធផលរបស់ខ្ញុំ' : 'My results'">
    <div class="mx-auto max-w-[1440px] space-y-5 pb-10 text-(color:--d-ink)">
      <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 class="text-[24px] font-semibold leading-[1.5] text-(color:--d-ink) sm:text-[28px]">{{ km ? 'លទ្ធផលរបស់ខ្ញុំ' : 'My results' }}</h1>
          <p class="mt-1 text-sm text-(color:--d-muted)">{{ km ? 'ពិន្ទុកម្រងសំណួរ ការប្រឡង និងកិច្ចការដែលគ្រូបានដាក់ពិន្ទុ' : 'Your quizzes, tests and graded assignments' }}</p>
        </div>
        <div class="flex flex-wrap gap-3">
          <template v-if="courses.length">
            <a :href="`/student/results/export${scope}`" download class="dash-outline h-11 px-5 text-sm" data-export><FileSpreadsheet class="h-4 w-4" aria-hidden="true" />Excel (CSV)</a>
            <Link :href="`/student/results/report${scope}`" :class="nothing ? 'dash-outline' : 'dash-solid'" class="h-11 px-5 text-sm" data-report-link><Printer class="h-4 w-4" aria-hidden="true" />{{ km ? 'របាយការណ៍ PDF' : 'PDF report' }}</Link>
          </template>
        </div>
      </header>

      <div v-if="choices.courses.length" class="grid gap-3 sm:flex sm:flex-wrap sm:items-end" data-choose>
        <label class="min-w-0 sm:w-64">
          <span class="mb-1.5 block text-sm text-(color:--d-muted)">{{ km ? 'ឆមាស' : 'Semester' }}</span>
          <span class="relative block">
            <select v-model="term" class="h-11 w-full appearance-none truncate rounded-xl border border-(--d-line-strong) bg-(--d-panel) pl-4 pr-10 text-sm" data-term @change="pickTerm">
              <option value="all">{{ km ? 'គ្រប់ឆមាស' : 'All semesters' }}</option>
              <option v-for="x in choices.terms" :key="x.key" :value="x.key">{{ termName(x, km) }}</option>
            </select>
            <ChevronDown class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" />
          </span>
        </label>
        <label class="min-w-0 sm:w-80">
          <span class="mb-1.5 block text-sm text-(color:--d-muted)">{{ km ? 'មុខវិជ្ជា' : 'Subject' }}</span>
          <span class="relative block">
            <select v-model="course" class="h-11 w-full appearance-none truncate rounded-xl border border-(--d-line-strong) bg-(--d-panel) pl-4 pr-10 text-sm" data-subject @change="load()">
              <option value="all">{{ km ? 'គ្រប់មុខវិជ្ជា' : 'All subjects' }}</option>
              <option v-for="c in subjects" :key="c.id" :value="c.id">{{ km ? c.title_km || c.title : c.title }}</option>
            </select>
            <ChevronDown class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" />
          </span>
        </label>
        <button v-if="chosen" type="button" class="dash-outline h-11 px-5 text-sm" data-show-all @click="showAll">{{ km ? 'បង្ហាញទាំងអស់' : 'Show all' }}</button>
      </div>

      <div class="space-y-6 transition-opacity" :class="busy && 'opacity-60'" :aria-busy="busy">
      <PageEmpty v-if="nothing" icon="results" :title="chosen ? (km ? 'មិនទាន់មានលទ្ធផលសម្រាប់ជម្រើសនេះទេ' : 'No results for this choice yet') : km ? 'អ្នកមិនទាន់មានលទ្ធផលទេ' : 'You have no results yet'" :text="km ? 'ពិន្ទុនឹងបង្ហាញនៅទីនេះ ក្រោយពេលអ្នកធ្វើកម្រងសំណួរ ឬគ្រូដាក់ពិន្ទុកិច្ចការ។' : 'Scores appear here after you take a quiz or your teacher marks an assignment.'">
        <Link :href="todo.href" class="dash-solid h-11 px-6 text-sm" data-todo>{{ todo.text }}</Link>
      </PageEmpty>
      <section v-else class="grid rounded-[28px] border border-(--d-line) bg-(--d-panel) min-[1400px]:grid-cols-[auto_minmax(0,1fr)_minmax(0,19rem)]" :aria-label="km ? 'សង្ខេបលទ្ធផល' : 'Summary'" data-summary>
        <div class="flex items-center gap-5 p-5 sm:p-7">
          <div class="relative h-32 w-32 shrink-0">
            <svg viewBox="0 0 120 120" class="h-full w-full -rotate-90" aria-hidden="true">
              <circle cx="60" cy="60" r="52" fill="none" stroke="var(--d-raised)" stroke-width="8" />
              <circle v-if="s.average" cx="60" cy="60" r="52" fill="none" stroke="var(--d-done)" stroke-width="8" stroke-linecap="round" :stroke-dasharray="`${(s.average / 100) * RING} ${RING}`" />
            </svg>
            <p class="absolute inset-0 grid place-items-center text-3xl font-light tabular-nums" data-average>{{ percent(s.average) }}</p>
          </div>
          <div class="min-w-0 min-[1400px]:max-w-44">
            <h2 class="text-lg font-normal leading-relaxed">{{ km ? 'ពិន្ទុមធ្យម' : 'Average score' }}</h2>
            <p class="mt-1 text-sm leading-relaxed text-(color:--d-muted)">{{ km ? 'គិតពីពិន្ទុល្អបំផុតនៃកម្រងសំណួរនីមួយៗ និងកិច្ចការដែលមានពិន្ទុ' : 'From the best score of each quiz and your graded assignments' }}</p>
          </div>
        </div>
        <dl class="grid grid-cols-2 border-(--d-line) max-[1399px]:border-t min-[1400px]:border-l">
          <div v-for="(f, i) in figures" :key="f.label" class="min-w-0 border-(--d-line) px-5 py-4 sm:px-6" :class="[i % 2 && 'border-l', i > 1 && 'border-t']">
            <dt class="text-sm text-(color:--d-muted)">{{ f.label }}</dt>
            <dd class="mt-0.5 text-2xl font-light tabular-nums">{{ f.value }}</dd>
            <dd class="line-clamp-1 text-sm leading-relaxed text-(color:--d-muted)" :title="f.note">{{ f.note }}</dd>
          </div>
        </dl>
        <div class="flex min-w-0 flex-col border-(--d-line) p-5 max-[1399px]:border-t sm:px-6 min-[1400px]:border-l">
          <h2 class="text-sm text-(color:--d-muted)">{{ km ? 'ពិន្ទុថ្មីៗ ពីចាស់ទៅថ្មី' : 'Latest scores, oldest first' }}</h2>
          <ol v-if="analytics.trend.length" class="mt-3 flex h-28 items-end gap-2">
            <li v-for="p in analytics.trend" :key="p.key" class="flex h-full min-w-0 max-w-10 flex-1 flex-col justify-end gap-1 text-center" :title="`${p.title} · ${when(p.at, false)}`">
              <span class="text-xs tabular-nums">{{ p.score }}</span>
              <span class="min-h-1 rounded-t" :class="p.score >= 50 ? 'bg-(--d-done)' : 'bg-(--d-accent)'" :style="{ height: `${p.score * 0.78}%` }" />
              <span class="sr-only">{{ p.title }}, {{ when(p.at, false) }}</span>
            </li>
          </ol>
          <p v-else class="grid min-h-20 flex-1 place-items-center text-center text-sm text-(color:--d-muted)">{{ km ? 'មិនទាន់មានពិន្ទុ' : 'No scores yet' }}</p>
        </div>
      </section>

      <section v-if="analytics.waiting.length" class="rounded-[28px] border border-(--d-line) bg-(--d-panel) p-5" data-waiting>
        <h2 class="text-base">{{ km ? 'រង់ចាំលទ្ធផលពីគ្រូ' : 'Waiting for the result' }}</h2>
        <ul class="mt-1 divide-y divide-(--d-line)"><li v-for="w in analytics.waiting" :key="w.id" class="flex flex-wrap items-baseline justify-between gap-x-4 py-3 text-sm leading-relaxed"><span>{{ w.title }} <span class="text-(color:--d-muted)">{{ courseName(w) }}</span></span><span class="text-sm text-(color:--d-muted)">{{ when(w.at) }}</span></li></ul>
      </section>

      <section v-if="courses.length" class="overflow-hidden rounded-[28px] border border-(--d-line) bg-(--d-panel)" data-courses>
        <div class="flex flex-wrap items-baseline justify-between gap-2 p-5 pb-4">
          <h2 class="text-lg font-normal">{{ km ? 'លទ្ធផលតាមវគ្គសិក្សា' : 'Results by course' }}</h2>
          <p v-if="official" class="text-sm text-(color:--d-muted)">{{ km ? 'GPA ដែលសាលាបានកត់ត្រា' : 'GPA recorded by the school' }} <span class="text-(color:--d-ink)">{{ official.gpa }}</span></p>
        </div>
        <ul class="divide-y divide-(--d-line) border-t border-(--d-line)">
          <li v-for="c in courses" :key="c.course_id" class="grid gap-x-6 gap-y-4 p-5 xl:grid-cols-[minmax(0,1.4fr)_minmax(0,2fr)_8rem] xl:items-center" :data-course-result="c.course_id">
            <div class="flex min-w-0 items-start gap-4">
              <span class="grid size-12 shrink-0 place-items-center rounded-full border border-(--d-line-strong)"><CourseMark :title="c.course" class="size-6" /></span>
              <div class="min-w-0 flex-1">
                <Link :href="`/student/courses/${c.course_id}/overview`" class="-my-2 inline-block py-2 text-base font-medium leading-relaxed underline-offset-4 hover:underline">{{ courseName(c) }}</Link>
                <span v-if="c.term" class="block text-sm text-(color:--d-muted)">{{ termName(c.term, km) }}</span>
                <span class="mt-2 flex items-center gap-3 text-sm text-(color:--d-muted)"><span class="h-1.5 w-28 overflow-hidden rounded-full bg-(--d-raised)"><span class="block h-full rounded-full bg-(--d-done)" :style="{ width: `${c.lessons.percent}%` }" /></span>{{ km ? `មេរៀន ${c.lessons.done}/${c.lessons.total}` : `Lessons ${c.lessons.done}/${c.lessons.total}` }}</span>
                <Link v-if="c.certificate" href="/student/certificates" class="mt-1 inline-block text-sm text-(color:--d-done) underline-offset-4 hover:underline">{{ km ? 'មានវិញ្ញាបនបត្រ' : 'Certificate issued' }}</Link>
              </div>
              <p class="shrink-0 text-2xl font-light tabular-nums text-right xl:hidden"><span class="sr-only">{{ km ? 'លទ្ធផល' : 'Result' }}</span>{{ percent(c.average) }}<span v-if="c.result" class="block text-sm font-normal" :class="tone(c)">{{ verdict(c.result, km) }}</span></p>
            </div>
            <dl class="grid grid-cols-3 gap-3 text-sm text-(color:--d-muted)">
              <div><dt>{{ km ? 'កម្រងសំណួរ' : 'Quizzes' }}</dt><dd class="text-base tabular-nums text-(color:--d-ink)">{{ percent(c.quizzes.average) }}</dd><dd v-if="!c.quizzes.total">{{ km ? 'គ្មាន' : 'None' }}</dd><dd v-else>{{ km ? `ធ្វើ ${c.quizzes.done}/${c.quizzes.total}` : `${c.quizzes.done} of ${c.quizzes.total} done` }}</dd></div>
              <div><dt>{{ km ? 'កិច្ចការ' : 'Assignments' }}</dt><dd class="text-base tabular-nums text-(color:--d-ink)">{{ percent(c.assignments.average) }}</dd><dd v-if="!c.assignments.total">{{ km ? 'គ្មាន' : 'None' }}</dd><dd v-else>{{ km ? `ផ្ញើ ${c.assignments.done}/${c.assignments.total}` : `${c.assignments.done} of ${c.assignments.total} sent` }}</dd></div>
              <div><dt>{{ km ? 'វត្តមាន' : 'Attendance' }}</dt><dd class="text-base tabular-nums text-(color:--d-ink)">{{ percent(c.attendance.rate) }}</dd><dd>{{ c.attendance.rate === null ? (km ? 'មិនទាន់ស្រង់' : 'Not taken yet') : km ? `អវត្តមាន ${c.attendance.absent}` : `${c.attendance.absent} missed` }}</dd></div>
            </dl>
            <p class="text-right text-2xl font-light tabular-nums max-xl:hidden"><span class="sr-only">{{ km ? 'លទ្ធផល' : 'Result' }}</span>{{ percent(c.average) }}<span v-if="c.result" class="block text-sm font-normal" :class="tone(c)" data-verdict>{{ verdict(c.result, km) }}</span></p>
            <details v-if="c.result" class="group text-sm xl:col-span-3" data-how>
              <summary class="inline-flex min-h-8 cursor-pointer list-none items-center gap-1.5 text-(color:--d-muted) hover:text-(color:--d-ink) [&::-webkit-details-marker]:hidden"><ChevronDown class="h-4 w-4 transition-transform group-open:rotate-180" aria-hidden="true" />{{ km ? 'លទ្ធផលនេះគណនាដូចម្តេច?' : 'How is this worked out?' }}</summary>
              <div class="mt-2 rounded-xl border border-(--d-line) p-4 leading-relaxed">
                <ul class="grid gap-x-8 gap-y-3 sm:grid-cols-2">
                  <li v-for="p in c.result.parts" :key="p.key">
                    <p class="flex flex-wrap justify-between gap-x-4 text-sm"><span>{{ partName(p.key, km) }} <span class="text-(color:--d-muted)">{{ km ? `មានទម្ងន់ ${p.weight}%` : `counts ${p.weight}%` }}</span></span><span class="tabular-nums">{{ percent(p.score) }}</span></p>
                    <span class="mt-1.5 block h-1.5 overflow-hidden rounded-full bg-(--d-raised)"><span class="block h-full rounded-full bg-(--d-done)" :style="{ width: `${p.score ?? 0}%` }" /></span>
                    <p v-if="p.open" class="mt-1 text-(color:--d-muted)">{{ km ? `នៅសល់ ${p.open} មិនទាន់មានពិន្ទុ` : `${p.open} without a score yet` }}</p>
                  </li>
                </ul>
                <p class="mt-4 text-(color:--d-muted)">{{ km ? `ពិន្ទុជាប់ ${c.result.pass_mark}%។` : `Pass mark ${c.result.pass_mark}%.` }} <template v-if="!c.result.final">{{ km ? 'លទ្ធផលនៅអាចប្រែប្រួល រហូតដល់ការងារទាំងអស់មានពិន្ទុ។' : 'The result can still change until all work has a score.' }}</template></p>
              </div>
            </details>
          </li>
        </ul>
      </section>

      <div v-if="hasResults" class="space-y-6">
        <section v-if="analytics.improve.length" class="rounded-[28px] border border-(--d-line) bg-(--d-panel) p-5" data-improve>
          <h2 class="text-lg font-normal">{{ km ? 'គួរធ្វើម្ដងទៀត' : 'Worth another try' }}</h2>
          <ul class="mt-3 grid gap-x-8 gap-y-3 sm:grid-cols-2">
            <li v-for="q in analytics.improve" :key="q.quiz_id" class="flex items-center justify-between gap-3">
              <span class="min-w-0"><span class="line-clamp-2 text-sm leading-relaxed">{{ q.title }}</span><span class="block text-sm text-(color:--d-muted)">{{ q.score }}% · {{ km ? `ត្រូវការ ${q.passing_score}%` : `needs ${q.passing_score}%` }}</span></span>
              <Link v-if="q.can_retry" :href="q.href" class="dash-outline h-10 shrink-0 px-4 text-sm">{{ km ? 'ធ្វើម្ដងទៀត' : 'Try again' }}</Link>
            </li>
          </ul>
        </section>
        <DashCard :title="km ? 'ប្រវត្តិពិន្ទុ' : 'Score history'">
          <div class="mb-2 flex flex-wrap items-center gap-2">
            <button
              v-for="t in tabs" :key="t.key" type="button" :aria-pressed="filters.status === t.key"
              class="h-11 cursor-pointer rounded-full border px-4 text-sm transition-colors"
              :class="filters.status === t.key ? 'border-(--d-accent) text-(color:--d-accent)' : 'border-(--d-line-strong) text-(color:--d-muted) hover:text-(color:--d-ink)'"
              @click="load({ status: t.key })"
            >{{ t.label }}</button>
          <form class="flex max-lg:w-full lg:ml-auto lg:w-72" role="search" @submit.prevent="load()">
            <label class="relative min-w-0 flex-1">
              <span class="sr-only">{{ km ? 'ស្វែងរកលទ្ធផល' : 'Search results' }}</span>
              <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" />
              <input v-model="search" type="search" :placeholder="km ? 'ស្វែងរកកម្រងសំណួរ ឬវគ្គ' : 'Search a quiz or course'" class="h-11 w-full rounded-full border border-(--d-line-strong) bg-transparent pl-9 pr-3 text-sm placeholder:text-(color:--d-muted)" />
            </label>
          </form>
          </div>

          <ul v-if="analytics.results.length" class="divide-y divide-(--d-line)">
            <li v-for="r in analytics.results" :key="r.key" :data-result="r.key">
              <button type="button" class="flex w-full items-center gap-3 py-4 text-left sm:gap-4" :aria-expanded="open === r.key" @click="open = open === r.key ? null : r.key">
                <span class="grid size-11 shrink-0 place-items-center rounded-full border border-(--d-line-strong)"><CourseMark :title="r.course || r.title" class="h-6 w-6" /></span>
                <span class="min-w-0 flex-1">
                  <span class="line-clamp-2 text-[15px] leading-normal">{{ r.title }}</span>
                  <span class="block truncate text-sm text-(color:--d-muted)">{{ courseName(r) }}</span>
                  <span class="block text-sm text-(color:--d-muted)">{{ when(r.at) }}</span>
                  <span v-if="r.feedback && open !== r.key" class="mt-1 flex items-start gap-1.5 text-sm leading-relaxed" data-feedback><MessageSquareText class="mt-0.5 h-4 w-4 shrink-0 text-(color:--d-muted)" aria-hidden="true" /><span class="line-clamp-1 break-words">{{ r.feedback }}</span></span>
                </span>
                <span class="shrink-0 text-right">
                  <span class="block text-xl font-light tabular-nums">{{ r.score }}%</span>
                  <span class="text-sm" :class="r.passed === null ? 'text-(color:--d-muted)' : r.passed ? 'text-(color:--d-done)' : 'text-(color:--d-accent)'">
                    {{ r.passed === null ? (km ? 'កិច្ចការ' : 'Assignment') : r.passed ? (km ? 'ជាប់' : 'Passed') : (km ? 'មិនទាន់ជាប់' : 'Not passed') }}
                  </span>
                </span>
                <ChevronDown class="h-4 w-4 shrink-0 text-(color:--d-muted) transition-transform" :class="open === r.key && 'rotate-180'" aria-hidden="true" />
              </button>

              <div v-if="open === r.key" class="mb-4 space-y-4 rounded-xl border border-(--d-line) p-4 text-sm leading-relaxed">
                <template v-if="r.kind === 'quiz'">
                  <p class="text-(color:--d-muted)">
                    {{ km ? `ធ្វើលើកទី ${r.attempt}` : `Attempt ${r.attempt}` }}{{ r.max_attempts ? (km ? ` ក្នុងចំណោម ${r.max_attempts}` : ` of ${r.max_attempts}`) : '' }}
                    · {{ km ? `ពិន្ទុជាប់ ${r.passing_score}%` : `Pass mark ${r.passing_score}%` }}
                    <template v-if="r.seconds"> · {{ duration(r.seconds) }}</template>
                  </p>
                  <p v-if="r.feedback" class="whitespace-pre-line break-words"><span class="text-(color:--d-muted)">{{ km ? 'មតិយោបល់គ្រូ៖' : 'From your teacher:' }}</span> {{ r.feedback }}</p>
                  <ol v-if="r.questions?.length" class="space-y-3">
                    <li v-for="(q, i) in r.questions" :key="i" class="flex gap-3">
                      <component :is="q.correct === null ? Minus : q.correct ? Check : X" class="mt-1 h-4 w-4 shrink-0" :class="q.correct ? 'text-(color:--d-done)' : q.correct === null ? 'text-(color:--d-muted)' : 'text-(color:--d-accent)'" :aria-label="q.correct === null ? (km ? 'គ្រូពិនិត្យ' : 'Marked by a teacher') : q.correct ? (km ? 'ត្រឹមត្រូវ' : 'Correct') : (km ? 'មិនត្រឹមត្រូវ' : 'Wrong')" />
                      <div class="min-w-0">
                        <p class="break-words">{{ i + 1 }}. {{ q.question }}</p>
                        <p class="break-words text-(color:--d-muted)">{{ km ? 'ចម្លើយរបស់អ្នក៖' : 'Your answer:' }} {{ answerText(q.type, q.answer) || (km ? 'មិនបានឆ្លើយ' : 'Not answered') }}</p>
                        <p v-if="q.earned !== null">{{ mark(q) }}</p>
                        <p v-if="q.right && !q.correct" class="break-words text-(color:--d-done)">{{ km ? 'ចម្លើយត្រឹមត្រូវ៖' : 'Right answer:' }} {{ answerText(q.type, q.right) }}</p>
                      </div>
                    </li>
                  </ol>
                  <p v-else class="text-(color:--d-muted)">{{ km ? 'កម្រងសំណួរនេះគ្មានសំណួរសម្រាប់ពិនិត្យឡើងវិញទេ។' : 'This quiz has no questions to review.' }}</p>
                  <p v-if="r.questions?.length && !r.reveal" class="text-(color:--d-muted)">{{ km ? 'ចម្លើយត្រឹមត្រូវនឹងបង្ហាញ ពេលអ្នកប្រឡងជាប់ ឬអស់ចំនួនដង។' : 'Right answers appear once you pass or have no tries left.' }}</p>
                  <Link v-if="r.can_retry && r.questions?.length" :href="r.href" class="dash-outline h-11 px-5 text-sm"><RotateCcw class="h-4 w-4" aria-hidden="true" />{{ km ? 'ធ្វើម្ដងទៀត' : 'Try again' }}</Link>
                </template>
                <template v-else>
                  <p v-if="r.feedback" class="whitespace-pre-line break-words">{{ r.feedback }}</p>
                  <p v-else class="text-(color:--d-muted)">{{ km ? 'គ្រូមិនទាន់សរសេរមតិយោបល់ទេ។' : 'No comment from the teacher yet.' }}</p>
                  <Link :href="r.href" class="dash-outline h-11 px-5 text-sm">{{ km ? 'បើកកិច្ចការ' : 'Open the assignment' }}</Link>
                </template>
              </div>
            </li>
          </ul>
          <div v-else class="flex flex-col items-center gap-3 py-12 text-center">
            <p class="text-sm text-(color:--d-muted)">{{ km ? 'គ្មានលទ្ធផលត្រូវនឹងការស្វែងរកនេះទេ' : 'No results match this search' }}</p>
            <button type="button" class="dash-outline h-11 px-5 text-sm" @click="clear">{{ km ? 'សម្អាតតម្រង' : 'Clear filters' }}</button>
          </div>

          <nav v-if="analytics.total" class="mt-auto flex items-center justify-between gap-3 border-t border-(--d-line) pt-4 text-sm text-(color:--d-muted)" :aria-label="km ? 'ទំព័រ' : 'Pages'">
            <span>{{ km ? `បង្ហាញ ${first}–${first + analytics.results.length - 1} ក្នុង ${analytics.total}` : `Showing ${first}–${first + analytics.results.length - 1} of ${analytics.total}` }}</span>
            <span v-if="analytics.last_page > 1" class="flex gap-2">
              <button type="button" class="dash-outline size-11" :disabled="analytics.page === 1" :aria-label="km ? 'ទំព័រមុន' : 'Previous page'" @click="load({ page: analytics.page - 1 })"><ChevronLeft class="h-4 w-4" aria-hidden="true" /></button>
              <button type="button" class="dash-outline size-11" :disabled="analytics.page === analytics.last_page" :aria-label="km ? 'ទំព័របន្ទាប់' : 'Next page'" @click="load({ page: analytics.page + 1 })"><ChevronRight class="h-4 w-4" aria-hidden="true" /></button>
            </span>
          </nav>
        </DashCard>
      </div>
      </div>
    </div>
  </StudentLayout>
</template>
