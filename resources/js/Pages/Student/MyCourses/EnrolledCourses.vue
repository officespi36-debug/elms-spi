<script setup lang="ts">
import { computed, onUnmounted, ref, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { ArrowDownWideNarrow, Award, ChevronDown, ChevronLeft, ChevronRight, Compass, LayoutGrid, List, Search, X } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import CourseCard from '@/Components/Student/CourseCard.vue'
import MyCourseTabs from '@/Components/Student/MyCourseTabs.vue'
import { useLanguage } from '@/Services/i18n'

type Status = 'in_progress' | 'not_started' | 'completed' | 'coming_soon' | 'no_content'
interface Course {
  id: number; enrollment_id?: number; is_new?: boolean
  title: string; titleKh?: string; thumbnail?: string | null; category: string; categoryKh?: string; subject?: string | null; subjectKh?: string | null
  level?: string | null; studentsCount?: number; rating?: number | null; reviewsCount?: number
  status: Status; progress: number; teacher: { name: string; name_kh?: string }
  currentChapter: string; currentChapterKh?: string; currentLesson: string; currentLessonKh?: string
  completedLessons: number; totalLessons: number; completedChapters: number; totalChapters: number
  last_accessed_at?: string | null; last_accessed_km?: string | null; enrolledDate: string; enrolledDateKh?: string
  overviewHref: string; learningHref: string; has_certificate?: boolean; certificateHref?: string | null
}
interface Filters { tab: 'all' | 'history' | 'certificates'; status: string; category: string; subject: string; sort: string; q: string; view: 'grid' | 'list'; page: number }

const props = defineProps<{
  enrollments: Course[]
  counts: Record<'all' | 'in_progress' | 'not_started' | 'completed' | 'coming_soon', number>
  summary: { overallProgress: number; totalLessonsDone: number; totalLessonsAll: number; certificatesCount: number }
  pagination: { current_page: number; last_page: number; total: number }
  filters: Filters
}>()

const { currentLang } = useLanguage()
const km = computed(() => currentLang.value === 'km')
const t = (kh: string, en: string) => (km.value ? kh : en)
const pick = (kh?: string | null, en?: string | null) => (km.value ? kh || en : en || kh) || ''
const titleOf = (c: Course) => pick(c.titleKh, c.title)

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
  router.get('/student/my-courses/enrolled', { ...(f.tab !== 'all' ? { tab: f.tab } : {}), status: f.status, category: f.category, sort: f.sort, view: f.view, page: f.page, ...(f.sort === 'title' ? { lang: currentLang.value } : {}), ...(f.q ? { q: f.q } : {}) }, {
    only: ['enrollments', 'counts', 'pagination', 'filters'], preserveState: true, preserveScroll: true, replace: true,
    onStart: () => { loading.value = true }, onFinish: () => { if (mine === visit) loading.value = false },
    onHttpException: () => { failed.value = true; return false }, onNetworkError: () => { failed.value = true; return false },
  })
}
const onSearch = () => { clearTimeout(timer); timer = setTimeout(() => load({}), 300) }
onUnmounted(() => clearTimeout(timer))
const clear = () => { query.value = ''; load({ status: 'all', category: 'all', q: '' }) }
const filtered = computed(() => props.filters.status !== 'all' || props.filters.category !== 'all' || !!props.filters.q)

// The states a student has courses in; ticking several shows them together.
const states = computed(() => ([
  ['not_started', t('មិនទាន់ចាប់ផ្តើម', 'Not started')], ['in_progress', t('កំពុងរៀន', 'In progress')], ['completed', t('រៀនចប់', 'Completed')], ['coming_soon', t('នឹងមកដល់', 'Coming soon')],
] as const).filter(([key]) => props.counts[key] > 0 || ticked.value.includes(key)))
const ticked = ref<string[]>([])
watch(() => props.filters.status, s => { ticked.value = s === 'all' ? [] : s.split(',') }, { immediate: true })
const tick = () => load({ status: ticked.value.join(',') || 'all' })
const rows = computed(() => props.filters.tab === 'history' || props.filters.view === 'list')
const VIEWS = [{ key: 'grid', icon: LayoutGrid, kh: 'ជាក្រឡា', en: 'Grid' }, { key: 'list', icon: List, kh: 'ជាបញ្ជី', en: 'List' }] as const
const setView = (view: 'grid' | 'list') => {
  try { localStorage.setItem('elms_courses_view', view) } catch { /* private window */ }
  load({ view, page: props.pagination.current_page })
}

