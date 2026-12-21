<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import {
  AlertTriangle,
  CalendarDays,
  CheckCircle2,
  ClipboardCheck,
  Clock3,
  FileText,
  Filter,
  LayoutGrid,
  Link2,
  List,
  Search,
  SlidersHorizontal,
  Trophy,
  Upload,
  UserRound,
  X,
  Eye,
} from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'

interface AssessmentRow {
  id: number
  quiz_id?: number
  course_id?: number | null
  title: string
  course: string
  course_thumbnail?: string | null
  teacher?: string
  description?: string
  due_date: string
  due_at_raw?: string | null
  status: string
  status_type: 'graded' | 'submitted' | 'pending' | 'returned' | 'overdue' | 'draft'
  score: string
  score_points: string
  score_num?: number | null
  submitted_on: string
  file_name?: string | null
  feedback?: string | null
  max_points?: number
  attachment_count?: number
  allowed_types?: string[]
}

const props = defineProps<{
  analytics: {
    summary: { total_assignments: number; submitted: number; graded: number; pending?: number; returned?: number; draft?: number; overdue?: number; average_score: number }
    assessments: AssessmentRow[]
    total_count: number
    upcoming_deadlines: Array<{ id: number; quiz_id?: number | null; title: string; due_text: string; due_date: string }>
    recent_feedback: Array<{ id: number; quiz_id?: number | null; title: string; score: number; feedback: string }>
    courses?: string[]
  }
  filters: { status: string; course: string; date_range: string; search: string; sort: string }
}>()

const search = ref(props.filters.search || '')
const course = ref(props.filters.course || 'all')
const status = ref(props.filters.status || 'all')
const sort = ref(props.filters.sort || 'due_date')
const viewMode = ref<'grid' | 'list'>('grid')

const rows = computed(() => props.analytics?.assessments || [])
const summary = computed(() => props.analytics?.summary || { total_assignments: 0, submitted: 0, graded: 0, pending: 0, returned: 0, draft: 0, overdue: 0, average_score: 0 })

const counts = computed(() => ({
  all: props.analytics?.total_count || 0,
  pending: summary.value.pending ?? rows.value.filter(row => row.status_type === 'pending').length,
  submitted: rows.value.filter(row => row.status_type === 'submitted').length,
  graded: rows.value.filter(row => row.status_type === 'graded').length,
  overdue: summary.value.overdue ?? rows.value.filter(row => row.status_type === 'overdue').length,
  returned: summary.value.returned ?? rows.value.filter(row => row.status_type === 'returned').length,
  draft: summary.value.draft ?? rows.value.filter(row => row.status_type === 'draft').length,
}))

const statusTabs = computed(() => [
  { value: 'all', label: 'ទាំងអស់', count: counts.value.all },
  { value: 'pending', label: 'មិនទាន់ធ្វើ', count: counts.value.pending },
  { value: 'submitted', label: 'បានដាក់រួច', count: counts.value.submitted },
  { value: 'graded', label: 'បានដាក់ពិន្ទុ', count: counts.value.graded },
  { value: 'returned', label: 'បានប្រគល់មកវិញ', count: counts.value.returned },
  { value: 'overdue', label: 'ហួសកំណត់', count: counts.value.overdue },
])

const sortedRows = computed(() => {
  const copy = [...rows.value]
  if (sort.value === 'title') return copy.sort((a, b) => a.title.localeCompare(b.title, 'km'))
  if (sort.value === 'newest') return copy.sort((a, b) => (b.submitted_on || '').localeCompare(a.submitted_on || ''))
  return copy.sort((a, b) => {
    const aTime = a.due_at_raw ? new Date(a.due_at_raw).getTime() : Number.MAX_SAFE_INTEGER
    const bTime = b.due_at_raw ? new Date(b.due_at_raw).getTime() : Number.MAX_SAFE_INTEGER
    return aTime - bTime
  })
})

