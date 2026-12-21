<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import {
  AlertTriangle,
  CheckCircle2,
  ClipboardCheck,
  Clock3,
  Eye,
  Filter,
  FileText,
  Search,
  RotateCcw,
  Trophy,
} from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'

interface AssessmentRow {
  id: number
  quiz_id?: number
  course_id?: number | null
  title: string
  subtitle?: string
  course: string
  teacher?: string
  description?: string
  max_points?: number
  attachment_count?: number
  allowed_types?: string[]
  due_date: string
  due_at_raw?: string | null
  status: string
  status_type: 'graded' | 'submitted' | 'pending' | 'returned' | 'overdue' | 'draft'
  score: string
  score_points: string
  submitted_on: string
  file_name?: string | null
  feedback?: string | null
  can_upload?: boolean
}

const props = defineProps<{
  analytics: {
    summary: {
      total_assignments: number
      submitted: number
      graded: number
      average_score: number
    }
    assessments: AssessmentRow[]
    total_count: number
    upcoming_deadlines: Array<{ id: number; quiz_id?: number | null; title: string; due_text: string; due_date: string }>
    recent_feedback: Array<{ id: number; quiz_id?: number | null; title: string; score: number; feedback: string }>
    courses?: string[]
  }
  filters: {
    status: string
    course: string
    date_range: string
    search: string
    sort: string
  }
}>()

const search = ref(props.filters.search || '')
const course = ref(props.filters.course || 'all')
const status = ref(props.filters.status || 'all')
const sort = ref(props.filters.sort || 'due_date')

const rows = computed(() => props.analytics?.assessments || [])
const sortedRows = computed(() => {
  const copy = [...rows.value]
  if (sort.value === 'title') {
    return copy.sort((a, b) => a.title.localeCompare(b.title, 'km'))
  }
  if (sort.value === 'newest') {
    return copy.sort((a, b) => (b.submitted_on || '').localeCompare(a.submitted_on || ''))
  }
  return copy.sort((a, b) => {
    const aTime = a.due_at_raw ? new Date(a.due_at_raw).getTime() : Number.MAX_SAFE_INTEGER
    const bTime = b.due_at_raw ? new Date(b.due_at_raw).getTime() : Number.MAX_SAFE_INTEGER
    return aTime - bTime
  })
})
const summary = computed(() => props.analytics?.summary || {
  total_assignments: 0,
  submitted: 0,
  graded: 0,
  average_score: 0,
})

const pendingCount = computed(() => rows.value.filter(row =>
  row.status_type === 'pending',
).length)
const overdueCount = computed(() => rows.value.filter(row =>
  row.status_type === 'overdue',
).length)

const statusTabs = computed(() => [
  { value: 'all', label: 'ទាំងអស់', count: props.analytics.total_count },
  { value: 'pending', label: 'មិនទាន់ធ្វើ', count: rows.value.filter(row => row.status_type === 'pending').length },
  { value: 'submitted', label: 'បានដាក់រួច', count: rows.value.filter(row => row.status_type === 'submitted').length },
  { value: 'graded', label: 'បានដាក់ពិន្ទុ', count: rows.value.filter(row => row.status_type === 'graded').length },
  { value: 'overdue', label: 'ហួសកំណត់', count: rows.value.filter(row => row.status_type === 'overdue').length },
])

const statusMeta = (type: AssessmentRow['status_type']) => ({
  draft: {
    label: 'រក្សាទុកជាព្រាង',
    card: 'border-slate-300 dark:border-slate-600',
    badge: 'bg-slate-100 text-slate-700 dark:bg-slate-500/15 dark:text-slate-300',
    icon: FileText,
  },
  pending: {
    label: 'មិនទាន់ធ្វើ',
    card: 'border-violet-200 dark:border-violet-500/30',
    badge: 'bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-300',
    icon: Clock3,
  },
  submitted: {
    label: 'បានដាក់រួច',
    card: 'border-sky-200 dark:border-sky-500/30',
    badge: 'bg-sky-100 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300',
    icon: CheckCircle2,
  },
  overdue: {
    label: 'ហួសកំណត់',
    card: 'border-red-200 dark:border-red-500/30',
    badge: 'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300',
    icon: AlertTriangle,
  },
  graded: {
    label: 'បានកែរួច',
    card: 'border-emerald-200 dark:border-emerald-500/30',
    badge: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
    icon: CheckCircle2,
  },
  returned: {
    label: 'បានផ្ញើត្រឡប់',
    card: 'border-amber-200 dark:border-amber-500/30',
    badge: 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
    icon: RotateCcw,
  },
}[type])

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