// ---- cards ----
const noteOf = (c: Course) => {
  if (!c.totalLessons) return t('គ្រូកំពុងរៀបចំមេរៀន', 'Lessons are being prepared')
  const last = props.filters.tab === 'history' && pick(c.last_accessed_km, c.last_accessed_at)
  return last ? t(`រៀនចុងក្រោយ ${last}`, `Last studied ${last}`) : null
}
const empty = computed(() => ({
  all: { title: t('អ្នកមិនទាន់មានវគ្គសិក្សា', 'You have no courses yet'), text: t('ជ្រើសវគ្គមួយ រួចចាប់ផ្តើមរៀនបានភ្លាម។', 'Pick one and start right away.') },
  history: { title: t('មិនទាន់មានប្រវត្តិរៀន', 'Nothing studied yet'), text: t('វគ្គដែលអ្នកបានបើករៀន នឹងបង្ហាញនៅទីនេះ។', 'Courses you have opened show up here.') },
  certificates: { title: t('មិនទាន់មានវិញ្ញាបនបត្រ', 'No certificates yet'), text: t('រៀនគ្រប់មេរៀនក្នុងវគ្គមួយ ដើម្បីទទួលបានវិញ្ញាបនបត្រ។', 'Finish every lesson of a course to earn one.') },
}[props.filters.tab]))
const action = (c: Course) => {
  if (c.status === 'completed') return { text: t('ពិនិត្យឡើងវិញ', 'Review'), solid: false }
  if (c.status === 'in_progress') return { text: t('រៀនបន្ត', 'Continue'), solid: true }
  if (c.status === 'not_started') return { text: t('ចាប់ផ្តើមរៀន', 'Start'), solid: true }
  return null
}
const tagsOf = (c: Course) => [...new Set([pick(c.categoryKh, c.category), pick(c.subjectKh, c.subject)].filter(Boolean))]
const markSeen = (c: Course) => {
  if (!c.is_new || !c.enrollment_id) return
  fetch(`/student/enrollments/${c.enrollment_id}/seen`, { method: 'POST', credentials: 'same-origin', keepalive: true, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || '' } }).catch(() => {})
}

const box = 'nav-motion h-11 max-sm:w-full cursor-pointer appearance-none rounded-full border border-(color:--d-line-strong) bg-(--d-panel)! pl-11 pr-10 text-[15px] text-(color:--d-ink) transition-colors hover:border-(color:--d-muted) dark:[color-scheme:dark]'
</script>

