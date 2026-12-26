<script setup lang="ts">
import { computed, nextTick, onMounted, ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { ArrowLeft, ClipboardList, Download, ExternalLink, Eye, FileText, Pencil, Plus, Trash2, X } from 'lucide-vue-next'
import { i18n } from '@/Services/i18n'
import { area } from './area'
import { useAppToast } from '@/composables/useAppToast'
import FilePreview from '@/Components/Common/FilePreview.vue'
import { workLinks } from '@/Components/Common/workLinks'
import { formatMoment, toInputParts } from '@/composables/cambodiaTime'

interface Assignment {
  id: number
  title: string
  course_id: number
  course: string | null
  teacher: string | null
  module: string | null
  module_id: number | null
  status: string
  instructions: string | null
  closes: boolean
  brief: string | null
  due_at: string | null
  received: number
  waiting: number
  students: number
}
interface Submission {
  id: number
  student: string | null
  student_code: string | null
  state: 'waiting' | 'graded' | 'returned'
  answer: string | null
  message: string | null
  link_url: string | null
  file: { name: string; size: string | null; url: string | null } | null
  score: number | null
  feedback: string | null
  submitted_at: string | null
  graded_at: string | null
}

const props = defineProps<{ courses?: Array<any>; assignments?: Assignment[] }>()
const toast = useAppToast()
const isKm = computed(() => i18n.locale.value === 'km')
const t = (km: string, en: string) => (isKm.value ? km : en)
const when = (iso: string | null) => (iso ? formatMoment(iso, isKm.value) : t('មិនកំណត់', 'Not set'))

const list = computed(() => props.assignments ?? [])
const course = ref<number | ''>('')
const shown = computed(() => (course.value === '' ? list.value : list.value.filter(row => row.course_id === course.value)))
const waitingTotal = computed(() => list.value.reduce((sum, row) => sum + row.waiting, 0))

// ---- One assignment and the work handed in for it
const openId = ref<number | null>(null)
const current = computed(() => list.value.find(row => row.id === openId.value) ?? null)
const submissions = ref<Submission[]>([])
const state = ref<'loading' | 'ready' | 'failed'>('loading')
const drafts = ref<Record<number, { score: number | string; feedback: string; error: string; busy: '' | 'publish' | 'return' }>>({})
const viewing = ref<number | null>(null)
const heading = ref<HTMLElement | null>(null)

const keepInAddress = (id: number | null) => {
  const url = new URL(window.location.href)
  if (id) url.searchParams.set('assignment', String(id))
  else url.searchParams.delete('assignment')
  window.history.replaceState(window.history.state, '', url.toString())
}

const call = (url: string, options: RequestInit = {}) => fetch(url, {
  credentials: 'same-origin',
  ...options,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
    'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || '',
  },
})

const draftOf = (row: Submission) => ({ score: row.score ?? '', feedback: row.feedback ?? '', error: '', busy: '' as const })

const load = async (id: number) => {
  state.value = 'loading'
  viewing.value = null
  try {
    const response = await call(`${area()}/assignments/${id}/submissions`)
    if (!response.ok) throw new Error(String(response.status))
    const rows: Submission[] = (await response.json()).submissions
    if (openId.value !== id) return
    drafts.value = Object.fromEntries(rows.map(row => [row.id, draftOf(row)]))
    submissions.value = rows
    state.value = 'ready'
  } catch {
    if (openId.value === id) state.value = 'failed'
  }
}

const open = async (id: number) => {
  openId.value = id
  keepInAddress(id)
  void load(id)
  await nextTick()
  heading.value?.focus()
}
const close = () => {
  const id = openId.value
  openId.value = null
  keepInAddress(null)
  nextTick(() => document.querySelector<HTMLElement>(`[data-assignment="${id}"]`)?.focus())
}

onMounted(() => {
  const id = Number(new URLSearchParams(window.location.search).get('assignment'))
  if (list.value.some(row => row.id === id)) void open(id)
})

