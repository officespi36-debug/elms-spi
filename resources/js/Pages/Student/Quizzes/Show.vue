<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { ArrowLeft, ChevronLeft, ChevronRight, Clock } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { useLanguage } from '@/Services/i18n'
import { useLearningSession } from '@/Services/useLearningSession'
import { formatMoment } from '@/composables/cambodiaTime'

interface Question { id: number; type: string; question: string; options: string[]; points: number }
interface Sitting { id: string; questions: Question[]; answers: Record<number, string>; seconds_left: number | null }
interface Result { attempt_id: number; waiting: boolean; score: number | null; passed: boolean; right: number; questions: number; can_retry: boolean; certificate_issued: boolean }

const props = defineProps<{
  quiz: {
    id: number; title: string; type: string; course_id: number; course: string | null; course_km: string | null; module: string | null; module_km: string | null; lesson_id: number | null
    minutes: number; passing_score: number; questions: number; points: number; written: number
    state: 'open' | 'resume' | 'used_up' | 'closed' | 'empty'; used: number; limit: number | null; due_at: string | null; closes: boolean
  }
  attempts: Array<{ id: number; number: number; score: number | null; passed: boolean; at: string | null }>
  sitting: Sitting | null
}>()

const { currentLang } = useLanguage()
const km = computed(() => currentLang.value === 'km')
const t = (k: string, e: string) => (km.value ? k : e)
const lessonHref = props.quiz.lesson_id ? `/student/my-courses/${props.quiz.course_id}/lessons/${props.quiz.lesson_id}` : null
const address = `/student/quiz/${props.quiz.id}`

const sitting = ref<Sitting | null>(null)
const result = ref<Result | null>(null)
const answers = ref<Record<number, string>>({})
const index = ref(0)
const paper = ref<HTMLElement | null>(null)
const top = ref<HTMLElement | null>(null)

useLearningSession({
  courseId: () => props.quiz.course_id || null,
  activityType: 'quiz',
  enabled: computed(() => !!sitting.value && !result.value),
})

const call = (path: string, method: string, body: unknown = {}, keepalive = false) => fetch(address + path, {
  method,
  keepalive,
  credentials: 'same-origin',
  headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || '' },
  body: JSON.stringify(body),
})

// ---- Start
const starting = ref(false)
const startError = ref('')
const begin = (data: Sitting) => {
  answers.value = { ...data.answers }
  sitting.value = data
  const first = data.questions.findIndex(q => !answers.value[q.id]?.trim())
  index.value = Math.max(0, first)
  if (data.seconds_left !== null) runClock(data.seconds_left)
}
const start = async () => {
  starting.value = true
  startError.value = ''
  try {
    const response = await call('/start', 'POST')
    if (response.status === 409) { router.reload(); return }
    if (!response.ok) throw new Error(String(response.status))
    begin((await response.json()).sitting)
    router.flushAll() // the list now says "continue"
    await nextTick()
    paper.value?.focus()
    window.scrollTo({ top: 0 })
  } catch {
    startError.value = t('ចាប់ផ្ដើមមិនបាន។ សូមពិនិត្យអ៊ីនធឺណិត ហើយព្យាយាមម្ដងទៀត។', 'It could not start. Check your connection and try again.')
  } finally { starting.value = false }
}
onMounted(() => { if (props.sitting) begin(props.sitting) })

// ---- The clock. The server decides when time is up; this only shows it.
const seconds = ref<number | null>(null)
let clockTimer: ReturnType<typeof setInterval> | undefined
const runClock = (left: number) => {
  const end = performance.now() + left * 1000
  const tick = () => {
    seconds.value = Math.max(0, Math.ceil((end - performance.now()) / 1000))
    if (!seconds.value) { clearInterval(clockTimer); void submit() }
  }
  clockTimer = setInterval(tick, 500)
  tick()
}
const clock = computed(() => {
  const s = seconds.value ?? 0
  const pad = (n: number) => String(n).padStart(2, '0')
  return s >= 3600 ? `${Math.floor(s / 3600)}:${pad(Math.floor((s % 3600) / 60))}:${pad(s % 60)}` : `${Math.floor(s / 60)}:${pad(s % 60)}`
})

