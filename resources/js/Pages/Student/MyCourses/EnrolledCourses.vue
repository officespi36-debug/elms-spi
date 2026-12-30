<script setup lang="ts">
import { computed, onUnmounted, ref, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { ArrowDownWideNarrow, Award, ChevronDown, Compass, LayoutGrid, List, Play, Search, X } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import CourseCover from '@/Components/Student/CourseCover.vue'
import CourseMark from '@/Components/Student/CourseMark.vue'
import LessonBar from '@/Components/Student/LessonBar.vue'
import { useLanguage } from '@/Services/i18n'

type Status = 'in_progress' | 'not_started' | 'completed' | 'coming_soon' | 'no_content'
interface Course {
  id: number; enrollment_id?: number; is_new?: boolean
  title: string; titleKh?: string; thumbnail?: string | null; category: string; categoryKh?: string
  status: Status; progress: number; teacher: { name: string; name_kh?: string }
  currentChapter: string; currentChapterKh?: string; currentLesson: string; currentLessonKh?: string
  completedLessons: number; totalLessons: number; completedChapters: number; totalChapters: number
  last_accessed_at?: string | null; last_accessed_km?: string | null; enrolledDate: string; enrolledDateKh?: string
  overviewHref: string; learningHref: string; has_certificate?: boolean; certificateHref?: string | null
}
interface Filters { status: string; category: string; subject: string; sort: string; q: string; view: 'grid' | 'list'; page: number }

const props = defineProps<{
  enrollments: Course[]
  resume: Course | null
  counts: Record<'all' | 'in_progress' | 'not_started' | 'completed' | 'coming_soon', number>
  summary: { overallProgress: number; totalLessonsDone: number; totalLessonsAll: number; certificatesCount: number }
  enrolledCategories: { value: string; label_en: string; label_km: string }[]
  pagination: { current_page: number; last_page: number; total: number }
  filters: Filters
}>()

const { currentLang } = useLanguage()
const km = computed(() => currentLang.value === 'km')
const t = (kh: string, en: string) => (km.value ? kh : en)
const pick = (kh?: string | null, en?: string | null) => (km.value ? kh || en : en || kh) || ''
const titleOf = (c: Course) => pick(c.titleKh, c.title)
const lessonsText = (c: Course) => t(`${c.completedLessons} នៃ ${c.totalLessons} មេរៀន`, `${c.completedLessons} of ${c.totalLessons} lessons`)

// ---- filters (the server does the work, the address keeps them) ----
const query = ref(props.filters.q)
const failed = ref(false)
const loading = ref(false)
watch(() => props.filters.q, q => { if (q !== query.value.trim()) query.value = q })
// What the student asked for last. A second choice made before the answer arrives keeps the first one.
let wanted: Filters = { ...props.filters }
watch(() => props.filters, f => { wanted = { ...f } })
let timer: ReturnType<typeof setTimeout> | undefined
let visit = 0
const load = (change: Partial<Filters>) => {
  clearTimeout(timer)
  const f = wanted = { ...wanted, q: query.value.trim(), page: 1, ...change }
  const mine = ++visit
  failed.value = false
  router.get('/student/my-courses/enrolled', { status: f.status, category: f.category, sort: f.sort, view: f.view, page: f.page, ...(f.sort === 'title' ? { lang: currentLang.value } : {}), ...(f.q ? { q: f.q } : {}) }, {
    only: ['enrollments', 'counts', 'pagination', 'filters'], preserveState: true, preserveScroll: true, replace: true,
    onStart: () => { loading.value = true }, onFinish: () => { if (mine === visit) loading.value = false },
    onHttpException: () => { failed.value = true; return false }, onNetworkError: () => { failed.value = true; return false },
  })
}
const onSearch = () => { clearTimeout(timer); timer = setTimeout(() => load({}), 300) }
onUnmounted(() => clearTimeout(timer))
const clear = () => { query.value = ''; load({ status: 'all', category: 'all', q: '' }) }
const filtered = computed(() => props.filters.status !== 'all' || props.filters.category !== 'all' || !!props.filters.q)

const tabs = computed(() => ([
  ['all', t('ទាំងអស់', 'All')], ['in_progress', t('កំពុងរៀន', 'In progress')], ['not_started', t('មិនទាន់ចាប់ផ្តើម', 'Not started')], ['completed', t('រៀនចប់', 'Completed')], ['coming_soon', t('នឹងមកដល់', 'Coming soon')],
] as const).filter(([key]) => key === 'all' || key === props.filters.status || props.counts[key] > 0))
const VIEWS = [{ key: 'grid', icon: LayoutGrid, kh: 'ជាក្រឡា', en: 'Grid' }, { key: 'list', icon: List, kh: 'ជាបញ្ជី', en: 'List' }] as const
const setView = (view: 'grid' | 'list') => {
  try { localStorage.setItem('elms_courses_view', view) } catch { /* private window */ }
  load({ view, page: props.pagination.current_page })
}

// ---- numbers, in the colours of their icons ----
const numbers = computed(() => [
  { icon: 'courses', edge: '#9b6bff', label: t('វគ្គទាំងអស់', 'All courses'), value: props.counts.all, unit: '', href: undefined,
    note: [[props.counts.in_progress, t('កំពុងរៀន', 'in progress')], [props.counts.completed, t('រៀនចប់', 'finished')], [props.counts.not_started, t('មិនទាន់ចាប់ផ្តើម', 'not started')]].filter(([n]) => n).slice(0, 2).map(([n, name]) => (km.value ? `${name} ${n}` : `${n} ${name}`)).join(' · ') || t('គ្រូកំពុងរៀបចំមេរៀន', 'Lessons are being prepared') },
  { icon: 'progress', edge: '#2fb5a5', label: t('វឌ្ឍនភាពសិក្សា', 'Learning progress'), value: props.summary.overallProgress, unit: '%', href: '/student/progress/learning-time', note: t('មធ្យមនៃវគ្គទាំងអស់', 'Average of all courses') },
  { icon: 'lesson', edge: '#3d8bff', label: t('មេរៀនដែលរៀនចប់', 'Lessons finished'), value: props.summary.totalLessonsDone, unit: `/${props.summary.totalLessonsAll}`, href: undefined,
    note: props.summary.totalLessonsDone < props.summary.totalLessonsAll ? t(`នៅសល់ ${props.summary.totalLessonsAll - props.summary.totalLessonsDone} មេរៀន`, `${props.summary.totalLessonsAll - props.summary.totalLessonsDone} to go`) : t('រៀនគ្រប់មេរៀនហើយ', 'All lessons finished') },
  { icon: 'certificate', edge: '#f2a93b', label: t('វិញ្ញាបនបត្រ', 'Certificates'), value: props.summary.certificatesCount, unit: '', href: '/student/certificates/my-certificates', note: props.summary.certificatesCount ? t('ចុចដើម្បីមើល', 'Select to view') : t('រៀនចប់វគ្គ ដើម្បីទទួល', 'Finish a course to earn one') },
])

// ---- cards ----
const action = (c: Course) => {
  if (c.status === 'completed') return { text: t('ពិនិត្យឡើងវិញ', 'Review'), solid: false }
  if (c.status === 'in_progress') return { text: t('រៀនបន្ត', 'Continue'), solid: true }
  if (c.status === 'not_started') return { text: t('ចាប់ផ្តើមរៀន', 'Start'), solid: true }
  return null
}
const where = (c: Course) => {
  if (c.status === 'completed') return t('អ្នកបានរៀនចប់វគ្គនេះ', 'You finished this course')
  if (c.status === 'coming_soon' || c.status === 'no_content') return t('គ្រូកំពុងរៀបចំមេរៀន', 'The teacher is preparing the lessons')
  return pick(c.currentLessonKh, c.currentLesson)
}
const markSeen = (c: Course) => {
  if (!c.is_new || !c.enrollment_id) return
  fetch(`/student/enrollments/${c.enrollment_id}/seen`, { method: 'POST', credentials: 'same-origin', keepalive: true, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || '' } }).catch(() => {})
}

