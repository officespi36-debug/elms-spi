<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { ArrowLeft, ArrowRight, Check, RotateCcw } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import CodeTask from '@/Components/Student/Skill/CodeTask.vue'
import HistoryTable from '@/Components/Student/Skill/HistoryTable.vue'
import LiveStatus from '@/Components/Student/Skill/LiveStatus.vue'
import LevelMark from '@/Components/Student/Skill/LevelMark.vue'
import QuestionData from '@/Components/Student/Skill/QuestionData.vue'
import QuestionBox from '@/Components/Student/Skill/QuestionBox.vue'
import ReviewPanel from '@/Components/Student/Skill/ReviewPanel.vue'
import { CodeRunner } from '@/lab/runner'
import { exerciseGlyph, glyph, problem, say, send, t, type Answer, type ExerciseHead, type Question, type Review, type Text, type Try } from '@/Components/Student/Skill/skill'

const props = defineProps<{
  exercise: ExerciseHead & { passing: number; questions: number }
  items: Question[]
  attempt: { id: number; answers: Record<number, Answer>; hints: Record<number, Text[]>; seconds: number } | null
  history: Try[]
  review: Review | null
  next: ExerciseHead | null
  answersAfter: number
}>()

const base = computed(() => `/student/skill-practice/${props.exercise.slug}`)
const attemptId = ref<number | null>(null)
const answers = ref<Record<number, Answer>>({})
const hints = ref<Record<number, Text[]>>({})
const at = ref(0)
const round = ref(0)
const tries = ref<Try[]>([])
const result = ref<Review | null>(null)
const failed = ref('')
let seconds = 0
let changed = false

const answered = (no: number) => answers.value[no] !== undefined
const current = computed(() => props.items[at.value])
const isCode = (row: Question) => row.kind === 'sql' || row.kind === 'program'
const missing = computed(() => props.items.filter(row => !answered(row.no)).map(row => row.no))

// ---- The page is used again when the student opens another exercise or another try.
watch(() => [props.exercise.slug, props.review?.id], () => {
  result.value = props.review
  tries.value = props.history
  attemptId.value = props.attempt?.id ?? null
  answers.value = { ...props.attempt?.answers }
  hints.value = { ...props.attempt?.hints }
  seconds = props.attempt?.seconds ?? 0
  changed = false
  failed.value = ''
  at.value = Math.max(0, props.items.findIndex(row => !answered(row.no)))
  round.value++
}, { immediate: true })

// ---- Time counts only while the exercise is in front of the student.
let clock = 0
const tick = () => { if (!result.value && document.visibilityState === 'visible') seconds++ }

// ---- Answers are saved a moment after they change, and when the student leaves.
let timer = 0
let saving: Promise<unknown> = Promise.resolve()
const saved = ref<'' | 'saved' | 'failed'>('')
const save = (leaving = false) => {
  window.clearTimeout(timer)
  if (!changed || result.value) return saving
  changed = false
  const slug = props.exercise.slug
  const work = send<{ attempt: number }>(`${base.value}/answers`, 'PUT', { answers: answers.value, seconds }, leaving)
    .then(row => { if (slug === props.exercise.slug) { attemptId.value = row.attempt; saved.value = 'saved' } })
    .catch(() => { changed = true; saved.value = 'failed' })
  saving = work
  return work
}
const change = (no: number, value: Answer | undefined) => {
  const next = { ...answers.value }
  if (value === undefined) delete next[no]
  else next[no] = value
  answers.value = next
  changed = true
  saved.value = ''
  window.clearTimeout(timer)
  timer = window.setTimeout(save, 900)
}
const leave = () => { if (document.visibilityState === 'hidden') save(true) }
let stopWatching = () => {}
onMounted(() => {
  clock = window.setInterval(tick, 1000)
  document.addEventListener('visibilitychange', leave)
  stopWatching = router.on('before', event => { if (event.detail.visit.method === 'get') save(true) })
})
onBeforeUnmount(() => {
  window.clearInterval(clock)
  window.clearTimeout(timer)
  document.removeEventListener('visibilitychange', leave)
  stopWatching()
})