// ---- Answers are kept on the server while the student works
const kept = ref<'saved' | 'saving' | 'waiting'>('saved')
let keepTimer: ReturnType<typeof setTimeout> | undefined
let changes = 0
let keeping = false // one save at a time, so an older one never lands last
const keep = async () => {
  if (!sitting.value || result.value || sending.value || keeping) return
  keeping = true
  const mine = changes
  kept.value = 'saving'
  try {
    const response = await call('/answers', 'PUT', { sitting: sitting.value.id, answers: answers.value })
    if (response.status === 409) { void submit(); return } // the time ran out
    if (!response.ok) throw new Error(String(response.status))
    if (mine === changes) kept.value = 'saved'
  } catch {
    kept.value = 'waiting'
    clearTimeout(keepTimer)
    keepTimer = setTimeout(keep, 5000)
    return
  } finally { keeping = false }
  if (mine !== changes) { clearTimeout(keepTimer); keepTimer = setTimeout(keep, 300) }
}
const changed = () => {
  changes++
  kept.value = 'saving'
  clearTimeout(keepTimer)
  keepTimer = setTimeout(keep, 900)
}
// Leaving the page: send what is not saved yet.
const flush = () => {
  if (sitting.value && !result.value && !sending.value && kept.value !== 'saved') void call('/answers', 'PUT', { sitting: sitting.value.id, answers: answers.value }, true).catch(() => {})
}
onMounted(() => window.addEventListener('pagehide', flush))
onUnmounted(() => {
  window.removeEventListener('pagehide', flush)
  flush()
  clearInterval(clockTimer)
  clearTimeout(keepTimer)
  clearTimeout(sendTimer)
})

// ---- Questions
const questions = computed(() => sitting.value?.questions ?? [])
const question = computed(() => questions.value[index.value])
const isAnswered = (q: Question) => Boolean(answers.value[q.id]?.trim())
const left = computed(() => questions.value.filter(q => !isAnswered(q)).length)
const isLast = computed(() => index.value === questions.value.length - 1)
const choices = computed(() => {
  const q = question.value
  if (q?.type === 'true_false') return [{ value: 'true', label: t('ត្រូវ', 'True') }, { value: 'false', label: t('ខុស', 'False') }]
  return q?.type === 'mcq' ? q.options.map(o => ({ value: o, label: o })) : []
})
const go = async (to: number) => {
  index.value = to
  await nextTick()
  paper.value?.focus({ preventScroll: true })
}

// ---- Hand in
const sending = ref(false)
const sendError = ref('')
const confirmBox = ref<HTMLDialogElement | null>(null)
let sendTimer: ReturnType<typeof setTimeout> | undefined
const ask = () => (left.value ? confirmBox.value?.showModal() : submit())
const submit = async () => {
  if (!sitting.value || sending.value || result.value) return
  confirmBox.value?.close()
  clearTimeout(keepTimer)
  sending.value = true
  sendError.value = ''
  try {
    const response = await call('/submit', 'POST', { sitting: sitting.value.id, answers: answers.value })
    if (!response.ok) throw new Error(String(response.status))
    result.value = await response.json()
    clearInterval(clockTimer)
    router.flushAll()
    await nextTick()
    top.value?.focus()
    window.scrollTo({ top: 0 })
  } catch {
    sendError.value = t('មិនទាន់ផ្ញើបានទេ។ ចម្លើយរបស់អ្នកនៅដដែល។ សូមពិនិត្យអ៊ីនធឺណិត ហើយព្យាយាមម្ដងទៀត។', 'Not sent yet. Your answers are still here. Check your connection and try again.')
    if (seconds.value === 0) sendTimer = setTimeout(submit, 5000)
  } finally { sending.value = false }
}

watch(sendError, text => { if (text && kept.value !== 'saved') keepTimer = setTimeout(keep, 5000) })