<template>
  <StudentLayout :title="t('វគ្គសិក្សារបស់ខ្ញុំ', 'My courses')">
    <div class="student-dashboard mx-auto w-full min-w-0 max-w-[1440px] pb-8">
      <header class="flex flex-wrap items-center justify-between gap-x-8 gap-y-1">
        <h1 class="text-[24px] font-semibold leading-[1.5] text-(color:--d-ink) sm:text-[28px]">{{ t('វគ្គសិក្សារបស់ខ្ញុំ', 'My courses') }}</h1>
        <dl v-if="counts.all" class="flex flex-wrap gap-x-6 gap-y-1 text-sm leading-relaxed text-(color:--d-muted)" data-summary>
          <div><dt class="inline">{{ t('វឌ្ឍនភាពសរុប', 'Overall') }}</dt> <dd class="inline font-medium tabular-nums text-(color:--d-ink)">{{ summary.overallProgress }}%</dd></div>
          <div><dt class="inline">{{ t('មេរៀនដែលរៀនចប់', 'Lessons done') }}</dt> <dd class="inline font-medium tabular-nums text-(color:--d-ink)">{{ summary.totalLessonsDone }}/{{ summary.totalLessonsAll }}</dd></div>
          <div><dt class="inline">{{ t('វិញ្ញាបនបត្រ', 'Certificates') }}</dt> <dd class="inline font-medium tabular-nums text-(color:--d-ink)">{{ summary.certificatesCount }}</dd></div>
        </dl>
      </header>
      <MyCourseTabs :active="filters.tab" />

      <div v-if="counts.all" class="flex flex-wrap items-center gap-x-6 gap-y-3 border-b border-(color:--d-line) py-3.5">
        <fieldset v-if="filters.tab !== 'certificates'" class="flex w-full flex-wrap items-center gap-x-6 xl:w-auto">
          <legend class="sr-only">{{ t('ស្ថានភាព', 'Status') }}</legend>
          <label v-for="[key, name] in states" :key="key" class="flex min-h-11 cursor-pointer items-center gap-2.5 text-[15px] text-(color:--d-ink)"><input v-model="ticked" type="checkbox" :value="key" :data-status="key" class="size-[18px] cursor-pointer accent-(--d-accent-fill) dark:[color-scheme:dark]" @change="tick" />{{ name }}<span class="text-[13px] tabular-nums text-(color:--d-muted)">{{ counts[key] }}</span></label>
          <button v-if="filtered" type="button" class="inline-flex h-11 cursor-pointer items-center gap-1.5 text-sm text-(color:--d-accent) underline-offset-4 hover:underline" @click="clear"><X class="size-4" aria-hidden="true" />{{ t('សម្អាតតម្រង', 'Clear') }}</button>
        </fieldset>
        <div class="flex w-full min-w-0 flex-wrap items-center gap-3 sm:flex-nowrap xl:ml-auto xl:w-auto xl:flex-1 xl:justify-end">
          <div class="relative min-w-[170px] flex-1 xl:max-w-80">
            <Search class="pointer-events-none absolute left-4 top-1/2 size-[18px] -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" />
            <input v-model="query" type="search" maxlength="100" :aria-label="t('ស្វែងរកវគ្គរបស់ខ្ញុំ', 'Search my courses')" :placeholder="t('ស្វែងរកវគ្គ មេរៀន ឬគ្រូ', 'Course, lesson or teacher')" class="nav-motion h-11 w-full rounded-full border border-(color:--d-line-strong) bg-(--d-panel) pl-11 pr-4 text-[15px] text-(color:--d-ink) transition-colors placeholder:text-(color:--d-muted) hover:border-(color:--d-muted)" @input="onSearch" />
          </div>
          <div v-if="filters.tab !== 'history'" class="relative max-sm:flex-1 sm:shrink-0">
            <ArrowDownWideNarrow class="pointer-events-none absolute left-4 top-1/2 size-4 -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" />
            <select :value="filters.sort" :aria-label="t('តម្រៀបតាម', 'Sort by')" :class="box" @change="load({ sort: ($event.target as HTMLSelectElement).value })">
              <option value="recent">{{ t('រៀនថ្មីៗ', 'Recently studied') }}</option><option value="newest">{{ t('ចុះឈ្មោះថ្មីៗ', 'Newest') }}</option><option value="oldest">{{ t('ចុះឈ្មោះដំបូង', 'Oldest') }}</option><option value="progress">{{ t('វឌ្ឍនភាពច្រើន', 'Most progress') }}</option><option value="title">{{ t('តាមឈ្មោះ', 'By name') }}</option>
            </select>
            <ChevronDown class="pointer-events-none absolute right-3.5 top-1/2 size-4 -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" />
          </div>
          <div v-if="filters.tab !== 'history'" class="hidden shrink-0 rounded-full border border-(color:--d-line-strong) bg-(--d-panel) p-1 sm:flex">
            <button v-for="v in VIEWS" :key="v.key" type="button" :aria-pressed="filters.view === v.key" :aria-label="t(v.kh, v.en)" :title="t(v.kh, v.en)" class="nav-motion grid size-9 cursor-pointer place-items-center rounded-full transition-colors" :class="filters.view === v.key ? 'bg-(--d-raised) text-(color:--d-ink)' : 'text-(color:--d-muted) hover:text-(color:--d-ink)'" @click="setView(v.key)"><component :is="v.icon" class="size-[18px]" aria-hidden="true" /></button>
          </div>
        </div>
      </div>

      <p v-if="failed" role="alert" class="mt-6 flex flex-wrap items-center gap-4 rounded-[22px] border border-(color:--d-line-strong) bg-(--d-panel) px-5 py-4 text-[15px] leading-relaxed text-(color:--d-ink)">{{ t('ផ្ទុកវគ្គមិនបាន។ សូមពិនិត្យអ៊ីនធឺណិត។', 'Could not load your courses. Check your connection.') }}<button type="button" class="dash-outline h-11 cursor-pointer px-5 text-sm" @click="load({ ...wanted })">{{ t('ព្យាយាមម្តងទៀត', 'Try again') }}</button></p>

      <ul v-if="enrollments.length" class="transition-opacity" :class="[rows ? '' : 'mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4', loading && 'opacity-60']" :aria-busy="loading">
        <CourseCard
          v-for="c in enrollments" :key="c.id" :row="rows" :title="c.title" :name="titleOf(c)" :image="c.thumbnail" :major="c.category" :tags="tagsOf(c)" :teacher="pick(c.teacher.name_kh, c.teacher.name)"
          :level="c.level" :students="c.studentsCount" :rating="c.rating" :reviews="c.reviewsCount" :href="c.overviewHref" :play-href="action(c) ? c.learningHref : null" :is-new="c.is_new" :note="noteOf(c)"
          :progress="{ done: c.completedLessons, total: c.totalLessons, percent: c.progress }" @open="markSeen(c)"
        >
          <Link v-if="c.has_certificate && c.certificateHref" :href="c.certificateHref" class="dash-outline size-10" :aria-label="t('មើលវិញ្ញាបនបត្រ', 'Certificate')" :title="t('មើលវិញ្ញាបនបត្រ', 'Certificate')"><Award class="size-[18px]" aria-hidden="true" /></Link>
          <Link v-if="action(c)" :href="c.learningHref" prefetch="hover" cache-for="30s" class="h-10 px-4 text-sm" :class="action(c)!.solid ? 'dash-solid' : 'dash-outline'" @click="markSeen(c)">{{ action(c)!.text }}</Link>
        </CourseCard>
      </ul>
      <div v-else-if="!failed" class="mt-6 rounded-[24px] border border-dashed border-(color:--d-line-strong) px-6 py-14 text-center">
        <template v-if="counts.all && filtered">
          <p class="text-lg font-medium leading-relaxed text-(color:--d-ink)">{{ t('រកមិនឃើញវគ្គ', 'No course found') }}</p>
          <button type="button" class="dash-outline mt-5 h-11 cursor-pointer px-6 text-sm" @click="clear">{{ t('បង្ហាញវគ្គទាំងអស់', 'Show all courses') }}</button>
        </template>
        <template v-else>
          <p class="text-lg font-medium leading-relaxed text-(color:--d-ink)">{{ empty.title }}</p>
          <p class="mt-1 text-[15px] leading-relaxed text-(color:--d-muted)">{{ empty.text }}</p>
          <Link :href="counts.all ? '/student/my-courses/enrolled' : '/student/browse'" prefetch="hover" cache-for="30s" class="dash-solid mt-5 h-11 px-6 text-sm">{{ counts.all ? t('មើលវគ្គរបស់ខ្ញុំ', 'See my courses') : t('ស្វែងរកវគ្គសិក្សា', 'Browse courses') }}</Link>
        </template>
      </div>

      <nav v-if="pagination.last_page > 1" :aria-label="t('ទំព័រ', 'Pages')" class="mt-8 flex flex-wrap items-center justify-center gap-1">
        <button type="button" class="page-step" :disabled="pagination.current_page <= 1" :aria-label="t('ទំព័រមុន', 'Previous page')" @click="load({ page: pagination.current_page - 1 })"><ChevronLeft class="size-5" aria-hidden="true" /></button>
        <button v-for="n in pagination.last_page" :key="n" type="button" :aria-current="n === pagination.current_page ? 'page' : undefined" class="grid size-11 cursor-pointer place-items-center text-[15px] tabular-nums" :class="n === pagination.current_page ? 'font-semibold text-(color:--d-ink) underline decoration-(--d-accent) decoration-2 underline-offset-8' : 'text-(color:--d-muted) hover:text-(color:--d-ink)'" @click="load({ page: n })">{{ n }}</button>
        <button type="button" class="page-step" :disabled="pagination.current_page >= pagination.last_page" :aria-label="t('ទំព័របន្ទាប់', 'Next page')" @click="load({ page: pagination.current_page + 1 })"><ChevronRight class="size-5" aria-hidden="true" /></button>
      </nav>

      <div v-if="counts.all && filters.tab === 'all'" class="mt-6 text-center"><Link href="/student/browse" prefetch="hover" cache-for="30s" class="dash-outline h-11 px-6 text-sm"><Compass class="size-4" aria-hidden="true" />{{ t('ស្វែងរកវគ្គថ្មី', 'Find more courses') }}</Link></div>
    </div>
  </StudentLayout>
</template>

<style scoped>
.page-step { display: grid; width: 44px; height: 44px; place-items: center; cursor: pointer; border-radius: 999px; color: var(--d-ink); }
.page-step:hover:not(:disabled) { background: var(--d-raised); }
.page-step:disabled { cursor: default; opacity: .35; }
</style>
