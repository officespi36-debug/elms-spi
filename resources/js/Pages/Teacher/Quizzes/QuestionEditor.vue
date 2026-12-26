<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { Check, FileStack, Pencil, Plus, Sparkles, Trash2, X } from 'lucide-vue-next'
import { i18n } from '@/Services/i18n'
import { area } from './area'
import { useAppToast } from '@/composables/useAppToast'
import { api, ApiError } from '@/Components/Teacher/api'
import { card, dialogBox, field, label, primary, quiet, round, soft, wrong, type QuizQuestion, type TeacherQuiz } from './styles'

const props = defineProps<{ quiz: TeacherQuiz; quizzes: TeacherQuiz[] }>()
const emit = defineEmits<{ changed: [] }>()
const toast = useAppToast()
const t = (km: string, en: string) => (i18n.locale.value === 'km' ? km : en)
const types = computed(() => [
  { key: 'mcq', label: t('ជ្រើសចម្លើយ', 'Multiple choice') },
  { key: 'true_false', label: t('ត្រូវ ឬខុស', 'True or false') },
  { key: 'fill_blank', label: t('បំពេញចម្លើយខ្លី', 'Short answer') },
  { key: 'essay', label: t('សរសេរពន្យល់', 'Written answer') },
] as const)
const typeName = (key: string) => types.value.find(row => row.key === key)?.label
const shownAnswer = (q: QuizQuestion, value: string) => (q.type === 'true_false' ? (value === 'true' ? t('ត្រូវ', 'True') : t('ខុស', 'False')) : value)

const questions = ref<QuizQuestion[]>([])
const taken = ref(false)
const state = ref<'loading' | 'ready' | 'failed'>('loading')
const load = async () => {
  state.value = 'loading'
  try {
    const data = await api(`${area()}/quizzes/${props.quiz.id}/questions`)
    questions.value = data.questions
    taken.value = data.taken
    state.value = 'ready'
  } catch { state.value = 'failed' }
}
onMounted(load)
const total = computed(() => questions.value.reduce((sum, q) => sum + q.points, 0))
const failed = async (error: unknown) => {
  if (error instanceof ApiError && error.status === 409) {
    toast.warn(t('សិស្សបានចាប់ផ្ដើមធ្វើហើយ។ ចម្លងកម្រងនេះ ដើម្បីបន្ថែម ឬដកសំណួរ។', 'A student has started it. Make a copy to add or remove questions.'))
    await load()
  } else toast.error(t('រក្សាទុកមិនបាន។ សូមព្យាយាមម្តងទៀត។', 'Not saved. Please try again.'))
}

// ---- One question
const dialog = ref<HTMLDialogElement | null>(null)
const blank = (): QuizQuestion => ({ type: 'mcq', question: '', options: ['', '', '', ''], answers: [], points: 1 })
const draft = ref<QuizQuestion>(blank())
const right = ref(0)
const accepted = ref('')
const problem = ref('')
const saving = ref(false)
const edit = (q?: QuizQuestion) => {
  problem.value = ''
  const type = draft.value.type
  draft.value = q ? { ...q, options: q.options.length ? [...q.options] : ['', '', '', ''], answers: [...q.answers] } : { ...blank(), type }
  right.value = q?.type === 'mcq' ? Math.max(0, q.options.indexOf(q.answers[0])) : 0
  accepted.value = q?.type === 'fill_blank' ? q.answers.join('\n') : ''
  if (!dialog.value?.open) dialog.value?.showModal()
  setTimeout(() => document.getElementById('question-text')?.focus())
}
const dropOption = (i: number) => {
  draft.value.options.splice(i, 1)
  if (right.value >= i && right.value > 0) right.value--
}
const save = async (another = false) => {
  const d = draft.value
  const options = d.type === 'mcq' ? d.options.map(o => o.trim()) : []
  const filled = options.filter(Boolean)
  const answers = d.type === 'mcq' ? [options[right.value]] : d.type === 'fill_blank' ? accepted.value.split('\n').map(o => o.trim()).filter(Boolean) : d.type === 'true_false' ? d.answers.slice(0, 1) : []
  problem.value = !d.question.trim() ? t('សូមសរសេរសំណួរ', 'Write the question')
    : d.type === 'mcq' && filled.length < 2 ? t('សូមសរសេរជម្រើសយ៉ាងតិចពីរ', 'Write at least two options')
    : d.type === 'mcq' && new Set(filled).size !== filled.length ? t('ជម្រើសពីរដូចគ្នា', 'Two options are the same')
    : d.type !== 'essay' && !answers.filter(Boolean).length ? t('សូមកំណត់ចម្លើយត្រឹមត្រូវ', 'Choose the right answer') : ''
  if (problem.value) return
  saving.value = true
  try {
    const body = { type: d.type, question: d.question, options: filled, answers, points: d.points }
    const { question } = d.id ? await api(`${area()}/questions/${d.id}`, 'PUT', body) : await api(`${area()}/quizzes/${props.quiz.id}/questions`, 'POST', body)
    questions.value = d.id ? questions.value.map(q => (q.id === d.id ? question : q)) : [...questions.value, question]
    toast.success(d.id && taken.value ? t('បានរក្សាទុក ហើយគណនាពិន្ទុសិស្សឡើងវិញ', 'Saved, and students’ scores were worked out again') : t('បានរក្សាទុកសំណួរ', 'Question saved'))
    emit('changed')
    if (another) edit()
    else dialog.value?.close()
  } catch (error) {
    if (error instanceof ApiError && error.status === 422) problem.value = Object.values(error.data?.errors ?? {}).flat().join(' ') || t('សូមពិនិត្យសំណួរម្តងទៀត', 'Check the question')
    else { await failed(error); if (error instanceof ApiError && error.status === 409) dialog.value?.close() }
  } finally { saving.value = false }
}
const remove = async (q: QuizQuestion) => {
  if (!window.confirm(t('លុបសំណួរនេះ?', 'Delete this question?'))) return
  try {
    await api(`${area()}/questions/${q.id}`, 'DELETE')
    questions.value = questions.value.filter(row => row.id !== q.id)
    emit('changed')
  } catch (error) { await failed(error) }
}

