<script setup lang="ts">
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import { ArrowLeft, Check, Download, Minus, RotateCcw, X } from 'lucide-vue-next'
import { i18n } from '@/Services/i18n'
import { area } from './area'
import { useAppToast } from '@/composables/useAppToast'
import { formatMoment } from '@/composables/cambodiaTime'
import { api } from '@/Components/Teacher/api'
import { card, field, label, primary, quiet, soft, wrong, type QuizQuestion, type TeacherQuiz } from './styles'

interface Row { id: number; quiz_id: number; quiz: string; course: string | null; student_id: number; student: string | null; student_code: string | null; number: number; score: number | null; held: boolean; passed: boolean; seconds: number | null; submitted_at: string }
interface Answer extends QuizQuestion { id: number; given: string | null; right: boolean | null; earned: number; to_mark: boolean; marked: boolean }
interface Review extends Row { feedback: string | null; answers: Answer[] }

const props = defineProps<{ quizzes: TeacherQuiz[]; quizId: number | null; choose?: boolean }>()
const emit = defineEmits<{ changed: [] }>()
const toast = useAppToast()
const km = computed(() => i18n.locale.value === 'km')
const t = (k: string, e: string) => (km.value ? k : e)

const quiz = ref<number | ''>(props.quizId ?? '')
const onlyWaiting = ref(false)
const rows = ref<Row[]>([])
const total = ref(0)
const waiting = ref(0)
const more = ref(false)
const page = ref(1)
const state = ref<'loading' | 'ready' | 'failed'>('loading')
let turn = 0
const load = async (next = 1) => {
  const mine = ++turn
  if (next === 1) state.value = 'loading'
  try {
    const query = new URLSearchParams({ page: String(next) })
    if (quiz.value) query.set('quiz', String(quiz.value))
    if (onlyWaiting.value) query.set('waiting', '1')
    const data = await api(`${area()}/quiz-attempts?${query}`)
    if (mine !== turn) return
    rows.value = next === 1 ? data.rows : [...rows.value, ...data.rows]
    total.value = data.total
    waiting.value = data.waiting
    more.value = data.more
    page.value = next
    state.value = 'ready'
  } catch {
    if (mine !== turn) return
    if (next === 1) state.value = 'failed'
    else toast.error(t('បើកបន្ថែមមិនបាន', 'More could not be opened'))
  }
}
onMounted(() => load())
watch([quiz, onlyWaiting], () => load())
const exportHref = computed(() => `${area()}/quiz-results/export${quiz.value ? `?quiz=${quiz.value}` : ''}`)
const minutes = (s: number | null) => (s === null ? '' : s < 60 ? t(`${s} វិនាទី`, `${s} s`) : t(`${Math.round(s / 60)} នាទី`, `${Math.round(s / 60)} min`))
const resultText = (row: Row) => (row.score === null ? t('រង់ចាំពិនិត្យ', 'To mark') : row.passed ? t('ជាប់', 'Passed') : t('មិនជាប់', 'Not passed'))
const unseen = (row: Row) => (row.held ? t('មិនទាន់ផ្សាយ', 'Not published') : null)
const look = (row: Row) => (row.score === null ? 'bg-amber-100 text-amber-900 dark:bg-amber-400/15 dark:text-amber-200' : row.passed ? 'bg-emerald-100 text-emerald-900 dark:bg-emerald-400/15 dark:text-emerald-200' : 'bg-slate-100 text-slate-800 dark:bg-slate-800 dark:text-slate-200')

