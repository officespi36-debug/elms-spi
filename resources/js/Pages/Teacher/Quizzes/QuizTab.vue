<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue'
import { router, useForm, usePage } from '@inertiajs/vue3'
import { ArrowLeft, Copy, Eye, EyeOff, ListChecks, Pencil, Plus, Send, Trash2, X } from 'lucide-vue-next'
import { i18n } from '@/Services/i18n'
import { area, assessment } from './area'
import { formatMoment, toInputParts } from '@/composables/cambodiaTime'
import QuestionEditor from './QuestionEditor.vue'
import ResultsPanel from './ResultsPanel.vue'
import { card, dialogBox, field, label, primary, quiet, round, soft, wrong, type TeacherQuiz } from './styles'

const props = defineProps<{ courses: Array<{ id: number; title: string; modules: Array<{ id: number; title: string }> }>; quizzes: TeacherQuiz[] }>()
const km = computed(() => i18n.locale.value === 'km')
const t = (k: string, e: string) => (km.value ? k : e)
const page = usePage()
const query = computed(() => new URLSearchParams(page.url.split('?')[1] ?? ''))

// ---- List
const types = computed(() => [
  { key: 'practice', label: t('លំហាត់អនុវត្ត', 'Practice'), note: t('ធ្វើពេលរៀន ដើម្បីហាត់', 'To train while learning') },
  { key: 'pre_test', label: t('តេស្តមុនរៀន', 'Pre-test'), note: t('វាស់កម្រិតមុនចាប់ផ្ដើម', 'Checks the level before the start') },
  { key: 'post_test', label: t('ប្រឡង', 'Exam'), note: t('ប្រឡងក្រោយរៀនចប់', 'After the lessons are done') },
])
const typeName = (key: string) => types.value.find(row => row.key === key)?.label
const type = ref(query.value.get('type') ?? '')
const course = ref<number | ''>(Number(query.value.get('course')) || '')
const search = ref('')
const matching = computed(() => {
  const text = search.value.trim().toLowerCase()
  return props.quizzes.filter(row => (!type.value || row.type === type.value) && (course.value === '' || row.course_id === course.value)
    && (!text || [row.title, row.course, row.teacher].join(' ').toLowerCase().includes(text)))
})
const PAGE = 24
const limit = ref(PAGE)
watch([type, course, search], () => { limit.value = PAGE })
const shown = computed(() => matching.value.slice(0, limit.value))
const tries = (row: TeacherQuiz) => (row.max_attempts ? t(`${row.max_attempts} ដង`, `${row.max_attempts} ${row.max_attempts === 1 ? 'try' : 'tries'}`) : t('មិនកំណត់ចំនួនដង', 'Any number of tries'))
const statusText = (row: TeacherQuiz) => (row.status === 'published' ? t('បានផ្សាយ', 'Published') : row.status === 'closed' ? t('បានបិទ', 'Closed') : t('ព្រាង', 'Draft'))
const statusLook = (row: TeacherQuiz) => (row.status === 'published' ? 'bg-emerald-100 text-emerald-900 dark:bg-emerald-400/15 dark:text-emerald-200' : 'bg-slate-100 text-slate-800 dark:bg-slate-800 dark:text-slate-200')

// ---- One quiz
const current = computed(() => props.quizzes.find(row => row.id === Number(query.value.get('quiz'))) ?? null)
const view = ref<'questions' | 'results'>(query.value.get('view') === 'results' ? 'results' : 'questions')
const heading = ref<HTMLElement | null>(null)
const open = (row: TeacherQuiz, to: 'questions' | 'results') => {
  view.value = to
  router.visit(assessment(`tab=quizzes&quiz=${row.id}`), { only: ['quizzes'], preserveState: true })
}
const close = () => router.visit(assessment('tab=quizzes'), { only: ['quizzes'], preserveState: true })
watch(() => current.value?.id, id => { if (id) nextTick(() => heading.value?.focus()); else view.value = 'questions' })
const refresh = () => router.reload({ only: ['quizzes', 'teacher_inbox'], async: true, showProgress: false } as any)