/** Publishes the score to the student, or sends the work back to be corrected. */
const save = async (row: Submission, action: 'publish' | 'return' = 'publish') => {
  const draft = drafts.value[row.id]
  const score = Number(draft.score)
  draft.error = ''
  if (action === 'return' && !draft.feedback.trim()) {
    draft.error = t('សូមសរសេរប្រាប់សិស្សថាត្រូវកែអ្វី', 'Write what the student should change')
    document.getElementById(`feedback-${row.id}`)?.focus()
    return
  }
  if (action === 'publish' && (draft.score === '' || Number.isNaN(score) || score < 0 || score > 100)) {
    draft.error = t('សូមបញ្ចូលពិន្ទុពី 0 ដល់ 100', 'Enter a score from 0 to 100')
    return
  }
  draft.busy = action
  try {
    const response = await call(`${area()}/submissions/${row.id}/grade`, {
      method: 'PATCH',
      body: JSON.stringify({ action, score: action === 'return' ? null : score, feedback: draft.feedback, submitted_at: row.submitted_at }),
    })
    if (response.status === 409) {
      toast.warn(t('សិស្សបានផ្ញើកិច្ចការថ្មី។ សូមពិនិត្យម្តងទៀត មុនដាក់ពិន្ទុ។', 'The student sent a new version. Check it before you grade.'))
      await load(openId.value!)
      return
    }
    if (!response.ok) throw new Error(String(response.status))
    const saved: Submission = (await response.json()).submission
    submissions.value = submissions.value.map(item => (item.id === saved.id ? saved : item))
    drafts.value[saved.id] = draftOf(saved)
    toast.success(action === 'return'
      ? t(`បានផ្ញើត្រឡប់ឲ្យ ${saved.student ?? 'សិស្ស'} កែ`, `Sent back to ${saved.student ?? 'the student'}`)
      : t(`បានផ្សាយពិន្ទុជូន ${saved.student ?? 'សិស្ស'}`, `Score published to ${saved.student ?? 'the student'}`))
    // The counts here and beside the menu.
    router.reload({ only: ['assignments', 'teacher_inbox'], async: true, showProgress: false })
  } catch {
    draft.error = t('រក្សាទុកមិនបាន។ សូមព្យាយាមម្តងទៀត។', 'Not saved. Please try again.')
  } finally {
    if (drafts.value[row.id]) drafts.value[row.id].busy = ''
  }
}

// ---- New assignment, or changes to one
const dialog = ref<HTMLDialogElement | null>(null)
const picker = ref<HTMLInputElement | null>(null)
const editId = ref<number | null>(null)
const edited = computed(() => list.value.find(row => row.id === editId.value) ?? null)
const blank = () => ({ course_id: '' as number | '', module_id: '' as number | '', title: '', due_date: '', due_time: '23:59', instructions: '', closes: false, remove_file: false, file: null as File | null })
const form = useForm(blank())
const modules = computed<any[]>(() => props.courses?.find(row => row.id === form.course_id)?.modules ?? [])
const briefName = computed(() => form.file?.name ?? (form.remove_file ? null : edited.value?.brief ?? null))
const openForm = (row?: Assignment) => {
  form.clearErrors()
  if (row || editId.value) Object.assign(form, blank())
  editId.value = row?.id ?? null
  if (row) {
    const due = row.due_at ? toInputParts(row.due_at) : { date: '', time: '23:59' }
    Object.assign(form, { course_id: row.course_id, module_id: row.module_id ?? '', title: row.title, due_date: due.date, due_time: due.time, instructions: row.instructions ?? '', closes: row.closes })
  }
  if (form.course_id === '') form.course_id = course.value || props.courses?.[0]?.id || ''
  dialog.value?.showModal()
}
const pickBrief = (event: Event) => {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = ''
  if (!file) return
  form.clearErrors('file')
  if (file.size > 10 * 1048576) form.setError('file', t('ឯកសារត្រូវតូចជាង 10 MB។', 'The file must be smaller than 10 MB.'))
  else form.file = file
}
const saveForm = () => form
  .transform(data => ({ ...data, module_id: data.module_id || null, closes: data.closes ? 1 : 0, remove_file: data.remove_file && !data.file ? 1 : 0 }))
  .post(editId.value ? `${area()}/assignments/${editId.value}` : `${area()}/courses/${form.course_id}/assignments`, {
    forceFormData: true,
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => {
      dialog.value?.close()
      Object.assign(form, blank())
      editId.value = null
    },
  })