// ---- Hints come from the server one at a time, and each one is noted.
const asking = ref(false)
const shownHints = computed(() => hints.value[current.value.no] ?? [])
const askHint = async () => {
  if (asking.value) return
  asking.value = true
  failed.value = ''
  const no = current.value.no
  try {
    const row = await send<{ attempt: number; hints: Text[] }>(`${base.value}/hint`, 'POST', { no, seconds })
    attemptId.value = row.attempt
    hints.value = { ...hints.value, [no]: row.hints }
  } catch (error) { failed.value = problem(error) } finally { asking.value = false }
}

const panel = ref<HTMLElement | null>(null)
const go = async (to: number) => {
  save()
  failed.value = ''
  at.value = to
  await nextTick()
  panel.value?.focus({ preventScroll: true })
}

// One for the whole page, so a language is loaded once.
const runner = new CodeRunner()
watch(() => props.exercise.slug, () => {
  const language = props.items.find(row => row.kind === 'program')?.language
  if (language) runner.warm(language)
}, { immediate: true })
onBeforeUnmount(() => runner.dispose())

// ---- Sending and trying again
const task = ref<InstanceType<typeof CodeTask>[]>([])
const sending = ref(false)
const submit = async () => {
  if (sending.value) return
  sending.value = true
  failed.value = ''
  try {
    for (const row of task.value) await row.finish()
    window.clearTimeout(timer)
    await saving
    const row = await send<{ review: Review; history: Try[] }>(`${base.value}/submit`, 'POST', { attempt: attemptId.value, answers: answers.value, seconds })
    changed = false
    attemptId.value = null
    tries.value = row.history
    result.value = row.review
    await nextTick()
    window.scrollTo({ top: 0 })
    document.querySelector<HTMLElement>('[data-result-title]')?.focus({ preventScroll: true })
  } catch (error) { failed.value = problem(error) } finally { sending.value = false }
}
const again = async () => {
  // A try that is already open goes on as it was.
  if (props.review && props.attempt) return router.visit(base.value)
  const code = Object.fromEntries((result.value?.items ?? [])
    .filter(row => row.answer && ['sql', 'program'].includes(props.items.find(item => item.no === row.no)?.kind ?? ''))
    .map(row => [row.no, typeof row.answer === 'string' ? row.answer : { code: (row.answer as { code: string }).code, outputs: [] }]))
  answers.value = code
  hints.value = {}
  attemptId.value = null
  seconds = 0
  saved.value = ''
  changed = false
  at.value = 0
  round.value++
  result.value = null
  if (window.location.search) window.history.replaceState(window.history.state, '', base.value)
  await nextTick()
  window.scrollTo({ top: 0 })
  panel.value?.focus({ preventScroll: true })
}
</script>