function remainingText(row: AssessmentRow) {
  if (!row.due_at_raw) return ''
  const due = new Date(row.due_at_raw).getTime()
  const diff = due - Date.now()
  if (diff <= 0) return 'ហួសកំណត់'
  const hours = Math.ceil(diff / 36e5)
  if (hours < 24) return `នៅសល់ ${hours} ម៉ោងទៀត`
  const days = Math.ceil(hours / 24)
  if (days < 7) return `នៅសល់ ${days} ថ្ងៃទៀត`
  return `នៅសល់ ${Math.ceil(days / 7)} សប្តាហ៍`
}
</script>

<template>
  <StudentLayout>
    <div class="min-h-full px-3 py-5 sm:px-5 lg:px-8">
      <div class="mx-auto max-w-[1500px]">
        <div class="mb-5">
          <p class="text-xs font-bold uppercase tracking-[0.18em] text-violet-600 dark:text-violet-400">លំហាត់ និងការវាយតម្លៃ</p>
          <h1 class="mt-1 text-2xl font-extrabold text-slate-950 dark:text-white">កិច្ចការសិក្សា</h1>
        </div>

        <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
          <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-[#2d2f31] dark:bg-[#1e1f20]">
            <div class="flex items-center gap-2 text-slate-500 dark:text-zinc-400"><ClipboardCheck :size="17" /> កិច្ចការសរុប</div>
            <p class="mt-2 text-2xl font-extrabold text-slate-950 dark:text-white">{{ summary.total_assignments }}</p>
          </div>
          <div class="rounded-2xl border border-sky-200 bg-white p-4 dark:border-sky-500/20 dark:bg-[#1e1f20]">
            <div class="flex items-center gap-2 text-sky-600"><CheckCircle2 :size="17" /> បានដាក់រួច</div>
            <p class="mt-2 text-2xl font-extrabold text-sky-700 dark:text-sky-300">{{ summary.submitted }}</p>
          </div>
          <div class="rounded-2xl border border-violet-200 bg-white p-4 dark:border-violet-500/20 dark:bg-[#1e1f20]">
            <div class="flex items-center gap-2 text-violet-600"><Clock3 :size="17" /> មិនទាន់ធ្វើ</div>
            <p class="mt-2 text-2xl font-extrabold text-violet-700 dark:text-violet-300">{{ pendingCount }}</p>
          </div>
          <div class="rounded-2xl border border-red-200 bg-white p-4 dark:border-red-500/20 dark:bg-[#1e1f20]">
            <div class="flex items-center gap-2 text-red-600"><AlertTriangle :size="17" /> ហួសកំណត់</div>
            <p class="mt-2 text-2xl font-extrabold text-red-700 dark:text-red-300">{{ overdueCount }}</p>
          </div>
          <div class="col-span-2 rounded-2xl border border-emerald-200 bg-white p-4 lg:col-span-1 dark:border-emerald-500/20 dark:bg-[#1e1f20]">
            <div class="flex items-center gap-2 text-emerald-600"><Trophy :size="17" /> ពិន្ទុមធ្យម</div>
            <p class="mt-2 text-2xl font-extrabold text-emerald-700 dark:text-emerald-300">{{ summary.average_score }}%</p>
          </div>
        </div>

        <div class="mt-5 space-y-2 rounded-2xl border border-slate-200 bg-white p-3 dark:border-[#2d2f31] dark:bg-[#1e1f20]">
          <div class="grid gap-3 md:grid-cols-[minmax(220px,1fr)_220px_220px]">
            <label class="relative">
              <Search class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" :size="17" />
              <input v-model="search" @keydown.enter="applyFilters" type="search" placeholder="ស្វែងរកកិច្ចការ..." class="h-11 w-full rounded-xl border border-slate-200 bg-slate-50 pl-10 pr-3 text-sm outline-none focus:border-violet-500 dark:border-zinc-700 dark:bg-zinc-950/40 dark:text-white" />
            </label>
            <select v-model="course" @change="applyFilters" class="h-11 rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950/40 dark:text-white">
              <option value="all">មុខវិជ្ជាទាំងអស់</option>
              <option v-for="name in (props.analytics.courses || [])" :key="name" :value="name">{{ name }}</option>
            </select>
            <select v-model="sort" @change="applyFilters" class="h-11 rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950/40 dark:text-white">
              <option value="due_date">តម្រៀប៖ ថ្ងៃផុតកំណត់</option>
              <option value="newest">ថ្មីបំផុត</option>
              <option value="title">តាមឈ្មោះ</option>
            </select>
          </div>
          <div class="grid grid-cols-2 gap-1 rounded-xl border border-slate-200 p-1 sm:grid-cols-3 lg:grid-cols-5 dark:border-zinc-700">
            <button v-for="tab in statusTabs" :key="tab.value" type="button" @click="setStatus(tab.value)" :class="status === tab.value ? 'bg-violet-600 text-white' : 'text-slate-600 hover:bg-slate-100 dark:text-zinc-300 dark:hover:bg-zinc-800'" class="min-h-10 rounded-lg px-2 py-2 text-xs font-bold transition">
              {{ tab.label }} ({{ tab.count }})
            </button>
          </div>
        </div>

        <div class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1fr)_300px]">
          <div class="space-y-3">
            <div v-if="rows.length === 0" class="rounded-2xl border border-dashed border-slate-300 py-16 text-center dark:border-zinc-700">
              <Filter class="mx-auto text-slate-300 dark:text-zinc-600" :size="34" />
              <p class="mt-3 font-bold text-slate-600 dark:text-zinc-300">មិនមានកិច្ចការត្រូវគ្នា</p>
            </div>

            <article v-for="row in sortedRows" :key="row.id" :class="statusMeta(row.status_type).card" class="rounded-2xl border bg-white p-4 shadow-sm dark:bg-[#1e1f20] sm:p-5">
              <div class="flex items-start justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                  <span :class="statusMeta(row.status_type).badge" class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-extrabold">
                    <component :is="statusMeta(row.status_type).icon" :size="14" />
                    {{ statusMeta(row.status_type).label }}
                  </span>
                  <span class="rounded-full bg-violet-50 px-3 py-1.5 text-xs font-bold text-violet-700 dark:bg-violet-500/10 dark:text-violet-300">🌐 {{ row.course }}</span>
                </div>
                <div class="text-right text-xs text-slate-500 dark:text-zinc-400">
                  <span class="block">ផុតកំណត់</span>
                  <span class="font-bold text-slate-700 dark:text-zinc-200">{{ row.due_date }}</span>
                  <span :class="row.status_type === 'overdue' ? 'text-red-600' : 'text-sky-600'" class="mt-1 block font-bold">{{ remainingText(row) }}</span>
                </div>
              </div>

              <h2 class="mt-4 text-lg font-extrabold text-slate-950 dark:text-white">{{ row.title }}</h2>
              <p class="mt-2 line-clamp-1 text-sm text-slate-600 dark:text-zinc-400">{{ row.description || 'សិក្សាសេចក្តីណែនាំ និងដាក់ចម្លើយរបស់អ្នក។' }}</p>
              <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-xs font-semibold text-slate-500 dark:text-zinc-400">
                <span>👨‍🏫 {{ row.teacher || '-' }}</span>
                <span v-if="row.status_type === 'graded'">🏆 ពិន្ទុ៖ {{ row.score_points }}</span>
                <span v-else>🏆 {{ row.max_points || 100 }} ពិន្ទុ</span>
                <span>📎 Upload File / Link / Text</span>
                <span v-if="row.attachment_count">📄 ឯកសារណែនាំ {{ row.attachment_count }}</span>
              </div>
              <p v-if="row.status_type === 'graded' && row.feedback" class="mt-3 rounded-xl bg-emerald-50 px-3 py-2 text-sm text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-300">
                មតិគ្រូ៖ {{ row.feedback }}
              </p>

              <div class="mt-4 flex justify-end gap-2">
                <Link v-if="row.status_type === 'graded'" :href="`/student/assignments/${row.quiz_id || row.id}`" class="inline-flex h-10 items-center gap-2 rounded-xl bg-emerald-600 px-4 text-sm font-bold text-white hover:bg-emerald-500">
                  មើលពិន្ទុ និងមតិ <Eye :size="16" />
                </Link>
                <Link v-else-if="row.status_type === 'submitted' || row.status_type === 'returned'" :href="`/student/assignments/${row.quiz_id || row.id}`" class="inline-flex h-10 items-center gap-2 rounded-xl bg-sky-600 px-4 text-sm font-bold text-white hover:bg-sky-500">
                  {{ row.status_type === 'returned' ? 'មើល និងដាក់ឡើងវិញ' : 'មើលចម្លើយរបស់ខ្ញុំ' }} <Eye :size="16" />
                </Link>
                <Link v-else-if="row.status_type === 'draft'" :href="`/student/assignments/${row.quiz_id || row.id}`" class="inline-flex h-10 items-center gap-2 rounded-xl bg-slate-600 px-4 text-sm font-bold text-white hover:bg-slate-500">
                  បន្តកែសម្រួល <RotateCcw :size="16" />
                </Link>
                <Link v-else :href="`/student/assignments/${row.quiz_id || row.id}`" :class="row.status_type === 'overdue' ? 'bg-red-600 hover:bg-red-500' : 'bg-violet-600 hover:bg-violet-500'" class="inline-flex h-10 items-center gap-2 rounded-xl px-4 text-sm font-bold text-white">
                  {{ row.status_type === 'pending' ? 'ចាប់ផ្តើមធ្វើ' : row.status_type === 'overdue' ? 'ប្រគល់យឺត' : 'មើលលម្អិត' }} <span aria-hidden="true">→</span>
                </Link>
              </div>
            </article>
          </div>

          <aside class="space-y-4">
            <section class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-[#2d2f31] dark:bg-[#1e1f20]">
              <h3 class="font-extrabold text-slate-900 dark:text-white">ជិតផុតកំណត់</h3>
              <div class="mt-3 space-y-3">
                <Link v-for="item in (props.analytics.upcoming_deadlines || [])" :key="item.id" :href="`/student/assignments/${item.quiz_id || item.id}`" class="block border-b border-slate-100 pb-3 last:border-0 hover:text-violet-600 dark:border-zinc-800">
                  <p class="text-sm font-bold text-slate-800 dark:text-zinc-200">{{ item.title }}</p>
                  <p class="mt-1 text-xs text-red-600">{{ item.due_text }}</p>
                </Link>
                <p v-if="!(props.analytics.upcoming_deadlines || []).length" class="text-sm text-slate-400">គ្មានកិច្ចការនឹងផុតកំណត់</p>
              </div>
            </section>
            <section class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-[#2d2f31] dark:bg-[#1e1f20]">
              <h3 class="font-extrabold text-slate-900 dark:text-white">ពិន្ទុថ្មីៗ</h3>
              <div class="mt-3 space-y-3">
                <Link v-for="item in (props.analytics.recent_feedback || [])" :key="item.id" :href="`/student/assignments/${item.quiz_id || item.id}`" class="block border-b border-slate-100 pb-3 last:border-0 dark:border-zinc-800">
                  <div class="flex items-center justify-between gap-2">
                    <p class="text-sm font-bold text-slate-800 dark:text-zinc-200">{{ item.title }}</p>
                    <span class="text-sm font-extrabold text-emerald-600">{{ item.score }}/100</span>
                  </div>
                  <p v-if="item.feedback" class="mt-1 line-clamp-1 text-xs text-slate-500 dark:text-zinc-400">{{ item.feedback }}</p>
                  <p class="mt-1 text-xs font-bold text-violet-600">មើលលម្អិត →</p>
                </Link>
                <p v-if="!(props.analytics.recent_feedback || []).length" class="text-sm text-slate-400">មិនទាន់មានពិន្ទុថ្មី</p>
              </div>
            </section>
          </aside>
        </div>
      </div>
    </div>
  </StudentLayout>
</template>