function applyFilters() {
  router.get('/student/assignments', {
    status: status.value,
    course: course.value,
    date_range: props.filters.date_range,
    search: search.value,
    sort: sort.value,
  }, { preserveState: true, preserveScroll: true, replace: true })
}

function setStatus(value: string) {
  status.value = value
  applyFilters()
}

function setCourse(value: string) {
  course.value = value
  applyFilters()
}

function remainingText(row: AssessmentRow) {
  if (!row.due_at_raw) return 'មិនកំណត់ថ្ងៃ'
  const diff = new Date(row.due_at_raw).getTime() - Date.now()
  if (diff <= 0) return 'ហួសកំណត់'
  const hours = Math.ceil(diff / 36e5)
  if (hours < 24) return `នៅសល់ ${hours} ម៉ោងទៀត`
  const days = Math.ceil(hours / 24)
  if (days < 7) return `នៅសល់ ${days} ថ្ងៃទៀត`
  return `នៅសល់ ${Math.ceil(days / 7)} សប្តាហ៍`
}

function statusClass(type: AssessmentRow['status_type']) {
  return {
    pending: 'bg-violet-50 text-violet-700 dark:bg-violet-500/15 dark:text-violet-300',
    draft: 'bg-slate-100 text-slate-700 dark:bg-slate-500/15 dark:text-slate-300',
    submitted: 'bg-sky-50 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300',
    returned: 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
    graded: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
    overdue: 'bg-red-50 text-red-700 dark:bg-red-500/15 dark:text-red-300',
  }[type]
}

function statusLabel(type: AssessmentRow['status_type']) {
  return {
    pending: 'មិនទាន់ធ្វើ',
    draft: 'រក្សាទុកជាព្រាង',
    submitted: 'បានដាក់រួច',
    returned: 'បានប្រគល់មកវិញ',
    graded: 'បានដាក់ពិន្ទុ',
    overdue: 'ហួសកំណត់',
  }[type]
}

function progress(row: AssessmentRow) {
  if (row.status_type === 'graded') return 100
  if (row.status_type === 'submitted') return 100
  if (row.status_type === 'returned') return 100
  if (row.status_type === 'draft') return 50
  return 0
}