const rules = computed(() => [
  { label: t('សំណួរ', 'Questions'), value: String(props.quiz.questions), note: t(`${props.quiz.points} ពិន្ទុ`, `${props.quiz.points} points`) },
  { label: t('ពេលវេលា', 'Time'), value: props.quiz.minutes ? String(props.quiz.minutes) : '–', note: props.quiz.minutes ? t('នាទី', 'minutes') : t('មិនកំណត់', 'No limit') },
  { label: t('ពិន្ទុជាប់', 'Pass mark'), value: `${props.quiz.passing_score}%`, note: '' },
  { label: t('ធ្វើបាន', 'Tries'), value: props.quiz.limit ? `${props.quiz.used}/${props.quiz.limit}` : String(props.quiz.used), note: props.quiz.limit ? t('ដងដែលបានប្រើ', 'used') : t('ដង មិនកំណត់', 'so far, no limit') },
])
const typeName = computed(() => ({ pre_test: t('តេស្តមុនរៀន', 'Pre-test'), post_test: t('ប្រឡង', 'Exam') }[props.quiz.type] ?? t('លំហាត់អនុវត្ត', 'Practice')))
const shut = computed(() => ({
  used_up: t('អ្នកបានប្រើអស់ចំនួនដងហើយ។ បើចាំបាច់ សូមសុំគ្រូឲ្យធ្វើម្ដងទៀត។', 'You have used every try. Ask your teacher if you need another one.'),
  closed: t(`បានបិទនៅ ${props.quiz.due_at ? formatMoment(props.quiz.due_at, true) : ''}`, `Closed ${props.quiz.due_at ? formatMoment(props.quiz.due_at, false) : ''}`),
  empty: t('គ្រូមិនទាន់ដាក់សំណួរទេ', 'Your teacher has not added questions yet'),
}[props.quiz.state as string]))
</script>