// ---- Several at once: from another quiz, or ideas from the AI. Nothing is added until the teacher picks it.
const picker = ref<HTMLDialogElement | null>(null)
const mode = ref<'copy' | 'ai'>('copy')
const others = computed(() => props.quizzes.filter(row => row.id !== props.quiz.id && row.questions))
const from = ref<number | ''>('')
const found = ref<QuizQuestion[]>([])
const picked = ref<number[]>([])
const topic = ref('')
const aiType = ref('mcq')
const aiCount = ref(4)
const looking = ref(false)
const pickError = ref('')
const openPicker = (which: 'copy' | 'ai') => {
  mode.value = which
  found.value = []
  picked.value = []
  from.value = ''
  pickError.value = ''
  picker.value?.showModal()
}
const look = async () => {
  looking.value = true
  pickError.value = ''
  found.value = []
  try {
    found.value = mode.value === 'copy'
      ? (await api(`${area()}/quizzes/${from.value}/questions`)).questions
      : (await api(`${area()}/ai/generate-quiz`, 'POST', { topic: topic.value, type: aiType.value, count: aiCount.value, language: i18n.locale.value === 'km' ? 'km' : 'en' })).questions
    picked.value = mode.value === 'copy' ? found.value.map((_, i) => i) : []
  } catch {
    pickError.value = mode.value === 'ai' ? t('AI មិនឆ្លើយតបពេលនេះទេ។ សូមព្យាយាមម្តងទៀត ឬសរសេរសំណួរដោយខ្លួនឯង។', 'The AI is not answering now. Try again, or write the questions yourself.') : t('បើកសំណួរមិនបាន។ សូមព្យាយាមម្តងទៀត។', 'The questions could not be opened. Please try again.')
  } finally { looking.value = false }
}
const addPicked = async () => {
  saving.value = true
  try {
    const rows = [...picked.value].sort((a, b) => a - b).map(i => found.value[i])
    const data = await api(`${area()}/quizzes/${props.quiz.id}/questions/several`, 'POST', mode.value === 'copy' ? { from: rows.map(q => q.id) } : { questions: rows })
    questions.value = data.questions
    toast.success(t(`បានបន្ថែម ${rows.length} សំណួរ`, `${rows.length} questions added`))
    emit('changed')
    picker.value?.close()
  } catch (error) { await failed(error) } finally { saving.value = false }
}
</script>