<template>
  <StudentLayout :title="say(exercise.title)">
    <div class="mx-auto w-full max-w-[1240px] min-w-0 pb-24 text-(color:--d-ink) notranslate" translate="no">
      <Link href="/student/skill-practice" class="inline-flex min-h-11 items-center gap-2 text-sm text-(color:--d-muted) hover:text-(color:--d-ink)"><ArrowLeft class="size-4" aria-hidden="true" />{{ t('លំហាត់ទាំងអស់', 'All exercises') }}</Link>
      <header class="flex min-w-0 items-center gap-4 pb-6 pt-1">
        <img :src="exerciseGlyph(exercise)" alt="" width="56" height="56" class="size-11 shrink-0 sm:size-14" />
        <div class="min-w-0">
          <h1 class="truncate text-[24px] font-light leading-[1.5] sm:text-[34px]" :title="say(exercise.title)">{{ say(exercise.title) }}</h1>
          <p class="flex flex-wrap items-center gap-x-5 gap-y-1 text-sm text-(color:--d-muted)"><LevelMark :level="exercise.level" /><span>{{ t(`${exercise.questions} សំណួរ`, `${exercise.questions} questions`) }}</span><span>{{ t(`${exercise.minutes} នាទី`, `${exercise.minutes} min`) }}</span><span>{{ exercise.xp }} XP</span></p>
        </div>
      </header>

      <div class="grid items-start gap-6" :class="result && 'lg:grid-cols-[minmax(0,1fr)_300px]'">
        <div class="min-w-0">
          <template v-if="result">
            <ReviewPanel :review="result" :questions="items" :passing="exercise.passing" :answers-after="answersAfter" />
            <div class="mt-5 flex flex-wrap gap-3">
              <button type="button" class="h-12 cursor-pointer px-6 text-[15px]" :class="result.passed ? 'dash-outline' : 'dash-solid'" data-again @click="again"><RotateCcw class="size-4" aria-hidden="true" />{{ t('ធ្វើម្តងទៀត', 'Try again') }}</button>
              <Link v-if="next" :href="`/student/skill-practice/${next.slug}`" class="h-12 max-w-full px-6 text-[15px]" :class="result.passed ? 'dash-solid' : 'dash-outline'" data-next-exercise><span class="truncate">{{ t('បន្ទាប់៖ ', 'Next: ') }}{{ say(next.title) }}</span><ArrowRight class="size-4 shrink-0" aria-hidden="true" /></Link>
            </div>
          </template>

          <section v-else class="rounded-[28px] border border-(--d-line) bg-(--d-panel)" data-practice>
            <nav class="flex flex-wrap items-center gap-2 border-b border-(--d-line) px-5 py-4 sm:px-8" :aria-label="t('សំណួរ', 'Questions')">
              <button v-for="(row, i) in items" :key="row.no" type="button" class="step" :class="[i === at && 'is-on', answered(row.no) && 'is-done']" :aria-current="i === at ? 'step' : undefined" :aria-label="t(`សំណួរទី ${row.no}${answered(row.no) ? ' បានឆ្លើយ' : ''}`, `Question ${row.no}${answered(row.no) ? ', answered' : ''}`)" :data-go="row.no" @click="go(i)">{{ row.no }}<Check v-if="answered(row.no)" class="tick" aria-hidden="true" /></button>
              <span class="ml-auto text-[13px]" :class="saved === 'failed' ? 'text-[#c22744] dark:text-[#ff8b9c]' : 'text-(color:--d-muted)'" role="status" data-saved>{{ saved === 'saved' ? t('បានរក្សាទុក', 'Saved') : saved === 'failed' ? t('មិនទាន់រក្សាទុក', 'Not saved yet') : '' }}</span>
            </nav>
            <!-- The question and what it gives on one side, the answer on the other. -->
            <div ref="panel" tabindex="-1" class="grid outline-none xl:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
              <div class="min-w-0 p-5 max-xl:pb-0 sm:p-8 xl:border-r xl:border-(--d-line)">
                <p class="text-sm text-(color:--d-muted)">{{ t(`សំណួរទី ${at + 1} ក្នុង ${items.length}`, `Question ${at + 1} of ${items.length}`) }}</p>
                <h2 class="mt-1 text-[18px] font-medium leading-[1.8] sm:text-[20px]" data-prompt>{{ say(current.prompt) }}</h2>
                <QuestionData v-if="isCode(current)" :key="current.no" :question="current" class="mt-5" />
                <div v-if="current.hints" class="mt-5">
                  <ul v-if="shownHints.length" class="mb-3 space-y-3 rounded-xl border border-(--d-paper-line) px-4 py-4" aria-live="polite" data-hints>
                    <li v-for="(row, i) in shownHints" :key="i" class="flex items-start gap-3 text-[15px] leading-relaxed"><img :src="glyph('hint')" alt="" width="22" height="22" class="mt-0.5 size-[22px] shrink-0" />{{ say(row) }}</li>
                  </ul>
                  <LiveStatus v-if="asking" class="min-h-11" :text="t('កំពុងរកជំនួយ', 'Finding a hint')" />
                  <button v-else-if="shownHints.length < current.hints" type="button" class="inline-flex min-h-11 cursor-pointer items-center gap-2.5 text-[15px] text-(color:--d-ink) underline-offset-4 hover:underline" data-hint @click="askHint"><img :src="glyph('hint')" alt="" width="22" height="22" class="size-[22px]" />{{ shownHints.length ? t('ជំនួយមួយទៀត', 'Another hint') : t('បង្ហាញជំនួយ', 'Show a hint') }}<span class="text-[13px] text-(color:--d-muted)">−10% XP</span></button>
                </div>
              </div>
              <div class="min-w-0 self-start p-5 sm:p-8 xl:sticky xl:top-20">
                <!-- Code stays in place when the student looks at another question. -->
                <template v-for="(row, i) in items" :key="`${round}-${row.no}`">
                  <CodeTask v-if="isCode(row)" v-show="i === at" ref="task" :slug="exercise.slug" :question="row" :runner="runner" :model-value="(answers[row.no] as string | { code: string; outputs: string[] } | undefined)" @update:model-value="change(row.no, $event)" />
                  <QuestionBox v-else-if="i === at" :question="row" :model-value="answers[row.no]" @update:model-value="change(row.no, $event)" />
                </template>
                <LiveStatus v-if="sending" class="mt-5" :text="t('កំពុងពិនិត្យចម្លើយរបស់អ្នក', 'Checking your answers')" />
                <p v-if="failed" class="mt-5 text-[15px] leading-relaxed text-[#c22744] dark:text-[#ff8b9c]" role="alert">{{ failed }}</p>
              </div>
            </div>
            <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-(--d-line) px-5 py-4 sm:px-8">
              <button type="button" class="dash-outline h-12 cursor-pointer px-5 text-[15px]" :class="at === 0 && 'invisible'" data-prev @click="go(at - 1)"><ArrowLeft class="size-4" aria-hidden="true" />{{ t('មុន', 'Back') }}</button>
              <button v-if="at < items.length - 1" type="button" class="dash-solid h-12 cursor-pointer px-6 text-[15px]" data-next @click="go(at + 1)">{{ t('បន្ទាប់', 'Next') }}<ArrowRight class="size-4" aria-hidden="true" /></button>
              <div v-else class="flex flex-wrap items-center justify-end gap-x-4 gap-y-2">
                <span v-if="missing.length" class="text-sm text-(color:--d-muted)" data-missing>{{ t(`មិនទាន់ឆ្លើយ៖ ${missing.join(', ')}`, `Not answered: ${missing.join(', ')}`) }}</span>
                <button type="button" class="dash-solid h-12 cursor-pointer px-6 text-[15px]" :disabled="sending || missing.length === items.length" data-submit @click="submit">{{ t('បញ្ជូនចម្លើយ', 'Submit answers') }}</button>
              </div>
            </footer>
          </section>
        </div>

        <aside v-if="tries.length" class="min-w-0">
          <h2 class="pb-3 text-lg font-normal leading-relaxed">{{ t('ប្រវត្តិធ្វើលំហាត់', 'Your tries') }}</h2>
          <HistoryTable :rows="tries" :current="result?.id" />
        </aside>
      </div>
    </div>
  </StudentLayout>
</template>

<style scoped>
.step { position: relative; display: grid; width: 44px; height: 44px; place-items: center; border: 1px solid var(--d-line-strong); border-radius: 999px; font-size: 15px; font-variant-numeric: tabular-nums; color: var(--d-muted); cursor: pointer; }
.step:hover { border-color: var(--d-ink); color: var(--d-ink); }
.step.is-done { border-color: var(--d-done); color: var(--d-ink); }
.step.is-on { border-color: var(--d-accent); color: var(--d-ink); box-shadow: inset 0 0 0 1px var(--d-accent); }
.tick { position: absolute; right: -5px; top: -5px; width: 16px; height: 16px; border-radius: 999px; background: var(--d-done); padding: 3px; color: var(--d-panel); stroke-width: 4; }
</style>
