<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { ArrowLeft, Bookmark, ChevronLeft, ChevronRight, Clock } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { clock, until, useElapsed } from '@/Components/Student/quizTime'
import { useLanguage } from '@/Services/i18n'
import { useLearningSession } from '@/Services/useLearningSession'
import { formatMoment } from '@/composables/cambodiaTime'

interface Question { id: number; type: string; question: string; options: string[]; points: number }
interface Sitting { id: string; questions: Question[]; answers: Record<number, string>; seconds: number | null; seconds_left: number | null }
interface Result { attempt_id: number; waiting: boolean; to_mark: boolean; score: number | null; passed: boolean; right: number | null; questions: number; can_retry: boolean; certificate_issued: boolean }

const props = defineProps<{
  quiz: {
    id: number; title: string; type: string; course_id: number; course: string | null; course_km: string | null; module: string | null; module_km: string | null; lesson_id: number | null
    minutes: number; passing_score: number; questions: number; points: number; written: number
    state: 'open' | 'resume' | 'soon' | 'used_up' | 'closed' | 'empty'; used: number; limit: number | null; due_at: string | null; closes: boolean; opens_at: string | null; opens_in: number | null; results_later: boolean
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

// ---- Before it opens
const { elapsed, restart } = useElapsed()
const opensIn = computed(() => Math.max(0, (props.quiz.opens_in ?? 0) - elapsed.value))
let asking = false
watch(elapsed, now => {
  if (props.quiz.state !== 'soon' || asking || now <= Math.max(props.quiz.opens_in ?? 0, 4)) return
  asking = true
  router.reload({ only: ['quiz'], onSuccess: restart, onFinish: () => { asking = false } })
})

// ---- Questions the student wants to look at again; a note for themselves, kept in this browser
const marked = ref(new Set<number>())
const markKey = (id: string) => `quiz-marks-${id}`
const toggleMark = () => {
  const id = question.value.id
  const next = new Set(marked.value)
  if (!next.delete(id)) next.add(id)
  marked.value = next
  try { localStorage.setItem(markKey(sitting.value!.id), JSON.stringify([...next])) } catch { /* private window */ }
}

// ---- Start
const starting = ref(false)
const startError = ref('')
const begin = (data: Sitting) => {
  answers.value = { ...data.answers }
  sitting.value = data
  const first = data.questions.findIndex(q => !answers.value[q.id]?.trim())
  index.value = Math.max(0, first)
  try { marked.value = new Set(JSON.parse(localStorage.getItem(markKey(data.id)) ?? '[]')) } catch { marked.value = new Set() }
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
const share = computed(() => (sitting.value?.seconds ? Math.min(1, (seconds.value ?? 0) / sitting.value.seconds) : 0))
const hurry = computed(() => seconds.value !== null && seconds.value < 60)
// Read aloud twice, not every second.
const warning = computed(() => {
  const s = seconds.value
  if (s === null || s > 300) return ''
  return s > 60 ? t('នៅសល់តិចជាង 5 នាទី', 'Less than 5 minutes left') : t('នៅសល់តិចជាង 1 នាទី', 'Less than 1 minute left')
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
const ask = () => confirmBox.value?.showModal()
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
    try { localStorage.removeItem(markKey(sitting.value.id)) } catch { /* private window */ }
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
    <div class="mx-auto space-y-6 pb-10 text-(color:--d-ink)" :class="sitting && !result ? 'max-w-6xl' : 'max-w-3xl'" data-quiz-page>
      <!-- Result -->
      <section v-if="result" class="flex flex-col items-center gap-3 rounded-[18px] border border-(--d-line) bg-(--d-panel) px-6 py-12 text-center" data-result>
        <p class="text-sm text-(color:--d-muted)">{{ quiz.title }}</p>
        <template v-if="result.waiting">
          <h1 ref="top" tabindex="-1" class="text-2xl font-normal leading-relaxed focus:outline-none">{{ t('បានផ្ញើចម្លើយរួចហើយ', 'Your answers are handed in') }}</h1>
          <p class="max-w-md text-sm leading-relaxed text-(color:--d-muted)">{{ result.to_mark ? t('គ្រូត្រូវពិនិត្យចម្លើយសរសេរ។ ពិន្ទុនឹងមកដល់ការជូនដំណឹងរបស់អ្នក។', 'Your teacher marks the written answers. You will get a notification with your score.') : t('គ្រូនឹងផ្សាយលទ្ធផលនៅពេលក្រោយ។ ពិន្ទុនឹងមកដល់ការជូនដំណឹងរបស់អ្នក។', 'Your teacher publishes the results later. You will get a notification with your score.') }}</p>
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
        <header class="sticky top-16 z-20 flex items-center justify-between gap-4 border-b border-(--d-line) bg-(--d-canvas) py-3 lg:static lg:border-0 lg:py-0">
          <div class="min-w-0">
            <h1 class="truncate text-lg font-normal leading-relaxed lg:text-2xl">{{ quiz.title }}</h1>
            <p class="text-[13px] text-(color:--d-muted)" role="status" data-kept>{{ kept === 'saved' ? t('បានរក្សាទុកចម្លើយ', 'Answers saved') : kept === 'saving' ? t('កំពុងរក្សាទុក…', 'Saving…') : t('គ្មានអ៊ីនធឺណិត។ កំពុងព្យាយាមម្ដងទៀត…', 'No connection. Trying again…') }}</p>
          </div>
          <p v-if="seconds !== null" class="inline-flex shrink-0 items-center gap-2 text-2xl font-light tabular-nums lg:hidden" :class="hurry && 'text-(color:--d-accent)'"><Clock class="h-5 w-5" aria-hidden="true" />{{ clock(seconds) }}</p>
        </header>
        <p class="sr-only" role="status">{{ warning }}</p>

        <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_19rem] lg:items-start xl:grid-cols-[minmax(0,1fr)_21rem]">
          <form class="flex min-h-[26rem] flex-col rounded-[18px] border border-(--d-line) bg-(--d-panel) p-5 sm:p-8" data-paper @submit.prevent="isLast ? ask() : go(index + 1)">
            <fieldset :key="question.id" :data-asked="question.id">
              <legend ref="paper" tabindex="-1" class="mb-5 w-full focus:outline-none">
                <span class="mb-2 block text-sm text-(color:--d-muted)">{{ t(`សំណួរទី ${index + 1} ក្នុង ${questions.length} · ${question.points} ពិន្ទុ`, `Question ${index + 1} of ${questions.length} · ${question.points} ${question.points === 1 ? 'point' : 'points'}`) }}</span>
                <span class="block whitespace-pre-line break-words text-xl leading-relaxed">{{ question.question }}</span>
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
            <div class="mt-auto pt-8">
              <div class="flex flex-wrap items-center justify-between gap-3 border-t border-(--d-line) pt-5">
                <button type="button" class="dash-outline h-11 px-5 text-sm" :disabled="index === 0" @click="go(index - 1)"><ChevronLeft class="h-4 w-4" aria-hidden="true" />{{ t('ថយក្រោយ', 'Back') }}</button>
                <button type="button" class="inline-flex h-11 items-center gap-2 rounded-[10px] px-3 text-sm transition-colors max-sm:order-first max-sm:w-full max-sm:justify-center" :class="marked.has(question.id) ? 'text-(color:--d-accent)' : 'text-(color:--d-muted) hover:text-(color:--d-ink)'" :aria-pressed="marked.has(question.id)" data-mark-question @click="toggleMark"><Bookmark class="h-4 w-4" :fill="marked.has(question.id) ? 'currentColor' : 'none'" aria-hidden="true" />{{ marked.has(question.id) ? t('បានចំណាំ', 'Marked') : t('ចំណាំ ដើម្បីពិនិត្យឡើងវិញ', 'Mark to check later') }}</button>
                <button v-if="!isLast" key="next" type="submit" class="dash-solid h-11 px-6 text-sm">{{ t('បន្ទាប់', 'Next') }}<ChevronRight class="h-4 w-4" aria-hidden="true" /></button>
                <button v-else key="send" type="submit" class="dash-solid h-11 px-6 text-sm" :disabled="sending" data-send>{{ sending ? t('កំពុងផ្ញើ…', 'Sending…') : t('ផ្ញើចម្លើយ', 'Hand in') }}</button>
              </div>
            </div>
          </form>

          <aside class="rounded-[18px] border border-(--d-line) bg-(--d-panel) lg:sticky lg:top-24" data-panel>
            <div v-if="seconds !== null" class="border-b border-(--d-line) p-5 max-lg:hidden sm:p-6">
              <p class="text-[13px] text-(color:--d-muted)">{{ t('ពេលនៅសល់', 'Time left') }}</p>
              <p class="mt-1 text-5xl font-light tabular-nums leading-tight" :class="hurry && 'text-(color:--d-accent)'" role="timer" data-clock>{{ clock(seconds) }}</p>
              <div class="mt-3 h-1 overflow-hidden rounded-full bg-(--d-raised)" aria-hidden="true"><div class="h-full origin-left rounded-full" :class="hurry ? 'bg-(--d-accent)' : 'bg-(--d-ink)'" :style="{ transform: `scaleX(${share})` }" /></div>
            </div>
            <nav class="p-5 sm:p-6" :aria-label="t('ផ្ទាំងសំណួរ', 'Question panel')">
              <p class="flex items-baseline justify-between gap-3 text-sm"><span>{{ t('សំណួរ', 'Questions') }}</span><span class="tabular-nums text-(color:--d-muted)" data-progress>{{ t(`ឆ្លើយបាន ${questions.length - left}/${questions.length}`, `${questions.length - left} of ${questions.length} answered`) }}</span></p>
              <div class="mt-4 grid grid-cols-[repeat(auto-fill,minmax(2.75rem,1fr))] gap-2">
                <button v-for="(q, i) in questions" :key="q.id" type="button" class="relative h-11 rounded-lg border text-sm tabular-nums transition-colors" data-go
                  :class="[isAnswered(q) ? 'border-(--d-ink) bg-(--d-ink) text-(color:--d-panel)' : 'border-(--d-line-strong) hover:border-(--d-ink)', i === index && 'outline-2 outline-offset-2 outline-(--d-accent)']"
                  :aria-current="i === index ? 'step' : undefined" :aria-label="[`${t('សំណួរទី', 'Question')} ${i + 1}`, isAnswered(q) && t('បានឆ្លើយ', 'answered'), marked.has(q.id) && t('បានចំណាំ', 'marked')].filter(Boolean).join(', ')" @click="go(i)"
                >{{ i + 1 }}<Bookmark v-if="marked.has(q.id)" class="absolute -right-1 -top-1.5 h-4 w-4 text-(color:--d-accent)" fill="currentColor" aria-hidden="true" /></button>
              </div>
              <ul class="mt-5 flex flex-wrap gap-x-5 gap-y-2 text-[13px] text-(color:--d-muted)" aria-hidden="true">
                <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-(--d-ink)" />{{ t('បានឆ្លើយ', 'Answered') }}</li>
                <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm border border-(--d-line-strong)" />{{ t('មិនទាន់ឆ្លើយ', 'Not answered') }}</li>
                <li class="flex items-center gap-2"><Bookmark class="h-3.5 w-3.5 text-(color:--d-accent)" fill="currentColor" />{{ t('បានចំណាំ', 'Marked') }}</li>
              </ul>
              <button type="button" class="dash-outline mt-6 h-11 w-full text-sm" :disabled="sending" data-finish @click="ask">{{ sending ? t('កំពុងផ្ញើ…', 'Sending…') : t('បញ្ចប់ ហើយផ្ញើចម្លើយ', 'Finish and hand in') }}</button>
            </nav>
          </aside>
        </div>

        <dialog ref="confirmBox" aria-labelledby="confirm-title" class="m-auto w-[calc(100%-2rem)] max-w-sm rounded-[18px] border border-(--d-line-strong) bg-(--d-panel) p-6 text-(color:--d-ink) backdrop:bg-black/60">
          <h2 id="confirm-title" class="text-lg leading-relaxed">{{ left ? t(`នៅសល់ ${left} សំណួរមិនទាន់ឆ្លើយ`, `${left} ${left === 1 ? 'question is' : 'questions are'} not answered`) : t('ផ្ញើចម្លើយឥឡូវនេះ?', 'Hand in now?') }}</h2>
          <p v-if="marked.size" class="mt-1 text-sm leading-relaxed">{{ t(`អ្នកបានចំណាំ ${marked.size} សំណួរ ដើម្បីពិនិត្យឡើងវិញ។`, `You marked ${marked.size} to check again.`) }}</p>
          <p class="mt-1 text-sm leading-relaxed text-(color:--d-muted)">{{ left ? t('សំណួរមិនឆ្លើយ មិនបានពិន្ទុទេ។ ផ្ញើហើយ កែវិញមិនបាន។', 'They earn no points, and you cannot change anything after you hand in.') : t('ផ្ញើហើយ កែចម្លើយវិញមិនបានទេ។', 'You cannot change your answers after you hand in.') }}</p>
          <div class="mt-5 flex flex-wrap justify-end gap-3">
            <button type="button" class="dash-outline h-11 px-5 text-sm" autofocus @click="confirmBox?.close()">{{ left ? t('ត្រឡប់ទៅឆ្លើយ', 'Keep working') : t('ពិនិត្យម្ដងទៀត', 'Check again') }}</button>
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
                <li v-if="quiz.results_later">{{ t('លទ្ធផលចេញនៅពេលគ្រូផ្សាយ។', 'The result comes out when your teacher publishes it.') }}</li>
                <li v-if="quiz.due_at">{{ quiz.closes ? t(`បិទនៅ ${formatMoment(quiz.due_at, true)}`, `Closes ${formatMoment(quiz.due_at, false)}`) : t(`ផុតកំណត់ ${formatMoment(quiz.due_at, true)}`, `Due ${formatMoment(quiz.due_at, false)}`) }}</li>
              </ul>
              <p v-if="startError" class="mt-4 text-sm text-(color:--d-accent)" role="alert">{{ startError }}</p>
              <button type="button" class="dash-solid mt-6 h-12 px-8 text-[15px] max-sm:w-full" :disabled="starting" data-start @click="start">{{ starting ? t('កំពុងបើក…', 'Opening…') : quiz.used ? t('ចាប់ផ្ដើមម្ដងទៀត', 'Start again') : t('ចាប់ផ្ដើម', 'Start') }}</button>
            </template>
            <div v-else-if="quiz.state === 'soon'" data-soon>
              <p class="text-[15px] leading-relaxed">{{ t(`បើកនៅ ${formatMoment(quiz.opens_at!, true)} ម៉ោងកម្ពុជា`, `Opens ${formatMoment(quiz.opens_at!, false)}, Cambodia time`) }}</p>
              <p class="mt-3 text-4xl font-light tabular-nums leading-snug" role="timer">{{ until(opensIn, km) }}</p>
              <p class="mt-1 text-[13px] leading-relaxed text-(color:--d-muted)">{{ t('ប៊ូតុង «ចាប់ផ្ដើម» នឹងបង្ហាញនៅទីនេះដោយខ្លួនឯង ពេលដល់ម៉ោង។', 'The Start button appears here by itself when it is time.') }}</p>
            </div>
            <p v-else class="text-[15px] leading-relaxed" data-shut>{{ shut }}</p>
          </div>
        </section>

        <section v-if="attempts.length" class="rounded-[18px] border border-(--d-line) bg-(--d-panel) p-5 sm:p-7">
          <h2 class="text-lg font-normal">{{ t('លើកមុនៗ', 'Earlier tries') }}</h2>
          <ul class="mt-2 divide-y divide-(--d-line)">
            <li v-for="a in attempts" :key="a.id">
              <component :is="a.score === null ? 'div' : Link" v-bind="a.score === null ? {} : { href: `/student/quizzes/scores?open=quiz-${a.id}` }" class="flex min-h-14 items-center justify-between gap-4 py-2 text-sm">
                <span>{{ t(`លើកទី ${a.number}`, `Try ${a.number}`) }}<span v-if="a.at" class="block text-[13px] text-(color:--d-muted)">{{ formatMoment(a.at, km) }}</span></span>
                <span v-if="a.score === null" class="text-(color:--d-muted)">{{ t('រង់ចាំលទ្ធផល', 'Waiting for the result') }}</span>
                <span v-else class="text-lg tabular-nums" :class="a.passed ? 'text-(color:--d-done)' : 'text-(color:--d-accent)'">{{ a.score }}%</span>
              </component>
            </li>
          </ul>
        </section>
      </template>
    </div>
  </StudentLayout>
</template>