<template>
  <StudentLayout :title="quiz.title">
    <div class="mx-auto max-w-3xl space-y-6 pb-10 text-(color:--d-ink)" data-quiz-page>
      <!-- Result -->
      <section v-if="result" class="flex flex-col items-center gap-3 rounded-[18px] border border-(--d-line) bg-(--d-panel) px-6 py-12 text-center" data-result>
        <p class="text-sm text-(color:--d-muted)">{{ quiz.title }}</p>
        <template v-if="result.waiting">
          <h1 ref="top" tabindex="-1" class="text-2xl font-normal leading-relaxed focus:outline-none">{{ t('បានផ្ញើចម្លើយរួចហើយ', 'Your answers are handed in') }}</h1>
          <p class="max-w-md text-sm leading-relaxed text-(color:--d-muted)">{{ t('គ្រូត្រូវពិនិត្យចម្លើយសរសេរ។ ពិន្ទុនឹងមកដល់ការជូនដំណឹងរបស់អ្នក។', 'Your teacher marks the written answers. You will get a notification with your score.') }}</p>
        </template>
        <template v-else>
          <p class="text-6xl font-light tabular-nums" :class="result.passed ? 'text-(color:--d-done)' : 'text-(color:--d-accent)'">{{ Math.round(result.score!) }}%</p>
          <h1 ref="top" tabindex="-1" class="text-xl leading-relaxed focus:outline-none">{{ result.passed ? t('អ្នកជាប់ហើយ', 'You passed') : t('មិនទាន់ជាប់ទេ', 'Not passed yet') }}</h1>
          <p class="text-sm text-(color:--d-muted)">{{ t(`ត្រូវ ${result.right} ក្នុង ${result.questions} សំណួរ · ពិន្ទុជាប់ ${quiz.passing_score}%`, `${result.right} of ${result.questions} right · pass mark ${quiz.passing_score}%`) }}</p>
          <p v-if="result.certificate_issued" class="text-sm text-(color:--d-done)">{{ t('វិញ្ញាបនបត្ររបស់វគ្គនេះបានចេញហើយ', 'Your course certificate has been issued') }}</p>
        </template>
        <div class="mt-4 flex flex-wrap justify-center gap-3">
          <Link v-if="lessonHref" :href="lessonHref" class="dash-solid h-11 px-6 text-sm">{{ t('ត្រឡប់ទៅមេរៀន', 'Back to the lesson') }}</Link>
          <Link v-if="!result.waiting" :href="`/student/quizzes/scores?open=quiz-${result.attempt_id}`" class="h-11 px-6 text-sm" :class="lessonHref ? 'dash-outline' : 'dash-solid'">{{ t('ពិនិត្យចម្លើយ', 'Review answers') }}</Link>
          <Link v-if="result.can_retry && !result.passed && !result.waiting" :href="address" class="dash-outline h-11 px-6 text-sm">{{ t('ធ្វើម្ដងទៀត', 'Try again') }}</Link>
          <Link href="/student/quizzes/practice" class="dash-outline h-11 px-6 text-sm">{{ t('កម្រងសំណួរផ្សេងទៀត', 'Other quizzes') }}</Link>
        </div>
      </section>

      <!-- Paper -->
      <template v-else-if="sitting && question">
        <header class="sticky top-16 z-20 -mx-1 flex items-center justify-between gap-4 rounded-b-xl border-b border-(--d-line) bg-(--d-canvas) px-1 py-3">
          <div class="min-w-0">
            <h1 class="truncate text-lg font-normal leading-relaxed">{{ quiz.title }}</h1>
            <p class="text-[13px] text-(color:--d-muted)" role="status" data-kept>{{ kept === 'saved' ? t('បានរក្សាទុកចម្លើយ', 'Answers saved') : kept === 'saving' ? t('កំពុងរក្សាទុក…', 'Saving…') : t('គ្មានអ៊ីនធឺណិត។ កំពុងព្យាយាមម្ដងទៀត…', 'No connection. Trying again…') }}</p>
          </div>
          <p v-if="seconds !== null" class="inline-flex shrink-0 items-center gap-2 text-2xl font-light tabular-nums" :class="seconds < 60 && 'text-(color:--d-accent)'" role="timer" data-clock><Clock class="h-5 w-5" aria-hidden="true" /><span class="sr-only">{{ t('ពេលនៅសល់', 'Time left') }}</span>{{ clock }}</p>
        </header>

        <form class="rounded-[18px] border border-(--d-line) bg-(--d-panel) p-5 sm:p-8" data-paper @submit.prevent="isLast ? ask() : go(index + 1)">
          <nav class="mb-6 flex flex-wrap gap-2" :aria-label="t('សំណួរ', 'Questions')">
            <button v-for="(q, i) in questions" :key="q.id" type="button" class="h-10 min-w-10 rounded-lg border px-2 text-sm tabular-nums"
              :class="i === index ? 'border-(--d-accent) text-(color:--d-accent)' : isAnswered(q) ? 'border-(--d-line-strong) bg-(--d-raised)' : 'border-(--d-line) text-(color:--d-muted)'"
              :aria-current="i === index ? 'step' : undefined" :aria-label="`${t('សំណួរទី', 'Question')} ${i + 1}${isAnswered(q) ? t(', បានឆ្លើយ', ', answered') : ''}`" @click="go(i)">{{ i + 1 }}</button>
          </nav>

          <fieldset :key="question.id" :data-asked="question.id">
            <legend ref="paper" tabindex="-1" class="mb-5 w-full focus:outline-none">
              <span class="mb-1 block text-[13px] text-(color:--d-muted)">{{ t(`សំណួរទី ${index + 1} ក្នុង ${questions.length} · ${question.points} ពិន្ទុ`, `Question ${index + 1} of ${questions.length} · ${question.points} ${question.points === 1 ? 'point' : 'points'}`) }}</span>
              <span class="block whitespace-pre-line break-words text-lg leading-relaxed">{{ question.question }}</span>
            </legend>
            <div v-if="choices.length" class="space-y-3">
              <label v-for="c in choices" :key="c.value" class="flex cursor-pointer items-center gap-3 rounded-xl border p-4 text-[15px] leading-relaxed transition-colors has-focus-visible:outline-2 has-focus-visible:outline-(--d-accent)" :class="answers[question.id] === c.value ? 'border-(--d-accent) bg-(--d-raised)' : 'border-(--d-line-strong) hover:border-(--d-ink)'">
                <input v-model="answers[question.id]" type="radio" :name="`q_${question.id}`" :value="c.value" class="h-4 w-4 shrink-0 accent-(--d-accent)" @change="changed" />
                <span class="min-w-0 break-words">{{ c.label }}</span>
              </label>
            </div>
            <textarea v-else-if="question.type === 'essay'" v-model="answers[question.id]" maxlength="10000" :aria-label="t('ចម្លើយរបស់អ្នក', 'Your answer')" :placeholder="t('សរសេរចម្លើយរបស់អ្នក', 'Write your answer')" class="block min-h-44 w-full resize-y rounded-xl border border-(--d-line-strong) bg-transparent p-4 text-[15px] leading-relaxed field-sizing-content placeholder:text-(color:--d-muted)" @input="changed" />
            <input v-else v-model="answers[question.id]" type="text" maxlength="1000" autocomplete="off" :aria-label="t('ចម្លើយរបស់អ្នក', 'Your answer')" :placeholder="t('វាយចម្លើយរបស់អ្នក', 'Type your answer')" class="h-12 w-full rounded-xl border border-(--d-line-strong) bg-transparent px-4 text-[15px] placeholder:text-(color:--d-muted)" @input="changed" />
          </fieldset>

          <p v-if="sendError" class="mt-5 text-sm leading-relaxed text-(color:--d-accent)" role="alert">{{ sendError }}</p>
          <div class="mt-8 flex flex-wrap items-center justify-between gap-3 border-t border-(--d-line) pt-5">
            <button type="button" class="dash-outline h-11 px-5 text-sm" :disabled="index === 0" @click="go(index - 1)"><ChevronLeft class="h-4 w-4" aria-hidden="true" />{{ t('ថយក្រោយ', 'Back') }}</button>
            <span class="text-[13px] text-(color:--d-muted) max-sm:order-first max-sm:w-full max-sm:text-center">{{ left ? t(`នៅសល់ ${left} សំណួរ`, `${left} to answer`) : t('បានឆ្លើយគ្រប់សំណួរ', 'All answered') }}</span>
            <button v-if="!isLast" key="next" type="submit" class="dash-solid h-11 px-6 text-sm">{{ t('បន្ទាប់', 'Next') }}<ChevronRight class="h-4 w-4" aria-hidden="true" /></button>
            <button v-else key="send" type="submit" class="dash-solid h-11 px-6 text-sm" :disabled="sending" data-send>{{ sending ? t('កំពុងផ្ញើ…', 'Sending…') : t('ផ្ញើចម្លើយ', 'Hand in') }}</button>
          </div>
        </form>

        <dialog ref="confirmBox" aria-labelledby="confirm-title" class="m-auto w-[calc(100%-2rem)] max-w-sm rounded-[18px] border border-(--d-line-strong) bg-(--d-panel) p-6 text-(color:--d-ink) backdrop:bg-black/60">
          <h2 id="confirm-title" class="text-lg leading-relaxed">{{ t(`នៅសល់ ${left} សំណួរមិនទាន់ឆ្លើយ`, `${left} ${left === 1 ? 'question is' : 'questions are'} not answered`) }}</h2>
          <p class="mt-1 text-sm leading-relaxed text-(color:--d-muted)">{{ t('សំណួរមិនឆ្លើយ មិនបានពិន្ទុទេ។ ផ្ញើហើយ កែវិញមិនបាន។', 'They earn no points, and you cannot change anything after you hand in.') }}</p>
          <div class="mt-5 flex flex-wrap justify-end gap-3">
            <button type="button" class="dash-outline h-11 px-5 text-sm" autofocus @click="confirmBox?.close()">{{ t('ត្រឡប់ទៅឆ្លើយ', 'Keep working') }}</button>
            <button type="button" class="dash-solid h-11 px-5 text-sm" data-send-anyway @click="submit">{{ t('ផ្ញើឥឡូវនេះ', 'Hand in now') }}</button>
          </div>
        </dialog>
      </template>

      <!-- Rules -->
      <template v-else>
        <header>
          <Link href="/student/quizzes/practice" class="mb-3 inline-flex min-h-11 items-center gap-1.5 text-sm text-(color:--d-muted) hover:text-(color:--d-ink)"><ArrowLeft class="h-4 w-4" aria-hidden="true" />{{ t('កម្រងសំណួរទាំងអស់', 'All quizzes') }}</Link>
          <p class="text-sm text-(color:--d-accent)">{{ typeName }}</p>
          <h1 class="text-2xl font-normal leading-relaxed sm:text-3xl">{{ quiz.title }}</h1>
          <p class="text-sm leading-relaxed text-(color:--d-muted)">{{ [km ? quiz.course_km || quiz.course : quiz.course, km ? quiz.module_km || quiz.module : quiz.module].filter(Boolean).join(' · ') }}</p>
        </header>

        <section class="rounded-[18px] border border-(--d-line) bg-(--d-panel)">
          <dl class="grid grid-cols-2 border-b border-(--d-line) sm:grid-cols-4">
            <div v-for="(r, i) in rules" :key="r.label" class="p-5 sm:p-6" :class="[i % 2 && 'border-l border-(--d-line)', i > 1 && 'max-sm:border-t', i === 2 && 'sm:border-l', 'border-(--d-line)']">
              <dt class="text-[13px] text-(color:--d-muted)">{{ r.label }}</dt><dd class="mt-1 text-3xl font-light tabular-nums">{{ r.value }}</dd><dd class="text-[13px] text-(color:--d-muted)">{{ r.note }}</dd>
            </div>
          </dl>
          <div class="p-5 sm:p-7">
            <template v-if="quiz.state === 'open'">
              <ul class="list-disc space-y-1.5 pl-5 text-[15px] leading-relaxed marker:text-(color:--d-muted)">
                <li v-if="quiz.minutes">{{ t('ម៉ោងចាប់ផ្ដើមរាប់ពេលអ្នកចុច «ចាប់ផ្ដើម» ហើយនៅតែរាប់ ទោះបិទទំព័រក៏ដោយ។', 'The clock starts when you press Start and keeps running even if you close the page.') }}</li>
                <li>{{ t('ចម្លើយរក្សាទុកដោយស្វ័យប្រវត្តិ។ បើដាច់អ៊ីនធឺណិត អ្នកអាចត្រឡប់មកបន្តវិញ។', 'Your answers are saved as you go. If the connection drops, come back and continue.') }}</li>
                <li v-if="quiz.minutes">{{ t('ពេលអស់ម៉ោង ចម្លើយដែលមាននឹងផ្ញើដោយខ្លួនឯង។', 'When time is up, the answers you have are handed in for you.') }}</li>
                <li v-if="quiz.written">{{ t(`មាន ${quiz.written} សំណួរសរសេរពន្យល់។ ពិន្ទុចេញក្រោយពេលគ្រូពិនិត្យ។`, `${quiz.written} written ${quiz.written === 1 ? 'answer is' : 'answers are'} marked by your teacher, so the score comes later.`) }}</li>
                <li v-if="quiz.due_at">{{ quiz.closes ? t(`បិទនៅ ${formatMoment(quiz.due_at, true)}`, `Closes ${formatMoment(quiz.due_at, false)}`) : t(`ផុតកំណត់ ${formatMoment(quiz.due_at, true)}`, `Due ${formatMoment(quiz.due_at, false)}`) }}</li>
              </ul>
              <p v-if="startError" class="mt-4 text-sm text-(color:--d-accent)" role="alert">{{ startError }}</p>
              <button type="button" class="dash-solid mt-6 h-12 px-8 text-[15px] max-sm:w-full" :disabled="starting" data-start @click="start">{{ starting ? t('កំពុងបើក…', 'Opening…') : quiz.used ? t('ចាប់ផ្ដើមម្ដងទៀត', 'Start again') : t('ចាប់ផ្ដើម', 'Start') }}</button>
            </template>
            <p v-else class="text-[15px] leading-relaxed" data-shut>{{ shut }}</p>
          </div>
        </section>

        <section v-if="attempts.length" class="rounded-[18px] border border-(--d-line) bg-(--d-panel) p-5 sm:p-7">
          <h2 class="text-lg font-normal">{{ t('លើកមុនៗ', 'Earlier tries') }}</h2>
          <ul class="mt-2 divide-y divide-(--d-line)">
            <li v-for="a in attempts" :key="a.id">
              <component :is="a.score === null ? 'div' : Link" v-bind="a.score === null ? {} : { href: `/student/quizzes/scores?open=quiz-${a.id}` }" class="flex min-h-14 items-center justify-between gap-4 py-2 text-sm">
                <span>{{ t(`លើកទី ${a.number}`, `Try ${a.number}`) }}<span v-if="a.at" class="block text-[13px] text-(color:--d-muted)">{{ formatMoment(a.at, km) }}</span></span>
                <span v-if="a.score === null" class="text-(color:--d-muted)">{{ t('រង់ចាំគ្រូពិនិត្យ', 'Waiting for your teacher') }}</span>
                <span v-else class="text-lg tabular-nums" :class="a.passed ? 'text-(color:--d-done)' : 'text-(color:--d-accent)'">{{ a.score }}%</span>
              </component>
            </li>
          </ul>
        </section>
      </template>
    </div>
  </StudentLayout>
</template>