const chip = 'nav-motion inline-flex h-11 shrink-0 cursor-pointer items-center gap-2.5 whitespace-nowrap rounded-full border px-4 text-sm transition-colors'
const chipOn = 'border-(color:--d-accent) bg-(--d-raised) text-(color:--d-ink)'
const chipOff = 'border-(color:--d-line) bg-(--d-panel) text-(color:--d-ink) hover:border-(color:--d-line-strong)'
const box = 'nav-motion h-11 cursor-pointer appearance-none rounded-full border border-(color:--d-line-strong) bg-(--d-panel)! pl-11 pr-10 text-[15px] text-(color:--d-ink) transition-colors hover:border-(color:--d-muted) dark:[color-scheme:dark]'
</script>

<template>
  <StudentLayout :title="t('វគ្គសិក្សារបស់ខ្ញុំ', 'My courses')">
    <div class="student-dashboard mx-auto w-full min-w-0 max-w-[1440px] pb-8">
      <!-- The page and where the student stopped, side by side like on the Dashboard -->
      <header class="grid items-center gap-4 pb-4 sm:pb-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,2.2fr)] xl:grid-cols-[minmax(0,1fr)_minmax(0,1.35fr)] lg:gap-6">
        <div class="min-w-0">
          <h1 class="text-[24px] font-light leading-[1.5] text-(color:--d-ink) sm:text-[28px]">{{ t('វគ្គសិក្សារបស់ខ្ញុំ', 'My courses') }}</h1>
          <Link href="/student/browse" prefetch="hover" cache-for="30s" class="inline-flex min-h-11 items-center gap-2 text-sm leading-relaxed text-(color:--d-muted) underline decoration-(--d-line-strong) underline-offset-4 hover:text-(color:--d-ink) sm:min-h-8"><Compass class="size-4" aria-hidden="true" />{{ t('ស្វែងរកវគ្គថ្មី', 'Find more courses') }}</Link>
        </div>
        <section v-if="resume" class="dash-glow flex min-w-0 flex-col gap-3 rounded-[24px] p-4 sm:flex-row sm:items-center sm:gap-5" aria-labelledby="resume-title" data-resume>
          <div class="flex min-w-0 flex-1 items-center gap-3.5">
            <span class="grid size-12 shrink-0 place-items-center rounded-full border border-(color:--d-line-strong)"><CourseMark :title="resume.title" :major="resume.category" class="size-7" /></span>
            <div class="min-w-0 flex-1">
              <h2 id="resume-title" class="line-clamp-2 text-[15px] font-normal leading-relaxed text-(color:--d-ink) xl:line-clamp-1"><Link :href="resume.overviewHref" prefetch="hover" cache-for="30s" class="hover:text-(color:--d-accent)" @click="markSeen(resume)">{{ titleOf(resume) }}</Link></h2>
              <p class="line-clamp-2 text-sm leading-relaxed text-(color:--d-muted) sm:line-clamp-1">{{ resume.status === 'in_progress' ? t('មេរៀនបន្ទាប់', 'Next lesson') : t('មេរៀនដំបូង', 'First lesson') }}: {{ pick(resume.currentLessonKh, resume.currentLesson) }}</p>
              <div class="mt-2 flex items-center gap-3">
                <LessonBar class="max-w-56 flex-1" :done="resume.completedLessons" :total="resume.totalLessons" :percent="resume.progress" :label="lessonsText(resume)" />
                <span class="shrink-0 text-[13px] tabular-nums leading-normal text-(color:--d-muted)">{{ lessonsText(resume) }}</span>
              </div>
            </div>
          </div>
          <Link :href="resume.learningHref" prefetch="hover" cache-for="30s" class="dash-solid h-11 shrink-0 pl-2.5 pr-5 text-sm" @click="markSeen(resume)"><span class="dash-play" aria-hidden="true"><Play class="size-3 translate-x-px fill-current" /></span>{{ resume.status === 'in_progress' ? t('រៀនបន្ត', 'Continue') : t('ចាប់ផ្តើមរៀន', 'Start') }}</Link>
        </section>
      </header>

      <section v-if="counts.all" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4" :aria-label="t('ស្ថិតិវគ្គសិក្សា', 'Course numbers')" data-summary>
        <component :is="card.href ? Link : 'div'" v-for="card in numbers" :key="card.icon" :href="card.href" class="dash-glow dash-kpi nav-motion flex min-w-0 flex-col rounded-[24px] p-4" :class="card.href && 'edge-light'" :style="{ '--edge': card.edge }">
          <span class="flex items-center gap-2 sm:gap-3 lg:max-xl:gap-2">
            <img :src="`/images/duo/${card.icon}.svg`" alt="" class="size-10 shrink-0 sm:size-11 lg:max-xl:size-9" />
            <span class="min-w-0 text-sm leading-normal [overflow-wrap:anywhere] text-(color:--d-muted)" :class="card.href && 'edge-title nav-motion'">{{ card.label }}</span>
          </span>
          <span class="mt-auto whitespace-nowrap pt-2 text-[30px] font-light leading-[1.15] tabular-nums text-(color:--d-ink) sm:text-[34px]">{{ card.value }}<span v-if="card.unit" class="ml-1 text-lg text-(color:--d-muted)">{{ card.unit }}</span></span>
          <span class="mt-1 text-sm leading-relaxed text-(color:--d-muted)">{{ card.note }}</span>
        </component>
      </section>

      <template v-if="counts.all">
        <div class="mt-4 flex flex-wrap items-center gap-3 sm:mt-5">
          <div class="no-scrollbar -mx-3 flex w-[calc(100%+1.5rem)] gap-2 overflow-x-auto px-3 py-1 sm:mx-0 sm:w-[calc(100%-7rem)] sm:flex-wrap sm:max-xl:-order-2 sm:px-0 xl:w-auto">
            <button v-for="[key, name] in tabs" :key="key" type="button" :data-status="key" :aria-pressed="filters.status === key" :class="[chip, filters.status === key ? chipOn : chipOff]" @click="load({ status: key })">{{ name }}<span class="text-xs tabular-nums text-(color:--d-muted)">{{ counts[key] }}</span></button>
            <button v-if="filtered" type="button" class="inline-flex h-11 shrink-0 cursor-pointer items-center gap-1.5 px-2 text-sm text-(color:--d-accent) underline-offset-4 hover:underline" @click="clear"><X class="size-4" aria-hidden="true" />{{ t('សម្អាតតម្រង', 'Clear') }}</button>
          </div>
          <div class="relative w-full sm:w-auto sm:min-w-52 sm:flex-1">
            <Search class="pointer-events-none absolute left-4 top-1/2 size-[18px] -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" />
            <input v-model="query" type="search" maxlength="100" :aria-label="t('ស្វែងរកវគ្គរបស់ខ្ញុំ', 'Search my courses')" :placeholder="t('ស្វែងរកវគ្គ មេរៀន ឬគ្រូ', 'Course, lesson or teacher')" class="nav-motion h-11 w-full rounded-full border border-(color:--d-line-strong) bg-(--d-panel) pl-12 pr-4 text-[15px] text-(color:--d-ink) transition-colors placeholder:text-(color:--d-muted) hover:border-(color:--d-muted)" @input="onSearch" />
          </div>
          <div class="relative flex-1 sm:flex-none">
            <ArrowDownWideNarrow class="pointer-events-none absolute left-4 top-1/2 size-4 -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" />
            <select :value="filters.sort" :aria-label="t('តម្រៀបតាម', 'Sort by')" :class="[box, 'w-full']" @change="load({ sort: ($event.target as HTMLSelectElement).value })">
              <option value="recent">{{ t('រៀនថ្មីៗ', 'Recently studied') }}</option><option value="newest">{{ t('ចុះឈ្មោះថ្មីៗ', 'Newest') }}</option><option value="oldest">{{ t('ចុះឈ្មោះដំបូង', 'Oldest') }}</option><option value="progress">{{ t('វឌ្ឍនភាពច្រើន', 'Most progress') }}</option><option value="title">{{ t('តាមឈ្មោះ', 'By name') }}</option>
            </select>
            <ChevronDown class="pointer-events-none absolute right-3.5 top-1/2 size-4 -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" />
          </div>
          <select v-if="enrolledCategories.length > 1" :value="filters.category" :aria-label="t('ជំនាញ', 'Major')" :class="[box, 'max-w-full pl-4! dark:[color-scheme:dark]']" class="own-arrow flex-1 pr-10! sm:flex-none" @change="load({ category: ($event.target as HTMLSelectElement).value })">
            <option value="all">{{ t('គ្រប់ជំនាញ', 'All majors') }}</option><option v-for="c in enrolledCategories" :key="c.value" :value="c.value">{{ pick(c.label_km, c.label_en) }}</option>
          </select>
          <div class="ml-auto hidden sm:max-xl:-order-1 rounded-full border border-(color:--d-line-strong) bg-(--d-panel) p-1 sm:flex">
            <button v-for="v in VIEWS" :key="v.key" type="button" :aria-pressed="filters.view === v.key" :aria-label="t(v.kh, v.en)" :title="t(v.kh, v.en)" class="nav-motion grid size-9 cursor-pointer place-items-center rounded-full transition-colors" :class="filters.view === v.key ? 'bg-(--d-raised) text-(color:--d-ink)' : 'text-(color:--d-muted) hover:text-(color:--d-ink)'" @click="setView(v.key)"><component :is="v.icon" class="size-[18px]" aria-hidden="true" /></button>
          </div>
        </div>

        <p v-if="failed" role="alert" class="mt-6 flex flex-wrap items-center gap-4 rounded-[22px] border border-(color:--d-line-strong) bg-(--d-panel) px-5 py-4 text-[15px] leading-relaxed text-(color:--d-ink)">{{ t('ផ្ទុកវគ្គមិនបាន។ សូមពិនិត្យអ៊ីនធឺណិត។', 'Could not load your courses. Check your connection.') }}<button type="button" class="dash-outline h-10 cursor-pointer px-4 text-sm" @click="load({ page: wanted.page })">{{ t('សាកម្តងទៀត', 'Try again') }}</button></p>

        <ul v-if="enrollments.length" class="mt-4 transition-opacity" :class="[filters.view === 'grid' ? 'grid gap-4 sm:grid-cols-2 xl:grid-cols-4' : 'grid gap-3 sm:gap-4', loading && 'opacity-60']" :aria-busy="loading">
          <li v-for="c in enrollments" :key="c.id" data-course class="course-card edge-light nav-motion group relative flex flex-col overflow-hidden rounded-[24px] border border-(color:--d-line) bg-(--d-panel)" :class="filters.view === 'list' && 'sm:flex-row'">
            <CourseCover :title="c.title" :major="c.category" :image="c.thumbnail" :class="filters.view === 'list' && 'shrink-0 sm:aspect-auto sm:min-h-[150px] sm:w-[250px]'" />
            <span v-if="c.is_new" class="absolute right-3 top-3 z-[2] rounded-full bg-black/75 px-3 py-1 text-[13px] leading-relaxed text-white">{{ t('ថ្មី', 'New') }}</span>
            <div class="flex min-w-0 flex-1 flex-col px-4 pb-4 sm:px-5" :class="filters.view === 'list' && 'sm:pt-4'">
              <span class="relative -mt-6 grid size-12 shrink-0 place-items-center rounded-full border border-(color:--d-line-strong) bg-(--d-canvas)" :class="filters.view === 'list' && 'sm:hidden'"><CourseMark :title="c.title" :major="c.category" class="size-6" /></span>
              <h3 class="mt-3 text-base font-medium leading-[1.65] text-(color:--d-ink) line-clamp-2" :class="filters.view === 'list' && 'sm:mt-0'"><Link :href="c.overviewHref" prefetch="hover" cache-for="30s" class="card-link edge-title nav-motion" @click="markSeen(c)">{{ titleOf(c) }}</Link></h3>
              <p class="mt-1 text-sm leading-[1.75] text-(color:--d-muted) line-clamp-2">{{ where(c) }}</p>
              <p class="mb-4 mt-1.5 text-[13px] leading-[1.8] text-(color:--d-muted)">{{ pick(c.teacher.name_kh, c.teacher.name) }}<template v-if="c.totalChapters"> · {{ t(`${c.totalChapters} ម៉ូឌុល`, `${c.totalChapters} ${c.totalChapters === 1 ? 'module' : 'modules'}`) }}</template></p>
              <LessonBar class="mt-auto" :done="c.completedLessons" :total="c.totalLessons" :percent="c.progress" :label="lessonsText(c)" />
              <div class="flex min-h-10 items-center flex-wrap justify-between gap-x-2 gap-y-3 pt-3.5">
                <span class="text-sm tabular-nums leading-relaxed" :class="c.status === 'completed' ? 'text-(color:--d-done)' : 'text-(color:--d-muted)'">{{ lessonsText(c) }}</span>
                <span class="relative z-[2] ml-auto flex gap-2">
                  <Link v-if="c.has_certificate && c.certificateHref" :href="c.certificateHref" class="dash-outline size-10" :aria-label="t('មើលវិញ្ញាបនបត្រ', 'Certificate')" :title="t('មើលវិញ្ញាបនបត្រ', 'Certificate')"><Award class="size-[18px]" aria-hidden="true" /></Link>
                  <Link v-if="action(c)" :href="c.learningHref" prefetch="hover" cache-for="30s" class="h-10 px-4 text-sm" :class="action(c)!.solid ? 'dash-solid' : 'dash-outline'" @click="markSeen(c)">{{ action(c)!.text }}</Link>
                </span>
              </div>
            </div>
          </li>
        </ul>
        <div v-else-if="!failed" class="mt-7 rounded-[28px] border border-(color:--d-line) bg-(--d-panel) px-6 py-14 text-center">
          <p class="text-xl leading-relaxed text-(color:--d-ink)">{{ t('រកមិនឃើញវគ្គ', 'No course found') }}</p>
          <button type="button" class="dash-outline mt-5 h-11 cursor-pointer px-6 text-sm" @click="clear">{{ t('បង្ហាញវគ្គទាំងអស់', 'Show all courses') }}</button>
        </div>

        <nav v-if="pagination.last_page > 1" :aria-label="t('ទំព័រ', 'Pages')" class="mt-10 flex flex-wrap justify-center gap-2">
          <button v-for="n in pagination.last_page" :key="n" type="button" :aria-current="n === pagination.current_page ? 'page' : undefined" :class="[chip, 'min-w-11 justify-center', n === pagination.current_page ? chipOn : chipOff]" @click="load({ page: n })">{{ n }}</button>
        </nav>
      </template>

      <div v-else class="mt-8 rounded-[22px] border border-(color:--d-line-strong) bg-(--d-panel) px-6 py-16 text-center">
        <p class="text-2xl font-light leading-relaxed text-(color:--d-ink)">{{ t('អ្នកមិនទាន់មានវគ្គសិក្សា', 'You have no courses yet') }}</p>
        <p class="mt-1 text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('ជ្រើសវគ្គមួយ រួចចាប់ផ្តើមរៀនបានភ្លាម។', 'Pick one and start right away.') }}</p>
        <Link href="/student/browse" prefetch="hover" cache-for="30s" class="dash-solid mt-5 h-11 px-6 text-sm">{{ t('ស្វែងរកវគ្គសិក្សា', 'Browse courses') }}</Link>
      </div>
    </div>
  </StudentLayout>
</template>

<style scoped>
/* The whole card opens the course; its buttons sit above that link. */
.card-link::after { content: ''; position: absolute; inset: 0; z-index: 1; border-radius: 24px; }
.course-card:has(.card-link:focus-visible) { border-color: var(--d-accent); }
@media (hover: hover) {
  .course-card:hover :deep(.cover-photo img) { filter: none; }
  .course-card:hover :deep(.cover-photo::after) { opacity: 0; }
}
</style>