const removing = ref(false)
const remove = (row: Assignment) => {
  if (!window.confirm(t(`លុបកិច្ចការ «${row.title}»?`, `Delete the assignment "${row.title}"?`))) return
  removing.value = true
  router.delete(`${area()}/assignments/${row.id}`, { preserveScroll: true, onSuccess: () => { if (!list.value.some(item => item.id === row.id)) close() }, onFinish: () => { removing.value = false } })
}

const field = 'w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500'
const label = 'block mb-1.5 text-sm font-semibold text-slate-800 dark:text-slate-200'
const card = 'rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900'
const primary = 'inline-flex items-center justify-center gap-2 h-11 px-5 rounded-full bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white text-sm font-semibold transition-colors cursor-pointer disabled:cursor-default'
const quiet = 'inline-flex items-center justify-center gap-2 h-11 px-4 rounded-full border border-slate-300 dark:border-slate-700 text-slate-800 dark:text-slate-100 text-sm font-semibold hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors cursor-pointer'
const stateText = computed(() => ({
  waiting: t('រង់ចាំដាក់ពិន្ទុ', 'To grade'),
  graded: t('បានដាក់ពិន្ទុ', 'Graded'),
  returned: t('បានផ្ញើត្រឡប់', 'Returned'),
}))
</script>