<template>
  <div class="space-y-4" data-questions>
    <p v-if="state === 'loading'" role="status" :class="[card, 'p-8 text-center', soft]">{{ t('កំពុងបើកសំណួរ…', 'Opening the questions…') }}</p>
    <div v-else-if="state === 'failed'" role="alert" :class="[card, 'p-8 text-center']"><p :class="soft">{{ t('បើកសំណួរមិនបាន', 'The questions could not be opened') }}</p><button type="button" :class="[quiet, 'mt-4']" @click="load">{{ t('ព្យាយាមម្តងទៀត', 'Try again') }}</button></div>
    <template v-else>
      <p v-if="taken" :class="[card, 'p-4', soft]" data-taken>{{ t('សិស្សបានធ្វើហើយ។ អ្នកអាចកែសំណួរ ឬចម្លើយ (ពិន្ទុគណនាឡើងវិញ) ប៉ុន្តែបន្ថែម ឬលុបមិនបានទេ។ បើត្រូវការ សូមចម្លងកម្រងនេះ។', 'Students have taken this quiz. You can correct a question or its answer, and scores are worked out again, but not add or remove questions. Make a copy for that.') }}</p>
      <div v-else class="flex flex-wrap items-center gap-2">
        <button type="button" :class="primary" data-add-question @click="edit()"><Plus class="w-4 h-4" aria-hidden="true" />{{ t('បន្ថែមសំណួរ', 'Add a question') }}</button>
        <button v-if="others.length" type="button" :class="quiet" data-copy-questions @click="openPicker('copy')"><FileStack class="w-4 h-4" aria-hidden="true" />{{ t('យកពីកម្រងផ្សេង', 'From another quiz') }}</button>
        <button type="button" :class="quiet" data-ai-questions @click="openPicker('ai')"><Sparkles class="w-4 h-4" aria-hidden="true" />{{ t('ឲ្យ AI ជួយគិត', 'Ideas from the AI') }}</button>
        <span v-if="questions.length" :class="[soft, 'sm:ml-auto']">{{ t(`${questions.length} សំណួរ · ${total} ពិន្ទុ`, `${questions.length} questions · ${total} points`) }}</span>
      </div>

      <ol v-if="questions.length" class="space-y-3">
        <li v-for="(q, i) in questions" :key="q.id" :class="[card, 'flex items-start gap-3 p-4 sm:p-5']" :data-question="q.id">
          <span class="w-6 shrink-0 text-sm font-semibold leading-relaxed text-slate-500 dark:text-slate-400">{{ i + 1 }}</span>
          <div class="min-w-0 flex-1">
            <p class="whitespace-pre-line break-words text-[15px] leading-relaxed text-slate-900 dark:text-white">{{ q.question }}</p>
            <p class="mt-1 text-xs text-slate-600 dark:text-slate-300">{{ typeName(q.type) }} · {{ t(`${q.points} ពិន្ទុ`, `${q.points} ${q.points === 1 ? 'point' : 'points'}`) }}</p>
            <ul v-if="q.type === 'mcq'" class="mt-3 space-y-1.5 text-sm leading-relaxed">
              <li v-for="o in q.options" :key="o" :class="['flex gap-2 break-words', q.answers.includes(o) ? 'font-semibold text-emerald-800 dark:text-emerald-300' : 'text-slate-700 dark:text-slate-300']"><Check v-if="q.answers.includes(o)" class="mt-1 h-4 w-4 shrink-0" :aria-label="t('ចម្លើយត្រឹមត្រូវ', 'Right answer')" /><span v-else class="w-4 shrink-0" />{{ o }}</li>
            </ul>
            <p v-else-if="q.type !== 'essay'" class="mt-3 text-sm font-semibold leading-relaxed text-emerald-800 dark:text-emerald-300">{{ q.answers.map(a => shownAnswer(q, a)).join(' / ') }}</p>
            <p v-else :class="[soft, 'mt-3']">{{ t('អ្នកពិនិត្យ ហើយដាក់ពិន្ទុដោយខ្លួនឯង', 'You mark this one yourself') }}</p>
          </div>
          <div class="flex shrink-0 -mr-2 -mt-2 max-sm:flex-col">
            <button type="button" :class="round" :aria-label="t(`កែសំណួរទី ${i + 1}`, `Edit question ${i + 1}`)" data-edit-question @click="edit(q)"><Pencil class="h-4 w-4" aria-hidden="true" /></button>
            <button v-if="!taken" type="button" :class="round" :aria-label="t(`លុបសំណួរទី ${i + 1}`, `Delete question ${i + 1}`)" data-delete-question @click="remove(q)"><Trash2 class="h-4 w-4" aria-hidden="true" /></button>
          </div>
        </li>
      </ol>
      <p v-else :class="[card, 'px-6 py-12 text-center', soft]">{{ t('មិនទាន់មានសំណួរទេ', 'No questions yet') }}</p>
    </template>

    <dialog ref="dialog" aria-labelledby="question-form-title" :class="[dialogBox, 'max-w-xl']">
      <form class="space-y-4 p-5 sm:p-6" data-question-form novalidate @submit.prevent="save()">
        <div class="flex items-center justify-between gap-3">
          <h2 id="question-form-title" class="text-lg font-bold">{{ draft.id ? t('កែសំណួរ', 'Edit question') : t('បន្ថែមសំណួរ', 'Add a question') }}</h2>
          <button type="button" :class="[round, '-mr-2']" :aria-label="t('បិទ', 'Close')" @click="dialog?.close()"><X class="w-5 h-5" aria-hidden="true" /></button>
        </div>
        <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_7rem]">
          <div><label for="question-type" :class="label">{{ t('ប្រភេទ', 'Type') }}</label><select id="question-type" v-model="draft.type" :disabled="!!draft.id && taken" :class="field"><option v-for="row in types" :key="row.key" :value="row.key">{{ row.label }}</option></select></div>
          <div><label for="question-points" :class="label">{{ t('ពិន្ទុ', 'Points') }}</label><input id="question-points" v-model.number="draft.points" type="number" min="1" max="100" :class="field" /></div>
        </div>
        <div><label for="question-text" :class="label">{{ t('សំណួរ', 'Question') }}</label><textarea id="question-text" v-model="draft.question" rows="3" maxlength="5000" :class="[field, 'block leading-relaxed field-sizing-content min-h-24']" /></div>

        <fieldset v-if="draft.type === 'mcq'">
          <legend :class="label">{{ t('ជម្រើស (ចុចរង្វង់នៅចម្លើយត្រឹមត្រូវ)', 'Options (select the right one)') }}</legend>
          <div class="space-y-2">
            <div v-for="(_, i) in draft.options" :key="i" class="flex items-center gap-2">
              <label class="grid h-11 w-9 shrink-0 cursor-pointer place-items-center"><input v-model="right" type="radio" name="right-option" :value="i" :aria-label="t(`ជម្រើសទី ${i + 1} ត្រឹមត្រូវ`, `Option ${i + 1} is right`)" class="h-5 w-5 accent-emerald-600" /></label>
              <input v-model="draft.options[i]" maxlength="1000" :aria-label="t(`ជម្រើសទី ${i + 1}`, `Option ${i + 1}`)" :class="field" data-option />
              <button v-if="draft.options.length > 2" type="button" :class="round" :aria-label="t(`ដកជម្រើសទី ${i + 1}`, `Remove option ${i + 1}`)" @click="dropOption(i)"><X class="h-4 w-4" aria-hidden="true" /></button>
            </div>
          </div>
          <button v-if="draft.options.length < 8" type="button" :class="[quiet, 'mt-3']" @click="draft.options.push('')"><Plus class="h-4 w-4" aria-hidden="true" />{{ t('បន្ថែមជម្រើស', 'Add an option') }}</button>
        </fieldset>
        <fieldset v-else-if="draft.type === 'true_false'">
          <legend :class="label">{{ t('ចម្លើយត្រឹមត្រូវ', 'Right answer') }}</legend>
          <div class="flex gap-6"><label v-for="value in ['true', 'false']" :key="value" class="flex h-11 cursor-pointer items-center gap-2.5 text-sm"><input type="radio" name="true-false" :value="value" :checked="draft.answers[0] === value" class="h-5 w-5 accent-emerald-600" @change="draft.answers = [value]" />{{ value === 'true' ? t('ត្រូវ', 'True') : t('ខុស', 'False') }}</label></div>
        </fieldset>
        <div v-else-if="draft.type === 'fill_blank'"><label for="question-accepted" :class="label">{{ t('ចម្លើយដែលទទួលយក (មួយបន្ទាត់មួយ)', 'Accepted answers (one on each line)') }}</label><textarea id="question-accepted" v-model="accepted" rows="3" :class="[field, 'block leading-relaxed']" /><p :class="['mt-1', soft]">{{ t('អក្សរតូច ឬធំ មិនប្រកាន់ទេ', 'Capitals do not matter') }}</p></div>
        <p v-else :class="soft">{{ t('សិស្សសរសេរចម្លើយ ហើយអ្នកដាក់ពិន្ទុ។ លទ្ធផលចេញក្រោយពេលអ្នកពិនិត្យរួច។', 'Students write an answer and you mark it. The result comes out after you have marked it.') }}</p>

        <p v-if="problem" role="alert" :class="wrong" data-question-problem>{{ problem }}</p>
        <div class="flex flex-wrap justify-end gap-2 border-t border-slate-200 dark:border-slate-800 pt-4">
          <button v-if="!draft.id" type="button" :disabled="saving" :class="quiet" data-save-more @click="save(true)">{{ t('រក្សាទុក ហើយបន្ថែមទៀត', 'Save and add another') }}</button>
          <button type="submit" :disabled="saving" :class="primary">{{ saving ? t('កំពុងរក្សាទុក…', 'Saving…') : t('រក្សាទុក', 'Save') }}</button>
        </div>
      </form>
    </dialog>

    <dialog ref="picker" aria-labelledby="picker-title" :class="[dialogBox, 'max-w-xl']">
      <div class="space-y-4 p-5 sm:p-6" data-picker>
        <div class="flex items-center justify-between gap-3">
          <h2 id="picker-title" class="text-lg font-bold">{{ mode === 'copy' ? t('យកសំណួរពីកម្រងផ្សេង', 'Questions from another quiz') : t('ឲ្យ AI ជួយគិតសំណួរ', 'Ideas from the AI') }}</h2>
          <button type="button" :class="[round, '-mr-2']" :aria-label="t('បិទ', 'Close')" @click="picker?.close()"><X class="w-5 h-5" aria-hidden="true" /></button>
        </div>
        <div v-if="mode === 'copy'"><label for="pick-quiz" :class="label">{{ t('កម្រងសំណួរ', 'Quiz') }}</label><select id="pick-quiz" v-model="from" :class="field" @change="look"><option value="" disabled>{{ t('ជ្រើសរើស', 'Choose one') }}</option><option v-for="row in others" :key="row.id" :value="row.id">{{ row.title }} ({{ row.questions }})</option></select></div>
        <form v-else class="space-y-4" @submit.prevent="look">
          <div><label for="ai-topic" :class="label">{{ t('ប្រធានបទ ឬអត្ថបទមេរៀន', 'Topic, or text from the lesson') }}</label><textarea id="ai-topic" v-model="topic" rows="4" maxlength="2000" required :class="[field, 'block leading-relaxed']" /></div>
          <div class="flex flex-wrap items-end gap-3">
            <div><label for="ai-type" :class="label">{{ t('ប្រភេទ', 'Type') }}</label><select id="ai-type" v-model="aiType" :class="[field, '!w-auto']"><option v-for="row in types.slice(0, 3)" :key="row.key" :value="row.key">{{ row.label }}</option></select></div>
            <div><label for="ai-count" :class="label">{{ t('ចំនួន', 'How many') }}</label><input id="ai-count" v-model.number="aiCount" type="number" min="1" max="8" :class="[field, '!w-20']" /></div>
            <button type="submit" :disabled="looking" :class="quiet">{{ looking ? t('AI កំពុងសរសេរ…', 'The AI is writing…') : t('សរសេរសំណួរ', 'Write questions') }}</button>
          </div>
        </form>
        <p v-if="looking && mode === 'copy'" role="status" :class="soft">{{ t('កំពុងបើក…', 'Opening…') }}</p>
        <p v-if="pickError" role="alert" :class="wrong">{{ pickError }}</p>
        <template v-if="found.length">
          <p v-if="mode === 'ai'" :class="soft">{{ t('AI អាចខុស។ សូមអាន ហើយជ្រើសតែសំណួរ និងចម្លើយដែលត្រឹមត្រូវ។', 'The AI can be wrong. Read each question and pick only those with the right answer.') }}</p>
          <ul class="max-h-80 divide-y divide-slate-200 dark:divide-slate-800 overflow-y-auto rounded-xl border border-slate-200 dark:border-slate-800">
            <li v-for="(q, i) in found" :key="i"><label class="flex cursor-pointer gap-3 p-4 text-sm leading-relaxed"><input v-model="picked" type="checkbox" :value="i" class="mt-0.5 h-5 w-5 shrink-0 accent-blue-600" /><span class="min-w-0"><span class="block break-words">{{ q.question }}</span><span v-if="q.type === 'mcq'" class="block break-words text-slate-600 dark:text-slate-300">{{ q.options.join(' / ') }}</span><span v-if="q.type !== 'essay'" class="block break-words font-semibold text-emerald-800 dark:text-emerald-300">{{ q.answers.map(a => shownAnswer(q, a)).join(' / ') }}</span></span></label></li>
          </ul>
          <div class="flex justify-end"><button type="button" :disabled="!picked.length || saving" :class="primary" data-add-picked @click="addPicked">{{ t(`បន្ថែម ${picked.length} សំណួរ`, `Add ${picked.length} questions`) }}</button></div>
        </template>
      </div>
    </dialog>
  </div>
</template>