// ---- One student's answers
const review = ref<Review | null>(null)
const opening = ref<number | null>(null)
const points = ref<Record<number, number | ''>>({})
const feedback = ref('')
const problem = ref('')
const saving = ref(false)
const heading = ref<HTMLElement | null>(null)
const fill = (data: Review) => {
  review.value = data
  feedback.value = data.feedback ?? ''
  points.value = Object.fromEntries(data.answers.filter(a => a.to_mark).map(a => [a.id, a.marked ? a.earned : '']))
}
const open = async (row: Row) => {
  opening.value = row.id
  problem.value = ''
  try {
    fill((await api(`${area()}/quiz-attempts/${row.id}`)).attempt)
    await nextTick()
    heading.value?.focus()
  } catch { toast.error(t('បើកចម្លើយមិនបាន។ សូមព្យាយាមម្តងទៀត។', 'The answers could not be opened. Please try again.')) } finally { opening.value = null }
}
const back = () => {
  const id = review.value?.id
  review.value = null
  nextTick(() => document.querySelector<HTMLElement>(`[data-attempt="${id}"] button`)?.focus())
}
const holds = computed(() => { const row = props.quizzes.find(q => q.id === review.value?.quiz_id); return !!row?.hold_results && !row.results_at })
const written = computed(() => review.value?.answers.filter(a => a.to_mark) ?? [])
const mark = async () => {
  const bad = written.value.find(a => points.value[a.id] === '' || Number(points.value[a.id]) < 0 || Number(points.value[a.id]) > a.points)
  problem.value = bad ? t(`សូមដាក់ពិន្ទុពី 0 ដល់ ${bad.points} ឲ្យគ្រប់ចម្លើយសរសេរ`, `Give every written answer its points, from 0 to ${bad.points} here`) : ''
  if (bad) { document.getElementById(`points-${bad.id}`)?.focus(); return }
  saving.value = true
  try {
    const { attempt } = await api(`${area()}/quiz-attempts/${review.value!.id}`, 'PATCH', { points: points.value, feedback: feedback.value })
    const first = review.value!.score === null
    fill(attempt)
    rows.value = rows.value.map(row => (row.id === attempt.id ? { ...row, score: attempt.score, held: attempt.held, passed: attempt.passed } : row))
    if (first) waiting.value--
    if (attempt.held) toast.success(t(`បានដាក់ពិន្ទុ ${Math.round(attempt.score)}%។ សិស្សនឹងឃើញពេលអ្នកផ្សាយលទ្ធផល។`, `${Math.round(attempt.score)}% saved. The student sees it when you publish the results.`))
    else toast.success(t(`បានផ្សាយពិន្ទុ ${Math.round(attempt.score)}% ជូន ${attempt.student ?? 'សិស្ស'}`, `${Math.round(attempt.score)}% published to ${attempt.student ?? 'the student'}`))
    router.reload({ only: ['quizzes', 'teacher_inbox'], async: true, showProgress: false } as any)
    emit('changed')
  } catch { problem.value = t('រក្សាទុកមិនបាន។ សូមព្យាយាមម្តងទៀត។', 'Not saved. Please try again.') } finally { saving.value = false }
}
const again = async () => {
  const row = review.value!
  if (!window.confirm(t(`ឲ្យ ${row.student ?? 'សិស្ស'} ធ្វើបានម្ដងទៀត?`, `Let ${row.student ?? 'the student'} take it once more?`))) return
  try {
    const { left } = await api(`${area()}/quizzes/${row.quiz_id}/allow-retake`, 'POST', { student_id: row.student_id })
    toast.success(left === null ? t('សិស្សធ្វើបានមិនកំណត់ចំនួនដង', 'Any number of tries is allowed') : t(`សិស្សអាចធ្វើបាន ${left} ដងទៀត`, `${left} more ${left === 1 ? 'try' : 'tries'} allowed`))
  } catch { toast.error(t('រក្សាទុកមិនបាន។ សូមព្យាយាមម្តងទៀត។', 'Not saved. Please try again.')) }
}
const said = (a: Answer, value: string | null) => (a.type === 'true_false' && value ? (value === 'true' ? t('ត្រូវ', 'True') : t('ខុស', 'False')) : value)
</script>