<template>
  <div>
    <!-- Work handed in for one assignment -->
    <section v-if="current" class="space-y-4" data-grading>
      <button type="button" :class="quiet" @click="close">
        <ArrowLeft class="w-4 h-4" aria-hidden="true" />{{ t('កិច្ចការទាំងអស់', 'All assignments') }}
      </button>

      <div :class="[card, 'p-5']">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <h2 ref="heading" tabindex="-1" class="min-w-0 flex-1 basis-60 text-lg font-bold leading-relaxed text-slate-900 dark:text-white focus:outline-none">{{ current.title }}</h2>
          <div class="flex gap-2">
            <button type="button" :class="quiet" data-edit @click="openForm(current)"><Pencil class="w-4 h-4" aria-hidden="true" />{{ t('កែ', 'Edit') }}</button>
            <button v-if="!current.received" type="button" :class="quiet" :disabled="removing" data-delete @click="remove(current)"><Trash2 class="w-4 h-4" aria-hidden="true" />{{ t('លុប', 'Delete') }}</button>
          </div>
        </div>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ [current.course, current.module].filter(Boolean).join(' · ') }}</p>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
          {{ t('ផុតកំណត់', 'Due') }}: {{ when(current.due_at) }}{{ current.closes ? t(' (បិទទទួលក្រោយម៉ោងនេះ)', ' (closes then)') : '' }} ·
          {{ t(`បានដាក់ ${current.received} ក្នុងសិស្ស ${current.students} នាក់`, `${current.received} of ${current.students} students handed in`) }}
        </p>
        <p v-if="current.instructions" class="mt-3 text-sm leading-relaxed whitespace-pre-line text-slate-800 dark:text-slate-200">{{ current.instructions }}</p>
        <a v-if="current.brief" :href="`${area()}/assignments/${current.id}/brief`" target="_blank" rel="noopener" :class="[quiet, 'mt-4 max-w-full']"><FileText class="w-4 h-4 shrink-0" aria-hidden="true" /><span class="truncate">{{ current.brief }}</span></a>
      </div>

      <p v-if="state === 'loading'" role="status" :class="[card, 'p-8 text-center text-sm text-slate-600 dark:text-slate-300']">{{ t('កំពុងផ្ទុកកិច្ចការសិស្ស…', 'Loading student work…') }}</p>
      <div v-else-if="state === 'failed'" role="alert" :class="[card, 'p-8 text-center']">
        <p class="text-sm text-slate-700 dark:text-slate-200">{{ t('ផ្ទុកកិច្ចការសិស្សមិនបាន', 'Student work could not be loaded') }}</p>
        <button type="button" :class="[quiet, 'mt-4']" @click="load(current.id)">{{ t('ព្យាយាមម្តងទៀត', 'Try again') }}</button>
      </div>
      <p v-else-if="!submissions.length" :class="[card, 'p-8 text-center text-sm text-slate-600 dark:text-slate-300']">{{ t('មិនទាន់មានសិស្សដាក់កិច្ចការនេះទេ', 'No student has handed in this assignment yet') }}</p>

      <ul v-else class="space-y-4">
        <li v-for="row in submissions" :key="row.id" :class="[card, 'p-5']" :data-submission="row.id">
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
              <h3 class="text-base font-semibold text-slate-900 dark:text-white">{{ row.student ?? t('សិស្ស', 'Student') }}</h3>
              <p class="mt-0.5 text-sm text-slate-600 dark:text-slate-300">
                <template v-if="row.student_code">{{ row.student_code }} · </template>{{ t('បានដាក់', 'Handed in') }}: {{ when(row.submitted_at) }}
                <span v-if="current.due_at && row.submitted_at && new Date(row.submitted_at) > new Date(current.due_at)" class="font-semibold text-rose-700 dark:text-rose-300"> · {{ t('យឺត', 'Late') }}</span>
              </p>
            </div>
            <span :class="['shrink-0 rounded-full px-3 py-1 text-xs font-semibold', row.state === 'waiting' ? 'bg-amber-100 text-amber-900 dark:bg-amber-400/15 dark:text-amber-200' : row.state === 'graded' ? 'bg-emerald-100 text-emerald-900 dark:bg-emerald-400/15 dark:text-emerald-200' : 'bg-slate-100 text-slate-800 dark:bg-slate-800 dark:text-slate-200']">{{ stateText[row.state] }}</span>
          </div>

          <p v-if="row.answer" class="mt-4 rounded-xl bg-slate-50 dark:bg-slate-950 p-4 text-sm leading-relaxed whitespace-pre-line break-words max-h-80 overflow-y-auto text-slate-800 dark:text-slate-200">{{ row.answer }}</p>
          <p v-if="row.message" class="mt-3 text-sm break-words text-slate-700 dark:text-slate-300"><span class="font-semibold">{{ t('សារជូនគ្រូ', 'Message to teacher') }}:</span> {{ row.message }}</p>
          <div v-if="row.file || row.link_url" class="mt-3 flex flex-wrap items-center gap-2">
            <template v-if="row.file?.url">
              <button type="button" :class="[quiet, 'max-w-full']" :aria-expanded="viewing === row.id" data-view @click="viewing = viewing === row.id ? null : row.id"><Eye class="w-4 h-4 shrink-0" aria-hidden="true" /><span class="truncate">{{ row.file.name }}</span><span v-if="row.file.size" class="shrink-0 font-normal">{{ row.file.size }}</span></button>
              <a :href="`${row.file.url}?download=1`" :class="quiet" :aria-label="t(`ទាញយក ${row.file.name}`, `Download ${row.file.name}`)" data-file><Download class="w-4 h-4 shrink-0" aria-hidden="true" /></a>
            </template>
            <p v-else-if="row.file" class="text-sm text-rose-700 dark:text-rose-300">{{ t(`ឯកសារ ${row.file.name} លែងមាននៅលើប្រព័ន្ធ។ សូមឲ្យសិស្សផ្ញើម្តងទៀត។`, `The file ${row.file.name} is no longer on the system. Ask the student to send it again.`) }}</p>
            <template v-for="(link, i) in workLinks(row.link_url)" :key="i">
              <a v-if="link.url" :href="link.url" target="_blank" rel="noopener noreferrer" :class="[quiet, 'max-w-full']"><ExternalLink class="w-4 h-4 shrink-0" aria-hidden="true" /><span class="truncate">{{ link.text }}</span></a>
              <p v-else class="w-full break-words text-sm leading-relaxed text-slate-800 dark:text-slate-200">{{ link.text }}</p>
            </template>
          </div>
          <FilePreview v-if="viewing === row.id && row.file?.url" class="mt-3 text-slate-800 dark:text-slate-200" :name="row.file.name" :url="row.file.url" />
          <p v-if="!row.answer && !row.message && !row.file && !row.link_url" class="mt-4 text-sm text-slate-600 dark:text-slate-300">{{ t('សិស្សមិនបានភ្ជាប់ចម្លើយ ឬឯកសារទេ', 'The student attached no answer or file') }}</p>

          <p v-if="row.state === 'returned'" class="mt-5 border-t border-slate-200 dark:border-slate-800 pt-4 text-sm leading-relaxed text-slate-700 dark:text-slate-300"><span class="font-semibold">{{ t('អ្នកបានផ្ញើត្រឡប់ឲ្យកែ៖', 'You sent this back:') }}</span> <span class="whitespace-pre-line break-words">{{ row.feedback }}</span></p>
          <form v-else class="mt-5 space-y-4 border-t border-slate-200 dark:border-slate-800 pt-4" novalidate @submit.prevent="save(row)">
            <div class="grid gap-4 sm:grid-cols-[8rem_minmax(0,1fr)]">
              <div>
                <label :for="`score-${row.id}`" :class="label">{{ t('ពិន្ទុ (0–100)', 'Score (0–100)') }}</label>
                <input :id="`score-${row.id}`" v-model="drafts[row.id].score" type="number" inputmode="decimal" min="0" max="100" step="any" :aria-invalid="!!drafts[row.id].error" :aria-describedby="drafts[row.id].error ? `error-${row.id}` : undefined" :class="field" />
              </div>
              <div>
                <label :for="`feedback-${row.id}`" :class="label">{{ t('មតិយោបល់ជូនសិស្ស', 'Comment for the student') }}</label>
                <textarea :id="`feedback-${row.id}`" v-model="drafts[row.id].feedback" rows="3" maxlength="5000" :class="[field, 'block leading-relaxed']"></textarea>
              </div>
            </div>
            <p v-if="drafts[row.id].error" :id="`error-${row.id}`" role="alert" class="text-sm text-rose-700 dark:text-rose-300">{{ drafts[row.id].error }}</p>
            <div class="flex flex-wrap items-center gap-2">
              <button type="submit" :disabled="!!drafts[row.id].busy" :class="primary" data-publish>{{ drafts[row.id].busy === 'publish' ? t('កំពុងផ្សាយ…', 'Publishing…') : row.state === 'graded' ? t('ផ្សាយពិន្ទុដែលបានកែ', 'Publish new score') : t('ផ្សាយពិន្ទុ', 'Publish score') }}</button>
              <button type="button" :disabled="!!drafts[row.id].busy" :class="quiet" data-return @click="save(row, 'return')">{{ drafts[row.id].busy === 'return' ? t('កំពុងផ្ញើ…', 'Sending…') : t('ផ្ញើត្រឡប់ឲ្យកែ', 'Return for changes') }}</button>
              <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ t('សិស្សឃើញពិន្ទុ និងមតិយោបល់ភ្លាមៗ។', 'The student sees the score and comment at once.') }}</p>
            </div>
          </form>
        </li>
      </ul>
    </section>

    <!-- All assignments -->
    <section v-else class="space-y-4" data-assignments>
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="text-lg font-bold text-slate-900 dark:text-white">{{ t('កិច្ចការ និងដាក់ពិន្ទុ', 'Assignments & Grading') }}</h2>
          <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ t(`កិច្ចការ ${list.length} · រង់ចាំដាក់ពិន្ទុ ${waitingTotal}`, `${list.length} assignments · ${waitingTotal} to grade`) }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <select v-if="(courses?.length ?? 0) > 1" v-model="course" :aria-label="t('ជ្រើសវគ្គសិក្សា', 'Choose a course')" :class="[field, '!w-auto max-w-64']">
            <option value="">{{ t('វគ្គសិក្សាទាំងអស់', 'All courses') }}</option>
            <option v-for="row in courses" :key="row.id" :value="row.id">{{ row.title }}</option>
          </select>
          <button v-if="courses?.length" type="button" :class="primary" data-new @click="openForm()"><Plus class="w-4 h-4" aria-hidden="true" />{{ t('បង្កើតកិច្ចការ', 'New assignment') }}</button>
        </div>
      </div>

      <ul v-if="shown.length" class="grid gap-4 md:grid-cols-2">
        <li v-for="row in shown" :key="row.id" :class="[card, 'flex flex-col p-5']">
          <div class="flex items-start justify-between gap-3">
            <h3 class="min-w-0 text-base font-semibold text-slate-900 dark:text-white">{{ row.title }}</h3>
            <span v-if="row.waiting" class="shrink-0 rounded-full bg-amber-100 dark:bg-amber-400/15 px-3 py-1 text-xs font-semibold text-amber-900 dark:text-amber-200">{{ t(`រង់ចាំ ${row.waiting}`, `${row.waiting} to grade`) }}</span>
          </div>
          <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ [row.course, row.module, row.teacher].filter(Boolean).join(' · ') }}</p>
          <p v-if="row.status !== 'published'" class="mt-1 text-sm font-semibold text-slate-700 dark:text-slate-200">{{ row.status === 'draft' ? t('ព្រាង សិស្សមិនទាន់ឃើញ', 'Draft, hidden from students') : t('បានបិទ', 'Closed') }}</p>
          <dl class="mt-4 mb-5 grid grid-cols-2 gap-3 text-sm">
            <div><dt class="text-slate-600 dark:text-slate-400">{{ t('ផុតកំណត់', 'Due') }}</dt><dd class="mt-0.5 font-semibold text-slate-900 dark:text-white">{{ when(row.due_at) }}</dd></div>
            <div><dt class="text-slate-600 dark:text-slate-400">{{ t('បានដាក់', 'Handed in') }}</dt><dd class="mt-0.5 font-semibold text-slate-900 dark:text-white">{{ t(`${row.received} / ${row.students} នាក់`, `${row.received} / ${row.students} students`) }}</dd></div>
          </dl>
          <button type="button" :data-assignment="row.id" :class="[row.waiting ? primary : quiet, 'mt-auto self-start']" @click="open(row.id)">{{ row.waiting ? t('ដាក់ពិន្ទុ', 'Grade work') : t('មើលកិច្ចការសិស្ស', 'View student work') }}</button>
        </li>
      </ul>
      <div v-else :class="[card, 'px-6 py-14 text-center']">
        <ClipboardList class="w-10 h-10 mx-auto text-slate-400 dark:text-slate-500" aria-hidden="true" />
        <p class="mt-4 text-sm text-slate-600 dark:text-slate-300">{{ courses?.length ? t('មិនទាន់មានកិច្ចការទេ', 'No assignments yet') : t('សូមបង្កើតវគ្គសិក្សាជាមុនសិន', 'Create a course first') }}</p>
      </div>
    </section>

    <!-- New assignment -->
    <dialog ref="dialog" aria-labelledby="new-assignment" class="m-auto w-[calc(100%-2rem)] max-w-lg max-h-[90dvh] overflow-y-auto rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-0 text-slate-900 dark:text-white backdrop:bg-slate-950/70">
      <form class="space-y-4 p-5 sm:p-6" data-form @submit.prevent="saveForm">
        <div class="flex items-center justify-between gap-3">
          <h2 id="new-assignment" class="text-lg font-bold">{{ editId ? t('កែកិច្ចការ', 'Edit assignment') : t('បង្កើតកិច្ចការ', 'New assignment') }}</h2>
          <button type="button" class="grid place-items-center w-11 h-11 -mr-2 rounded-full hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer" :aria-label="t('បិទ', 'Close')" @click="dialog?.close()"><X class="w-5 h-5" aria-hidden="true" /></button>
        </div>
        <div>
          <label for="a-title" :class="label">{{ t('ចំណងជើង', 'Title') }}</label>
          <input id="a-title" v-model="form.title" autofocus required maxlength="255" :class="field" />
          <p v-if="form.errors.title" role="alert" class="mt-1 text-sm text-rose-700 dark:text-rose-300">{{ form.errors.title }}</p>
        </div>
        <div v-if="!editId">
          <label for="a-course" :class="label">{{ t('វគ្គសិក្សា', 'Course') }}</label>
          <select id="a-course" v-model="form.course_id" required :class="field" @change="form.module_id = ''">
            <option v-for="row in courses" :key="row.id" :value="row.id">{{ row.title }}</option>
          </select>
        </div>
        <div v-if="modules.length">
          <label for="a-module" :class="label">{{ t('ម៉ូឌុល (មិនបង្ខំ)', 'Module (optional)') }}</label>
          <select id="a-module" v-model="form.module_id" :class="field">
            <option value="">{{ t('គ្មាន', 'None') }}</option>
            <option v-for="row in modules" :key="row.id" :value="row.id">{{ row.title }}</option>
          </select>
          <p v-if="form.errors.module_id" role="alert" class="mt-1 text-sm text-rose-700 dark:text-rose-300">{{ form.errors.module_id }}</p>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label for="a-date" :class="label">{{ t('ថ្ងៃផុតកំណត់', 'Due date') }}</label>
            <input id="a-date" v-model="form.due_date" type="date" required :class="field" />
          </div>
          <div>
            <label for="a-time" :class="label">{{ t('ម៉ោង', 'Time') }}</label>
            <input id="a-time" v-model="form.due_time" type="time" required :class="field" />
          </div>
          <p v-if="form.errors.due_date || form.errors.due_time" role="alert" class="col-span-2 text-sm text-rose-700 dark:text-rose-300">{{ form.errors.due_date || form.errors.due_time }}</p>
        </div>
        <div>
          <label for="a-text" :class="label">{{ t('លក្ខខណ្ឌ និងសេចក្ដីណែនាំ', 'Instructions') }}</label>
          <textarea id="a-text" v-model="form.instructions" rows="5" maxlength="5000" :class="[field, 'leading-relaxed']"></textarea>
        </div>
        <div>
          <p :class="label">{{ t('ឯកសារណែនាំ (មិនបង្ខំ)', 'Instruction file (optional)') }}</p>
          <div class="flex items-center gap-2">
            <button type="button" :class="[quiet, 'min-w-0']" @click="picker?.click()"><FileText class="w-4 h-4 shrink-0" aria-hidden="true" /><span class="truncate">{{ briefName ?? t('ជ្រើសឯកសារ', 'Choose a file') }}</span></button>
            <button v-if="briefName" type="button" class="grid place-items-center w-11 h-11 shrink-0 rounded-full hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer" :aria-label="t('ដកឯកសារចេញ', 'Remove the file')" @click="form.file ? (form.file = null) : (form.remove_file = true)"><X class="w-4 h-4" aria-hidden="true" /></button>
          </div>
          <input ref="picker" type="file" class="hidden" data-brief :aria-label="t('ឯកសារណែនាំ', 'Instruction file')" @change="pickBrief" />
          <p v-if="form.errors.file" role="alert" class="mt-1 text-sm text-rose-700 dark:text-rose-300">{{ form.errors.file }}</p>
        </div>
        <label class="flex items-start gap-3 text-sm leading-relaxed text-slate-800 dark:text-slate-200"><input v-model="form.closes" type="checkbox" name="closes" class="mt-1 h-4 w-4 accent-blue-600" />{{ t('បិទទទួលពេលហួសកំណត់។ បើមិនធីក សិស្សនៅប្រគល់បាន តែកត់ថាយឺត។', 'Close when the due date passes. Otherwise late work is accepted and marked late.') }}</label>
        <div class="flex justify-end gap-2 pt-1">
          <button type="button" :class="quiet" @click="dialog?.close()">{{ t('បោះបង់', 'Cancel') }}</button>
          <button type="submit" :disabled="form.processing" :class="primary">{{ form.processing ? t('កំពុងរក្សាទុក…', 'Saving…') : editId ? t('រក្សាទុក', 'Save') : t('បង្កើត', 'Create') }}</button>
        </div>
      </form>
    </dialog>
  </div>
</template>