const busy = ref(false)
const send = (method: 'post' | 'patch' | 'delete', url: string, data: any = {}) => {
  busy.value = true
  router.visit(url, { method, data, preserveScroll: true, preserveState: true, onFinish: () => { busy.value = false } })
}
const publish = (row: TeacherQuiz) => {
  if (row.status === 'published' && row.working && !window.confirm(t(`មានសិស្ស ${row.working} នាក់កំពុងធ្វើ។ ពួកគេនៅតែអាចផ្ញើចម្លើយបាន។ លាក់ពីសិស្សផ្សេង?`, `${row.working} students are taking it now and can still finish. Hide it from the others?`))) return
  send('patch', `${area()}/quizzes/${row.id}/status`, { status: row.status === 'published' ? 'draft' : 'published' })
}
const remove = (row: TeacherQuiz) => {
  if (window.confirm(t(`លុប «${row.title}» និងសំណួរទាំងអស់ក្នុងនោះ?`, `Delete "${row.title}" and all its questions?`))) send('delete', `${area()}/quizzes/${row.id}`)
}

// ---- New quiz, or the settings of one
const dialog = ref<HTMLDialogElement | null>(null)
const editId = ref<number | null>(null)
const blank = () => ({ course_id: '' as number | '', module_id: '' as number | '', title: '', type: 'practice', timed: true, time_limit_minutes: 20 as number | '', passing_score: 50 as number | '', limited: true, max_attempts: 3 as number | '', opens: false, open_date: '', open_time: '08:00', closes: false, due_date: '', due_time: '23:59', hold_results: false })
const form = useForm(blank())
const modules = computed(() => props.courses.find(row => row.id === form.course_id)?.modules ?? [])
const openForm = (row?: TeacherQuiz) => {
  form.clearErrors()
  Object.assign(form, blank())
  editId.value = row?.id ?? null
  if (row) {
    const start = row.opens_at ? toInputParts(row.opens_at) : { date: '', time: '08:00' }
    const due = row.due_at ? toInputParts(row.due_at) : { date: '', time: '23:59' }
    Object.assign(form, {
      course_id: row.course_id, module_id: row.module_id ?? '', title: row.title, type: row.type, timed: !!row.minutes, time_limit_minutes: row.minutes ?? 20,
      passing_score: row.passing_score, limited: !!row.max_attempts, max_attempts: row.max_attempts || 3, closes: !!row.due_at, due_date: due.date, due_time: due.time,
      opens: !!row.opens_at, open_date: start.date, open_time: start.time, hold_results: row.hold_results,
    })
  } else form.course_id = course.value || props.courses[0]?.id || ''
  dialog.value?.showModal()
}
const saveForm = () => {
  const done = { preserveScroll: true, preserveState: true, onSuccess: () => dialog.value?.close() }
  form.transform(data => ({
    title: data.title, type: data.type, module_id: data.module_id || null, passing_score: data.passing_score,
    time_limit_minutes: data.timed ? data.time_limit_minutes : null, max_attempts: data.limited ? data.max_attempts : null,
    due_date: data.closes ? data.due_date : null, due_time: data.closes ? data.due_time : null,
    open_date: data.opens ? data.open_date : null, open_time: data.opens ? data.open_time : null, hold_results: data.hold_results,
  }))
  if (editId.value) form.put(`${area()}/quizzes/${editId.value}`, done)
  else form.post(`${area()}/courses/${form.course_id}/quizzes`, done)
}
// For an exam the results usually wait until everybody has taken it.
const pickType = () => { if (!editId.value) form.hold_results = form.type === 'post_test' }
const keeps = (row: TeacherQuiz) => row.hold_results && !row.results_at
const publishResults = (row: TeacherQuiz) => {
  const later = row.waiting ? t(` ចម្លើយ ${row.waiting} ដែលមិនទាន់ពិនិត្យ នឹងផ្សាយពេលអ្នកដាក់ពិន្ទុរួច។`, ` The ${row.waiting} not marked yet go out when you mark them.`) : ''
  if (window.confirm(t(`ផ្សាយលទ្ធផល ${row.held} ជូនសិស្ស? ដកវិញមិនបានទេ។`, `Publish ${row.held} results to students? This cannot be undone.`) + later)) send('post', `${area()}/quizzes/${row.id}/publish-results`)
}
const facts = (row: TeacherQuiz) => [
  t(`${row.questions} សំណួរ`, `${row.questions} questions`),
  row.minutes ? t(`${row.minutes} នាទី`, `${row.minutes} minutes`) : t('មិនកំណត់ពេល', 'No time limit'),
  t(`ជាប់ ${row.passing_score}%`, `Pass mark ${row.passing_score}%`),
  tries(row),
].join(' · ')
</script>