<template>
  <div data-results>
    <form v-if="review" class="space-y-4" novalidate data-review @submit.prevent="mark">
      <button type="button" :class="quiet" @click="back"><ArrowLeft class="w-4 h-4" aria-hidden="true" />{{ t('លទ្ធផលទាំងអស់', 'All results') }}</button>
      <div :class="[card, 'flex flex-wrap items-start justify-between gap-4 p-5']">
        <div class="min-w-0">
          <h3 ref="heading" tabindex="-1" class="text-lg font-bold leading-relaxed text-slate-900 dark:text-white focus:outline-none">{{ review.student ?? t('សិស្ស', 'Student') }}</h3>
          <p :class="soft">{{ [review.student_code, review.quiz, t(`លើកទី ${review.number}`, `Try ${review.number}`)].filter(Boolean).join(' · ') }}</p>
          <p :class="soft">{{ formatMoment(review.submitted_at, km) }}<template v-if="review.seconds !== null"> · {{ minutes(review.seconds) }}</template></p>
        </div>
        <div class="text-right">
          <p class="text-2xl font-semibold tabular-nums text-slate-900 dark:text-white" data-score>{{ review.score === null ? '–' : `${Math.round(review.score)}%` }}</p>
          <span :class="['mt-1 inline-block rounded-full px-3 py-1 text-xs font-semibold', look(review)]">{{ resultText(review) }}</span>
          <p v-if="review.held" :class="[soft, 'mt-1']">{{ unseen(review) }}</p>
        </div>
      </div>

      <ol class="space-y-3">
        <li v-for="(a, i) in review.answers" :key="a.id" :class="[card, 'flex items-start gap-3 p-4 sm:p-5']">
          <component :is="a.right === null ? Minus : a.right ? Check : X" :class="['mt-1 h-4 w-4 shrink-0', a.right ? 'text-emerald-700 dark:text-emerald-300' : a.right === null ? 'text-slate-500 dark:text-slate-400' : 'text-rose-700 dark:text-rose-300']" :aria-label="a.right === null ? t('ចម្លើយសរសេរ', 'Written answer') : a.right ? t('ត្រឹមត្រូវ', 'Right') : t('ខុស', 'Wrong')" />
          <div class="min-w-0 flex-1">
            <p class="whitespace-pre-line break-words text-[15px] leading-relaxed text-slate-900 dark:text-white">{{ i + 1 }}. {{ a.question }}</p>
            <p :class="['mt-2 whitespace-pre-line break-words text-sm leading-relaxed text-slate-800 dark:text-slate-200', a.type === 'essay' && a.given && 'rounded-xl bg-slate-50 dark:bg-slate-950 p-4']">{{ said(a, a.given) || t('មិនបានឆ្លើយ', 'Not answered') }}</p>
            <p v-if="a.right === false" class="mt-1 break-words text-sm leading-relaxed text-emerald-800 dark:text-emerald-300">{{ t('ចម្លើយត្រឹមត្រូវ៖', 'Right answer:') }} {{ a.answers.map(v => said(a, v)).join(' / ') }}</p>
            <div v-if="a.to_mark" class="mt-3 flex items-center gap-2 text-sm text-slate-800 dark:text-slate-200"><label :for="`points-${a.id}`">{{ t('ពិន្ទុ', 'Points') }}</label><input :id="`points-${a.id}`" v-model="points[a.id]" type="number" inputmode="decimal" min="0" :max="a.points" step="any" :class="[field, '!w-24']" /><span>/ {{ a.points }}</span></div>
          </div>
          <span v-if="!a.to_mark" class="shrink-0 text-sm tabular-nums text-slate-600 dark:text-slate-300">{{ a.earned }}/{{ a.points }}</span>
        </li>
      </ol>

      <div :class="[card, 'p-5']">
        <template v-if="written.length">
          <label for="quiz-feedback" :class="label">{{ t('មតិយោបល់ជូនសិស្ស (មិនបង្ខំ)', 'Comment for the student (optional)') }}</label>
          <textarea id="quiz-feedback" v-model="feedback" rows="3" maxlength="5000" :class="[field, 'block leading-relaxed']" />
          <p v-if="problem" role="alert" :class="['mt-2', wrong]" data-mark-problem>{{ problem }}</p>
        </template>
        <div :class="['flex flex-wrap items-center gap-2', written.length && 'mt-4']">
          <button v-if="written.length" type="submit" :disabled="saving" :class="primary" data-mark>{{ saving ? t('កំពុងរក្សាទុក…', 'Saving…') : review.held || (review.score === null && holds) ? t('រក្សាទុកពិន្ទុ', 'Save score') : review.score === null ? t('ផ្សាយពិន្ទុ', 'Publish score') : t('ផ្សាយពិន្ទុដែលបានកែ', 'Publish new score') }}</button>
          <button type="button" :class="quiet" data-again @click="again"><RotateCcw class="h-4 w-4" aria-hidden="true" />{{ t('ឲ្យធ្វើម្ដងទៀត', 'Allow another try') }}</button>
        </div>
      </div>
    </form>

    <div v-else class="space-y-4">
      <div class="flex flex-wrap items-center gap-3">
        <select v-if="choose" v-model="quiz" :aria-label="t('ជ្រើសកម្រងសំណួរ', 'Choose a quiz')" :class="[field, '!w-auto max-w-72']"><option value="">{{ t('កម្រងសំណួរទាំងអស់', 'All quizzes') }}</option><option v-for="row in quizzes" :key="row.id" :value="row.id">{{ row.title }}</option></select>
        <label v-if="waiting || onlyWaiting" class="flex h-11 cursor-pointer items-center gap-2.5 text-sm text-slate-800 dark:text-slate-200"><input v-model="onlyWaiting" type="checkbox" class="h-5 w-5 accent-blue-600" />{{ t(`តែចម្លើយរង់ចាំពិនិត្យ (${waiting})`, `Only answers to mark (${waiting})`) }}</label>
        <a v-if="total" :href="exportHref" download :class="[quiet, 'sm:ml-auto']" data-export><Download class="h-4 w-4" aria-hidden="true" />{{ t('ទាញយកជា Excel (CSV)', 'Download for Excel (CSV)') }}</a>
      </div>
      <p v-if="state === 'loading'" role="status" :class="[card, 'p-8 text-center', soft]">{{ t('កំពុងបើកលទ្ធផល…', 'Opening the results…') }}</p>
      <div v-else-if="state === 'failed'" role="alert" :class="[card, 'p-8 text-center']"><p :class="soft">{{ t('បើកលទ្ធផលមិនបាន', 'The results could not be opened') }}</p><button type="button" :class="[quiet, 'mt-4']" @click="load()">{{ t('ព្យាយាមម្តងទៀត', 'Try again') }}</button></div>
      <p v-else-if="!rows.length" :class="[card, 'px-6 py-12 text-center', soft]">{{ onlyWaiting ? t('គ្មានចម្លើយរង់ចាំពិនិត្យទេ', 'Nothing to mark') : t('មិនទាន់មានសិស្សធ្វើទេ', 'No student has taken it yet') }}</p>
      <template v-else>
        <ul :class="[card, 'divide-y divide-slate-200 dark:divide-slate-800 overflow-hidden']">
          <li v-for="row in rows" :key="row.id" :data-attempt="row.id">
            <button type="button" :disabled="opening === row.id" class="flex w-full cursor-pointer items-center gap-4 px-4 py-4 text-left hover:bg-slate-50 dark:hover:bg-slate-800/60 sm:px-5" @click="open(row)">
              <span class="min-w-0 flex-1"><span class="block text-[15px] font-semibold leading-relaxed text-slate-900 dark:text-white">{{ row.student ?? t('សិស្ស', 'Student') }}</span><span :class="['block', soft]">{{ [row.student_code, choose ? row.quiz : null, t(`លើកទី ${row.number}`, `Try ${row.number}`), formatMoment(row.submitted_at, km), unseen(row)].filter(Boolean).join(' · ') }}</span></span>
              <span class="shrink-0 text-right"><span class="block text-base font-semibold tabular-nums text-slate-900 dark:text-white">{{ row.score === null ? '–' : `${Math.round(row.score)}%` }}</span><span :class="['mt-1 inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold', look(row)]">{{ opening === row.id ? t('កំពុងបើក…', 'Opening…') : resultText(row) }}</span></span>
            </button>
          </li>
        </ul>
        <button v-if="more" type="button" :class="quiet" @click="load(page + 1)">{{ t('បង្ហាញបន្ថែម', 'Show more') }}</button>
      </template>
    </div>
  </div>
</template>