function thumbnail(row: AssessmentRow) {
  if (!row.course_thumbnail) return null
  if (/^https?:\/\//.test(row.course_thumbnail)) return row.course_thumbnail
  return row.course_thumbnail.startsWith('/') ? row.course_thumbnail : `/storage/${row.course_thumbnail}`
}
</script>

<template>
  <StudentLayout>
    <div class="min-h-full bg-slate-50/70 px-3 py-6 dark:bg-[#18191a] sm:px-5 lg:px-8">
      <div class="mx-auto max-w-[1500px]">
        <div class="flex items-end justify-between gap-4">
          <div>
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-violet-600 dark:text-violet-400">លំហាត់ និងការវាយតម្លៃ</p>
            <h1 class="mt-1 text-2xl font-extrabold text-slate-950 dark:text-white sm:text-3xl">ស្វែងរកកិច្ចការ</h1>
          </div>
          <label class="relative hidden w-full max-w-[420px] lg:block">
            <Search class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" :size="18" />
            <input v-model="search" @keydown.enter="applyFilters" type="search" placeholder="ស្វែងរកកិច្ចការ ស្នាមប្រឡង..." class="h-12 w-full rounded-full border border-slate-200 bg-white pl-11 pr-4 text-sm shadow-sm outline-none focus:border-violet-500 dark:border-student-line dark:bg-student-panel dark:text-white" />
          </label>
        </div>

        <div class="mt-5 flex flex-wrap items-center gap-2">
          <button v-for="tab in statusTabs" :key="tab.value" type="button" @click="setStatus(tab.value)" :class="status === tab.value ? 'bg-[#7045F5] text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:border-violet-300 dark:border-student-line dark:bg-student-panel dark:text-zinc-300'" class="h-10 rounded-full px-4 text-sm font-bold transition">
            {{ tab.label }} <span class="ml-1 opacity-70">{{ tab.count }}</span>
          </button>
        </div>

        <div class="mt-5 grid gap-5 lg:grid-cols-[240px_minmax(0,1fr)]">
          <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-4 dark:border-student-line dark:bg-student-panel">
            <div class="flex items-center gap-2 border-b border-slate-100 pb-3 font-extrabold text-slate-900 dark:border-student-line dark:text-white">
              <SlidersHorizontal :size="18" /> សម្រង់កិច្ចការ
            </div>

            <div class="mt-4">
              <p class="text-sm font-extrabold text-slate-800 dark:text-zinc-200">មុខវិជ្ជា / មជ្ឈមណ្ឌល</p>
              <div class="mt-3 space-y-2">
                <button type="button" @click="setCourse('all')" class="flex w-full items-center justify-between rounded-lg px-2 py-2 text-sm transition hover:bg-slate-50 dark:hover:bg-zinc-800">
                  <span class="flex items-center gap-2"><span :class="course === 'all' ? 'border-violet-600 bg-violet-600' : 'border-slate-300 dark:border-zinc-600'" class="grid h-4 w-4 place-items-center rounded-full border"><span v-if="course === 'all'" class="h-1.5 w-1.5 rounded-full bg-white"></span></span> ទាំងអស់</span>
                  <span class="text-xs text-slate-400">{{ counts.all }}</span>
                </button>
                <button v-for="name in (props.analytics.courses || [])" :key="name" type="button" @click="setCourse(name)" class="flex w-full items-center justify-between rounded-lg px-2 py-2 text-left text-sm transition hover:bg-slate-50 dark:hover:bg-zinc-800">
                  <span class="flex min-w-0 items-center gap-2"><span :class="course === name ? 'border-violet-600 bg-violet-600' : 'border-slate-300 dark:border-zinc-600'" class="grid h-4 w-4 shrink-0 place-items-center rounded-full border"><span v-if="course === name" class="h-1.5 w-1.5 rounded-full bg-white"></span></span><span class="truncate">{{ name }}</span></span>
                  <span class="ml-2 shrink-0 text-xs text-slate-400">{{ rows.filter(row => row.course === name).length }}</span>
                </button>
              </div>
            </div>

            <div class="mt-5 border-t border-slate-100 pt-4 dark:border-student-line">
              <p class="text-sm font-extrabold text-slate-800 dark:text-zinc-200">របាយការណ៍ខ្លី</p>
              <div class="mt-3 grid grid-cols-2 gap-2">
                <div class="rounded-xl bg-slate-50 p-3 dark:bg-student-canvas/40"><ClipboardCheck :size="16" class="text-violet-500" /><p class="mt-1 text-xs text-slate-500">សរុប</p><p class="font-extrabold">{{ summary.total_assignments }}</p></div>
                <div class="rounded-xl bg-slate-50 p-3 dark:bg-student-canvas/40"><Trophy :size="16" class="text-emerald-500" /><p class="mt-1 text-xs text-slate-500">ពិន្ទុមធ្យម</p><p class="font-extrabold">{{ summary.average_score }}%</p></div>
              </div>
            </div>

            <div v-if="props.analytics.upcoming_deadlines?.length" class="mt-5 border-t border-slate-100 pt-4 dark:border-student-line">
              <p class="text-sm font-extrabold text-slate-800 dark:text-zinc-200">ជិតផុតកំណត់</p>
              <div class="mt-3 space-y-3">
                <Link v-for="item in props.analytics.upcoming_deadlines.slice(0, 3)" :key="item.id" :href="`/student/assignments/${item.quiz_id || item.id}`" class="block text-sm hover:text-violet-600">
                  <p class="line-clamp-2 font-bold">{{ item.title }}</p>
                  <p class="mt-1 text-xs text-red-500">{{ item.due_text }}</p>
                </Link>
              </div>
            </div>
          </aside>

          <main class="min-w-0">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
              <p class="text-sm text-slate-500 dark:text-zinc-400">កំពុងបង្ហាញ <b class="text-slate-800 dark:text-zinc-200">{{ sortedRows.length }}</b> កិច្ចការ</p>
              <div class="flex items-center gap-2">
                <label class="relative block lg:hidden">
                  <Search class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" :size="16" />
                  <input v-model="search" @keydown.enter="applyFilters" type="search" placeholder="ស្វែងរក..." class="h-10 w-44 rounded-xl border border-slate-200 bg-white pl-9 pr-3 text-sm dark:border-student-line dark:bg-student-panel" />
                </label>
                <select v-model="sort" @change="applyFilters" class="h-10 rounded-xl border border-slate-200 bg-white px-3 text-sm outline-none dark:border-student-line dark:bg-student-panel dark:text-white">
                  <option value="due_date">តម្រៀប៖ ថ្ងៃផុតកំណត់</option>
                  <option value="newest">ថ្មីបំផុត</option>
                  <option value="title">តាមឈ្មោះ</option>
                </select>
                <div class="hidden rounded-xl border border-slate-200 p-1 sm:flex dark:border-student-line">
                  <button type="button" @click="viewMode = 'grid'" :class="viewMode === 'grid' ? 'bg-violet-600 text-white' : 'text-slate-500'" class="grid h-8 w-8 place-items-center rounded-lg"><LayoutGrid :size="16" /></button>
                  <button type="button" @click="viewMode = 'list'" :class="viewMode === 'list' ? 'bg-violet-600 text-white' : 'text-slate-500'" class="grid h-8 w-8 place-items-center rounded-lg"><List :size="16" /></button>
                </div>
              </div>
            </div>

            <div v-if="sortedRows.length === 0" class="grid min-h-72 place-items-center rounded-2xl border border-dashed border-slate-300 bg-white dark:border-student-line dark:bg-student-panel">
              <div class="text-center"><Filter :size="38" class="mx-auto text-slate-300" /><p class="mt-3 font-bold text-slate-500">មិនមានកិច្ចការត្រូវគ្នា</p></div>
            </div>

            <div :class="viewMode === 'grid' ? 'grid gap-4 md:grid-cols-2 xl:grid-cols-3' : 'space-y-3'">
              <article v-for="row in sortedRows" :key="row.id" :class="viewMode === 'list' ? 'sm:flex' : ''" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md dark:border-student-line dark:bg-student-panel">
                <div :class="viewMode === 'list' ? 'sm:w-56 sm:shrink-0' : 'h-44'" class="relative bg-gradient-to-br from-violet-100 to-sky-100 dark:from-violet-500/15 dark:to-sky-500/10">
                  <img v-if="thumbnail(row)" :src="thumbnail(row)!" :alt="row.course" class="h-full w-full object-cover" />
                  <div v-else class="grid h-full w-full place-items-center"><ClipboardCheck :size="44" class="text-violet-400" /></div>
                  <span :class="statusClass(row.status_type)" class="absolute left-3 top-3 inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-extrabold shadow-sm"><span class="h-1.5 w-1.5 rounded-full bg-current"></span>{{ statusLabel(row.status_type) }}</span>
                  <button type="button" class="absolute right-3 top-3 grid h-8 w-8 place-items-center rounded-full border border-white/70 bg-white/90 text-slate-500 shadow-sm"><X :size="15" /></button>
                </div>

                <div :class="viewMode === 'list' ? 'flex-1' : ''" class="p-4">
                  <p class="text-xs font-bold text-violet-600 dark:text-violet-400">{{ row.course }}</p>
                  <h2 class="mt-2 line-clamp-2 min-h-12 text-base font-extrabold leading-6 text-slate-950 dark:text-white">{{ row.title }}</h2>
                  <p class="mt-1 line-clamp-2 min-h-10 text-sm leading-5 text-slate-500 dark:text-zinc-400">{{ row.description || 'សិក្សាសេចក្តីណែនាំ និងដាក់ចម្លើយរបស់អ្នក។' }}</p>

                  <div class="mt-3 flex flex-wrap gap-x-3 gap-y-1 text-xs text-slate-500 dark:text-zinc-400">
                    <span class="inline-flex items-center gap-1"><UserRound :size="13" /> {{ row.teacher || '-' }}</span>
                    <span class="inline-flex items-center gap-1"><Trophy :size="13" /> {{ row.status_type === 'graded' ? row.score_points : `${row.max_points || 100} ពិន្ទុ` }}</span>
                  </div>

                  <div class="mt-3 flex flex-wrap gap-2 text-[11px] font-bold text-slate-500 dark:text-zinc-400">
                    <span class="inline-flex items-center gap-1 rounded-md bg-slate-50 px-2 py-1 dark:bg-student-raised"><Upload :size="12" /> Upload</span>
                    <span class="inline-flex items-center gap-1 rounded-md bg-slate-50 px-2 py-1 dark:bg-student-raised"><Link2 :size="12" /> Link</span>
                    <span class="inline-flex items-center gap-1 rounded-md bg-slate-50 px-2 py-1 dark:bg-student-raised"><FileText :size="12" /> Text</span>
                    <span v-if="row.attachment_count" class="inline-flex items-center gap-1 rounded-md bg-slate-50 px-2 py-1 dark:bg-student-raised">{{ row.attachment_count }} ឯកសារណែនាំ</span>
                  </div>

                  <div class="mt-4">
                    <div class="mb-2 flex items-center justify-between text-xs"><span class="text-slate-500">ស្ថានភាពការប្រគល់</span><b :class="row.status_type === 'graded' ? 'text-emerald-600' : 'text-slate-700 dark:text-zinc-200'">{{ progress(row) }}%</b></div>
                    <div class="h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-student-raised"><div :class="row.status_type === 'graded' ? 'bg-emerald-500' : row.status_type === 'overdue' ? 'bg-red-500' : row.status_type === 'submitted' ? 'bg-sky-500' : 'bg-violet-500'" class="h-full rounded-full" :style="{ width: `${progress(row)}%` }"></div></div>
                  </div>

                  <div class="mt-4 flex items-end justify-between gap-2 border-t border-slate-100 pt-3 dark:border-student-line">
                    <div class="text-xs text-slate-500">
                      <span class="flex items-center gap-1"><CalendarDays :size="13" /> {{ row.due_date }}</span>
                      <span :class="row.status_type === 'overdue' ? 'text-red-500' : 'text-sky-600'" class="mt-1 flex items-center gap-1"><Clock3 :size="13" /> {{ remainingText(row) }}</span>
                    </div>
                    <Link :href="`/student/assignments/${row.quiz_id || row.id}`" :class="row.status_type === 'graded' ? 'bg-emerald-600' : row.status_type === 'overdue' ? 'bg-red-600' : row.status_type === 'submitted' ? 'border border-sky-200 text-sky-700 dark:border-sky-500/30' : 'bg-violet-600'" class="inline-flex h-9 shrink-0 items-center gap-1 rounded-lg px-3 text-xs font-bold text-white hover:brightness-105">
                      <Eye v-if="row.status_type === 'graded' || row.status_type === 'submitted'" :size="14" />
                      {{ row.status_type === 'graded' ? 'មើលពិន្ទុ' : row.status_type === 'submitted' ? 'មើលការប្រគល់' : row.status_type === 'draft' ? 'បន្តកែ' : row.status_type === 'overdue' ? 'ប្រគល់យឺត' : 'ចាប់ផ្តើមធ្វើ' }}
                    </Link>
                  </div>
                </div>
              </article>
            </div>
          </main>
        </div>
      </div>
    </div>
  </StudentLayout>
</template>