<template>
  <div>
    <section v-if="current" class="space-y-4" data-quiz-page>
      <button type="button" :class="quiet" @click="close"><ArrowLeft class="w-4 h-4" aria-hidden="true" />{{ t('កម្រងសំណួរទាំងអស់', 'All quizzes') }}</button>

      <div :class="[card, 'p-5']">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div class="min-w-0 flex-1 basis-72">
            <span :class="['inline-block rounded-full px-3 py-1 text-xs font-semibold', statusLook(current)]" data-status>{{ statusText(current) }}</span>
            <h2 ref="heading" tabindex="-1" class="mt-2 text-lg font-bold leading-relaxed text-slate-900 dark:text-white focus:outline-none">{{ current.title }}</h2>
            <p :class="soft">{{ [typeName(current.type), current.course, current.module, current.teacher].filter(Boolean).join(' · ') }}</p>
            <p :class="soft">{{ facts(current) }}</p>
            <p v-if="current.opens_at" :class="soft" data-opens>{{ new Date(current.opens_at) > new Date() ? t('បើកនៅ', 'Opens') : t('បានបើកនៅ', 'Opened') }} {{ formatMoment(current.opens_at, km) }}</p>
            <p v-if="current.due_at" :class="soft">{{ t('បិទនៅ', 'Closes') }} {{ formatMoment(current.due_at, km) }}</p>
          </div>
          <button type="button" :disabled="busy || (!current.questions && current.status !== 'published')" :class="current.status === 'published' ? quiet : primary" data-publish-quiz @click="publish(current)">
            <component :is="current.status === 'published' ? EyeOff : Eye" class="w-4 h-4" aria-hidden="true" />{{ current.status === 'published' ? t('លាក់ពីសិស្ស', 'Hide from students') : t('ផ្សាយឲ្យសិស្ស', 'Publish to students') }}
          </button>
        </div>
        <p v-if="current.status !== 'published'" :class="[soft, 'mt-3']">{{ current.questions ? t('សិស្សមិនទាន់ឃើញទេ។ ចុច «ផ្សាយឲ្យសិស្ស» ពេលរួចរាល់។', 'Students cannot see it yet. Publish it when it is ready.') : t('បន្ថែមសំណួរយ៉ាងតិចមួយ រួចផ្សាយឲ្យសិស្ស។', 'Add at least one question, then publish it.') }}</p>
        <div class="mt-4 flex flex-wrap gap-2">
          <button type="button" :class="quiet" data-edit-quiz @click="openForm(current)"><Pencil class="w-4 h-4" aria-hidden="true" />{{ t('កែការកំណត់', 'Edit settings') }}</button>
          <button type="button" :disabled="busy" :class="quiet" data-copy-quiz @click="send('post', `${area()}/quizzes/${current.id}/copy`)"><Copy class="w-4 h-4" aria-hidden="true" />{{ t('ចម្លង', 'Make a copy') }}</button>
          <button v-if="!current.took && !current.working" type="button" :disabled="busy" :class="quiet" data-delete-quiz @click="remove(current)"><Trash2 class="w-4 h-4" aria-hidden="true" />{{ t('លុប', 'Delete') }}</button>
        </div>
      </div>

      <div v-if="keeps(current) && (current.took || current.status === 'published')" :class="[card, 'flex flex-wrap items-center justify-between gap-4 p-5']" data-held>
        <div class="min-w-0 flex-1 basis-72">
          <h3 class="text-base font-semibold text-slate-900 dark:text-white">{{ t('លទ្ធផលមិនទាន់ផ្សាយ', 'Results are not published') }}</h3>
          <p :class="[soft, 'mt-0.5']">{{ current.took ? t(`រួចរាល់ ${current.held} · មិនទាន់ពិនិត្យ ${current.waiting} · កំពុងធ្វើ ${current.working}`, `${current.held} ready · ${current.waiting} to mark · ${current.working} working now`) : t('សិស្សនឹងឃើញពិន្ទុ ពេលអ្នកផ្សាយនៅទីនេះ។', 'Students see their scores when you publish them here.') }}</p>
        </div>
        <button v-if="current.took" type="button" :disabled="busy || !current.held" :class="primary" data-publish-results @click="publishResults(current)"><Send class="w-4 h-4" aria-hidden="true" />{{ t('ផ្សាយលទ្ធផល', 'Publish results') }}</button>
      </div>

      <div role="tablist" class="flex gap-6 border-b border-slate-200 dark:border-slate-800">
        <button v-for="row in ([['questions', t('សំណួរ', 'Questions'), current.questions], ['results', t('លទ្ធផលសិស្ស', 'Results'), current.took]] as const)" :key="row[0]" type="button" role="tab" :aria-selected="view === row[0]" :data-view-tab="row[0]"
          :class="['-mb-px h-12 border-b-2 text-sm font-semibold cursor-pointer', view === row[0] ? 'border-blue-600 text-blue-700 dark:border-blue-400 dark:text-blue-300' : 'border-transparent text-slate-600 dark:text-slate-300']" @click="view = row[0]">
          {{ row[1] }} {{ row[2] }}<span v-if="row[0] === 'results' && current.waiting" class="ml-2 rounded-full bg-amber-100 dark:bg-amber-400/15 px-2.5 py-1 text-xs text-amber-900 dark:text-amber-200">{{ t(`រង់ចាំពិនិត្យ ${current.waiting}`, `${current.waiting} to mark`) }}</span>
        </button>
      </div>
      <QuestionEditor v-if="view === 'questions'" :key="current.id" :quiz="current" :quizzes="quizzes" @changed="refresh" />
      <ResultsPanel v-else :key="`r${current.id}`" :quizzes="quizzes" :quiz-id="current.id" @changed="refresh" />
    </section>

    <section v-else class="space-y-4" data-quizzes>
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="text-lg font-bold text-slate-900 dark:text-white">{{ t('កម្រងសំណួរ និងការប្រឡង', 'Quizzes & Exams') }}</h2>
          <p :class="['mt-1', soft]">{{ t(`សរុប ${quizzes.length} · រង់ចាំពិនិត្យ ${quizzes.reduce((n, row) => n + row.waiting, 0)}`, `${quizzes.length} in all · ${quizzes.reduce((n, row) => n + row.waiting, 0)} to mark`) }}</p>
        </div>
        <button v-if="courses.length" type="button" :class="primary" data-new-quiz @click="openForm()"><Plus class="w-4 h-4" aria-hidden="true" />{{ t('បង្កើតថ្មី', 'New quiz') }}</button>
      </div>
      <div v-if="quizzes.length" class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
        <input v-if="quizzes.length > 6" v-model="search" type="search" :aria-label="t('ស្វែងរក', 'Search')" :placeholder="t('ស្វែងរក', 'Search')" :class="[field, 'col-span-2 sm:!w-64']" data-search />
        <select v-model="type" :aria-label="t('ប្រភេទ', 'Type')" :class="[field, courses.length > 1 ? 'sm:!w-auto' : 'col-span-2 sm:!w-auto']"><option value="">{{ t('គ្រប់ប្រភេទ', 'All types') }}</option><option v-for="row in types" :key="row.key" :value="row.key">{{ row.label }}</option></select>
        <select v-if="courses.length > 1" v-model="course" :aria-label="t('វគ្គសិក្សា', 'Course')" :class="[field, 'min-w-0 sm:!w-auto sm:max-w-64']"><option value="">{{ t('វគ្គសិក្សាទាំងអស់', 'All courses') }}</option><option v-for="row in courses" :key="row.id" :value="row.id">{{ row.title }}</option></select>
      </div>

      <ul v-if="shown.length" class="grid gap-4 md:grid-cols-2">
        <li v-for="row in shown" :key="row.id" :class="[card, 'flex flex-col p-5']" :data-quiz="row.id">
          <div class="flex items-start justify-between gap-3">
            <h3 class="min-w-0 text-base font-semibold leading-relaxed text-slate-900 dark:text-white">{{ row.title }}</h3>
            <span :class="['shrink-0 rounded-full px-3 py-1 text-xs font-semibold', statusLook(row)]">{{ statusText(row) }}</span>
          </div>
          <p :class="soft">{{ [typeName(row.type), row.course, row.teacher].filter(Boolean).join(' · ') }}</p>
          <p :class="soft">{{ facts(row) }}</p>
          <p v-if="row.opens_at && new Date(row.opens_at) > new Date()" :class="soft">{{ t('បើកនៅ', 'Opens') }} {{ formatMoment(row.opens_at, km) }}</p>
          <p v-if="row.held" class="text-sm font-semibold leading-relaxed text-amber-800 dark:text-amber-200">{{ t(`លទ្ធផល ${row.held} រង់ចាំផ្សាយ`, `${row.held} results to publish`) }}</p>
          <dl class="mt-4 mb-5 grid grid-cols-3 gap-3 text-sm">
            <div><dt class="text-slate-600 dark:text-slate-400">{{ t('បានធ្វើ', 'Taken by') }}</dt><dd class="mt-0.5 font-semibold text-slate-900 dark:text-white">{{ row.took }} / {{ row.students }}</dd></div>
            <div><dt class="text-slate-600 dark:text-slate-400">{{ t('ជាប់', 'Passed') }}</dt><dd class="mt-0.5 font-semibold text-slate-900 dark:text-white">{{ row.passed }}</dd></div>
            <div><dt class="text-slate-600 dark:text-slate-400">{{ t('មធ្យម', 'Average') }}</dt><dd class="mt-0.5 font-semibold text-slate-900 dark:text-white">{{ row.average === null ? '–' : `${row.average}%` }}</dd></div>
          </dl>
          <div class="mt-auto flex flex-wrap gap-2">
            <button v-if="row.waiting" type="button" :class="primary" @click="open(row, 'results')">{{ t(`ពិនិត្យចម្លើយ ${row.waiting}`, `Mark ${row.waiting} answers`) }}</button>
            <button type="button" :class="quiet" data-open-quiz @click="open(row, 'questions')">{{ row.questions ? t('សំណួរ និងការកំណត់', 'Questions and settings') : t('បន្ថែមសំណួរ', 'Add questions') }}</button>
            <button v-if="row.took && !row.waiting" type="button" :class="quiet" @click="open(row, 'results')">{{ t('លទ្ធផល', 'Results') }}</button>
          </div>
        </li>
      </ul>
      <div v-else :class="[card, 'px-6 py-14 text-center']">
        <ListChecks class="w-10 h-10 mx-auto text-slate-400 dark:text-slate-500" aria-hidden="true" />
        <p :class="['mt-4', soft]">{{ !courses.length ? t('សូមបង្កើតវគ្គសិក្សាជាមុនសិន', 'Create a course first') : quizzes.length ? t('គ្មានកម្រងសំណួរត្រូវនឹងតម្រងនេះទេ', 'No quizzes match this filter') : t('មិនទាន់មានកម្រងសំណួរទេ។ ចុច «បង្កើតថ្មី» ដើម្បីចាប់ផ្ដើម។', 'No quizzes yet. Press "New quiz" to start.') }}</p>
      </div>
      <button v-if="matching.length > limit" type="button" :class="quiet" @click="limit += PAGE">{{ t(`បង្ហាញបន្ថែម (${matching.length - limit})`, `Show more (${matching.length - limit})`) }}</button>
    </section>

    <dialog ref="dialog" aria-labelledby="quiz-form-title" :class="[dialogBox, 'max-w-lg']">
      <form class="space-y-4 p-5 sm:p-6" data-quiz-form @submit.prevent="saveForm">
        <div class="flex items-center justify-between gap-3">
          <h2 id="quiz-form-title" class="text-lg font-bold">{{ editId ? t('កែការកំណត់', 'Edit settings') : t('បង្កើតកម្រងសំណួរ', 'New quiz') }}</h2>
          <button type="button" :class="[round, '-mr-2']" :aria-label="t('បិទ', 'Close')" @click="dialog?.close()"><X class="w-5 h-5" aria-hidden="true" /></button>
        </div>
        <div><label for="q-title" :class="label">{{ t('ចំណងជើង', 'Title') }}</label><input id="q-title" v-model="form.title" autofocus required maxlength="255" :class="field" /><p v-if="form.errors.title" role="alert" :class="wrong">{{ form.errors.title }}</p></div>
        <fieldset>
          <legend :class="label">{{ t('ប្រភេទ', 'Type') }}</legend>
          <div class="grid gap-2 sm:grid-cols-3">
            <label v-for="row in types" :key="row.key" :class="['cursor-pointer rounded-xl border p-3 has-focus-visible:ring-2 has-focus-visible:ring-blue-500', form.type === row.key ? 'border-blue-600 dark:border-blue-400' : 'border-slate-300 dark:border-slate-700']">
              <input v-model="form.type" type="radio" name="quiz-type" :value="row.key" class="sr-only" @change="pickType" />
              <span :class="['block text-sm font-semibold', form.type === row.key && 'text-blue-700 dark:text-blue-300']">{{ row.label }}</span><span class="block text-xs leading-relaxed text-slate-600 dark:text-slate-300">{{ row.note }}</span>
            </label>
          </div>
        </fieldset>
        <div v-if="!editId"><label for="q-course" :class="label">{{ t('វគ្គសិក្សា', 'Course') }}</label><select id="q-course" v-model="form.course_id" required :class="field" @change="form.module_id = ''"><option v-for="row in courses" :key="row.id" :value="row.id">{{ row.title }}</option></select></div>
        <div v-if="modules.length"><label for="q-module" :class="label">{{ t('ម៉ូឌុល (មិនបង្ខំ)', 'Module (optional)') }}</label><select id="q-module" v-model="form.module_id" :class="field"><option value="">{{ t('គ្មាន', 'None') }}</option><option v-for="row in modules" :key="row.id" :value="row.id">{{ row.title }}</option></select></div>
        <div><label for="q-pass" :class="label">{{ t('ពិន្ទុជាប់ (%)', 'Pass mark (%)') }}</label><input id="q-pass" v-model="form.passing_score" type="number" min="0" max="100" required :class="[field, '!w-32']" /><p v-if="form.errors.passing_score" role="alert" :class="wrong">{{ form.errors.passing_score }}</p></div>
        <div class="flex min-h-11 flex-wrap items-center gap-x-3 gap-y-2">
          <label class="flex items-center gap-2.5 text-sm"><input v-model="form.timed" type="checkbox" class="h-5 w-5 accent-blue-600" />{{ t('កំណត់ពេល', 'Time limit') }}</label>
          <label v-if="form.timed" class="flex items-center gap-2 text-sm"><input id="q-minutes" v-model="form.time_limit_minutes" type="number" min="1" max="600" required :class="[field, '!w-24']" />{{ t('នាទី', 'minutes') }}</label>
          <p v-if="form.errors.time_limit_minutes" role="alert" :class="[wrong, 'w-full']">{{ form.errors.time_limit_minutes }}</p>
        </div>
        <div class="flex min-h-11 flex-wrap items-center gap-x-3 gap-y-2">
          <label class="flex items-center gap-2.5 text-sm"><input v-model="form.limited" type="checkbox" class="h-5 w-5 accent-blue-600" />{{ t('កំណត់ចំនួនដង', 'Limit the tries') }}</label>
          <label v-if="form.limited" class="flex items-center gap-2 text-sm"><input id="q-tries" v-model="form.max_attempts" type="number" min="1" max="100" required :class="[field, '!w-24']" />{{ t('ដង', 'tries') }}</label>
          <p v-if="form.errors.max_attempts" role="alert" :class="[wrong, 'w-full']">{{ form.errors.max_attempts }}</p>
        </div>
        <div class="flex min-h-11 flex-wrap items-center gap-x-3 gap-y-2">
          <label class="flex items-center gap-2.5 text-sm"><input id="q-opens" v-model="form.opens" type="checkbox" class="h-5 w-5 accent-blue-600" />{{ t('បើកនៅថ្ងៃកំណត់', 'Open on a date') }}</label>
          <template v-if="form.opens"><input id="q-open-date" v-model="form.open_date" type="date" required :aria-label="t('ថ្ងៃបើក', 'Opening date')" :class="[field, '!w-auto']" /><input id="q-open-time" v-model="form.open_time" type="time" required :aria-label="t('ម៉ោងបើក', 'Opening time')" :class="[field, '!w-auto']" /></template>
          <p v-if="(form.errors as any).open_date || (form.errors as any).open_time" role="alert" :class="[wrong, 'w-full']">{{ (form.errors as any).open_date || (form.errors as any).open_time }}</p>
        </div>
        <div class="flex min-h-11 flex-wrap items-center gap-x-3 gap-y-2">
          <label class="flex items-center gap-2.5 text-sm"><input id="q-closes" v-model="form.closes" type="checkbox" class="h-5 w-5 accent-blue-600" />{{ t('បិទនៅថ្ងៃកំណត់', 'Close on a date') }}</label>
          <template v-if="form.closes"><input id="q-date" v-model="form.due_date" type="date" required :aria-label="t('ថ្ងៃបិទ', 'Closing date')" :class="[field, '!w-auto']" /><input id="q-time" v-model="form.due_time" type="time" required :aria-label="t('ម៉ោងបិទ', 'Closing time')" :class="[field, '!w-auto']" /></template>
          <p v-if="form.errors.due_date || form.errors.due_time" role="alert" :class="[wrong, 'w-full']">{{ form.errors.due_date || form.errors.due_time }}</p>
        </div>
        <label class="flex items-start gap-2.5 text-sm"><input id="q-hold" v-model="form.hold_results" type="checkbox" class="mt-0.5 h-5 w-5 shrink-0 accent-blue-600" /><span>{{ t('ទុកលទ្ធផលសិន រហូតដល់ខ្ញុំផ្សាយ', 'Keep the results until I publish them') }}<span class="block text-xs leading-relaxed text-slate-600 dark:text-slate-300">{{ t('បើមិនជ្រើស សិស្សឃើញពិន្ទុភ្លាមៗក្រោយផ្ញើ។', 'Otherwise students see their score right after they hand in.') }}</span></span></label>
        <div class="flex justify-end gap-2 border-t border-slate-200 dark:border-slate-800 pt-4">
          <button type="button" :class="quiet" @click="dialog?.close()">{{ t('បោះបង់', 'Cancel') }}</button>
          <button type="submit" :disabled="form.processing" :class="primary">{{ form.processing ? t('កំពុងរក្សាទុក…', 'Saving…') : editId ? t('រក្សាទុក', 'Save') : t('បង្កើត ហើយបន្ថែមសំណួរ', 'Create and add questions') }}</button>
        </div>
      </form>
    </dialog>
  </div>
</template>
