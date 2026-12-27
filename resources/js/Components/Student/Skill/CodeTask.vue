<script setup lang="ts">
import { computed, defineAsyncComponent, ref, watch } from 'vue'
import { Check, Footprints, Play, Square, X } from 'lucide-vue-next'
import type { CodeRunner, RunEnd } from '@/lab/runner'
import { canTrace, traceProgram, type Trace } from '@/lab/trace'
import LiveStatus from './LiveStatus.vue'
import ResultTable from './ResultTable.vue'
import Simulator, { type QueryStep } from './Simulator.vue'
import { problem, send, t, type Question } from './skill'

const CodeEditor = defineAsyncComponent(() => import('@/Components/Student/Lab/CodeEditor.vue'))

const props = defineProps<{ slug: string; question: Question; runner: CodeRunner }>()
const answer = defineModel<{ code: string; outputs: string[] } | string | undefined>()

type SqlResult = { columns: string[]; rows: unknown[][]; difference: string | null } | { error: string; detail: string }
const isSql = computed(() => props.question.kind === 'sql')
const saved = () => (typeof answer.value === 'string' ? answer.value : answer.value?.code)
const code = ref(saved() ?? props.question.starter ?? '')
const language = computed(() => (isSql.value ? 'sql' : props.question.language!))
const languageName = computed(() => ({ sql: 'SQL', python: 'Python', c: 'C', javascript: 'JavaScript', php: 'PHP' })[language.value])
const monacoName = computed(() => (language.value === 'c' ? 'cpp' : language.value))

const busy = ref(false)
const failed = ref('')
const sql = ref<SqlResult | null>(null)
const wrote = ref('')
const outputs = ref<string[]>([])
const status = ref('')
const simulation = ref<{ code: string; trace?: Trace; query?: QueryStep[] } | null>(null)
const tests = ref<boolean[] | null>(null)

// A changed program has not been run yet, so its old output no longer counts.
watch(code, value => {
  tests.value = null
  sql.value = null
  outputs.value = []
  wrote.value = ''
  simulation.value = null
  answer.value = isSql.value ? value : value.trim() && value !== props.question.starter ? { code: value, outputs: [] } : undefined
})

const LIMIT = 4000
const changed = () => !!code.value.trim() && code.value !== props.question.starter
const pause = (ms: number) => new Promise(resolve => window.setTimeout(resolve, ms))
/** Keeps the words on the page long enough to be read, also when the work is very quick. */
async function working<T>(work: () => Promise<T>): Promise<T> {
  busy.value = true
  failed.value = ''
  try { return (await Promise.all([work(), pause(450)]))[0] } finally {
    busy.value = false
    status.value = ''
  }
}

const ending = (end: RunEnd) => ({
  timeout: t('កម្មវិធីដំណើរការលើស ១០ វិនាទី។ ពិនិត្យថា loop បញ្ចប់ឬអត់។', 'The program ran for more than 10 seconds. Check that the loop ends.'),
  stopped: t('បានបញ្ឈប់។', 'Stopped.'),
  'load-failed': t('មិនអាចផ្ទុកភាសានេះបានទេ។ សូមពិនិត្យអ៊ីនធឺណិត។', 'This language could not be loaded. Check your connection.'),
  exit: '',
})[end.reason]

/** Runs the program once for each test. False when it could not be finished. */
async function runProgram(): Promise<boolean> {
  const source = code.value
  const inputs = props.question.inputs ?? ['']
  const all: string[] = []
  wrote.value = ''
  outputs.value = []
  status.value = t(`កំពុងរៀបចំ ${languageName.value}`, `Getting ${languageName.value} ready`)
  for (const [index, input] of inputs.entries()) {
    let out = ''
    let errors = ''
    props.runner.onBegin = () => { status.value = t(`កំពុងដំណើរការតេស្ត ${index + 1} ក្នុង ${inputs.length}`, `Running test ${index + 1} of ${inputs.length}`) }
    const end = await props.runner.run(props.question.language!, source, input, (text, error) => {
      if (error) errors += text
      else out += text
    })
    if (errors && !wrote.value) wrote.value = errors.slice(0, LIMIT)
    if (end.reason !== 'exit') {
      failed.value = ending(end)
      if (end.reason !== 'timeout') return false
    }
    all.push(out.slice(0, LIMIT))
    if (end.reason === 'timeout') break
  }
  outputs.value = all
  if (changed()) answer.value = { code: source, outputs: all }
  return true
}

const run = () => {
  if (busy.value) return
  sql.value = null
  tests.value = null
  simulation.value = null
  return working(async () => {
    try {
      if (isSql.value) {
        status.value = t('កំពុងដំណើរការ query', 'Running your query')
        sql.value = await send<SqlResult>(`/student/skill-practice/${props.slug}/check`, 'POST', { no: props.question.no, answer: code.value })
      } else if (await runProgram()) {
        status.value = t('កំពុងពិនិត្យលទ្ធផល', 'Checking the results')
        tests.value = (await send<{ tests: boolean[] }>(`/student/skill-practice/${props.slug}/check`, 'POST', { no: props.question.no, answer: { code: code.value, outputs: outputs.value } })).tests
      }
    } catch (error) { failed.value = problem(error) }
  })
}
const simulate = () => {
  if (busy.value) return
  simulation.value = null
  sql.value = null
  tests.value = null
  const source = code.value
  return working(async () => {
    try {
      status.value = t('កំពុងរៀបចំស៊ីមុយឡាទ័រ', 'Preparing the simulator')
      if (isSql.value) {
        if (!source.trim()) { sql.value = { error: 'empty', detail: '' }; return }
        const row = await send<{ steps: QueryStep[] } | { error: string; detail: string }>(`/student/skill-practice/${props.slug}/steps`, 'POST', { no: props.question.no, answer: source })
        if ('error' in row) sql.value = row
        else simulation.value = { code: source, query: row.steps }
        return
      }
      props.runner.onBegin = () => { status.value = t('កំពុងតាមដានកូដម្តងមួយបន្ទាត់', 'Following the code line by line') }
      const row = await traceProgram(props.runner, props.question.language!, source, props.question.inputs?.[0] ?? '')
      if ('reason' in row) failed.value = ending(row)
      else simulation.value = { code: source, trace: row }
    } catch (error) { failed.value = problem(error) }
  })
}
/** Before the answers are sent: a program that was changed after its last run is run again. */
async function finish() {
  if (!isSql.value && answer.value && typeof answer.value === 'object' && !answer.value.outputs.length) await working(runProgram)
}
defineExpose({ finish })

const right = computed(() => (sql.value ? 'difference' in sql.value && sql.value.difference === null : tests.value ? tests.value.every(Boolean) : null))
const verdict = computed(() => {
  if (sql.value && 'error' in sql.value) {
    return {
      empty: t('សូមសរសេរ query ជាមុនសិន។', 'Write a query first.'),
      long: t('Query វែងពេក។', 'The query is too long.'),
      select_only: t('អាចដំណើរការតែ SELECT មួយប៉ុណ្ណោះក្នុងម្តង។', 'Only one SELECT can be run at a time.'),
      heavy: t('Query នេះភ្ជាប់តារាងច្រើនពេក។', 'This query joins too many tables.'),
      function: t(`លំហាត់នេះមិនប្រើ ${sql.value.detail}() ទេ។`, `${sql.value.detail}() is not used in this exercise.`),
      rows: t('លទ្ធផលលើស ១០០ ជួរដេក។ ពិនិត្យលក្ខខណ្ឌ JOIN។', 'More than 100 rows came back. Check the JOIN condition.'),
      sql: t('SQL មានកំហុស៖ ', 'SQL error: ') + sql.value.detail,
    }[sql.value.error] ?? sql.value.error
  }
  if (sql.value) {
    return sql.value.difference === null ? t('ត្រឹមត្រូវ!', 'Correct!') : {
      columns: t('ចំនួនជួរឈរមិនត្រូវទេ។ ពិនិត្យអ្វីដែលអ្នក SELECT។', 'The number of columns is different. Check what you SELECT.'),
      rows: t('ចំនួនជួរដេកមិនត្រូវទេ។ ពិនិត្យលក្ខខណ្ឌ។', 'The number of rows is different. Check the condition.'),
      values: t('ចំនួនជួរដេកត្រូវហើយ ប៉ុន្តែតម្លៃខ្លះខុស។', 'The number of rows is right, but some values are different.'),
      order: t('ទិន្នន័យត្រូវហើយ ប៉ុន្តែលំដាប់មិនទាន់ត្រូវ។', 'The data is right, but the order is not.'),
    }[sql.value.difference]
  }
  if (!tests.value) return ''
  const done = tests.value.filter(Boolean).length
  return right.value ? t('ត្រឹមត្រូវគ្រប់តេស្ត!', 'Every test passed!') : t(`ជាប់ ${done} ក្នុង ${tests.value.length} តេស្ត`, `${done} of ${tests.value.length} tests passed`)
})
// The most common first mistake: the program calculates but never prints.
const silent = computed(() => !!tests.value && !right.value && !wrote.value && outputs.value.every(text => !text.trim()))
const printer = computed(() => ({ python: 'print(...)', javascript: 'console.log(...)', c: 'printf(...)' } as Record<string, string>)[language.value] ?? 'print')
const flat = (text: string | undefined) => (text ?? '').trim().split('\n').join(' ⏎ ')
</script>

<template>
  <div class="space-y-4">
    <details v-if="question.tables" class="group" open>
      <summary class="inline-flex min-h-11 cursor-pointer items-center text-sm text-(color:--d-muted) hover:text-(color:--d-ink)">{{ t('តារាងទិន្នន័យ', 'Data tables') }}</summary>
      <div class="flex flex-wrap gap-4 pt-1">
        <ResultTable v-for="table in question.tables" :key="table.name" code :caption="table.name" :columns="table.columns" :rows="table.rows" />
      </div>
    </details>
    <dl v-else class="grid gap-3 sm:grid-cols-2">
      <div v-if="question.inputs?.[0]" class="rounded-xl bg-(--d-raised) px-4 py-3"><dt class="text-[13px] text-(color:--d-muted)">{{ t('ឧទាហរណ៍ទិន្នន័យចូល', 'Example input') }}</dt><dd class="whitespace-pre-wrap font-mono text-sm leading-relaxed">{{ question.inputs[0].trim() }}</dd></div>
      <div class="rounded-xl bg-(--d-raised) px-4 py-3"><dt class="text-[13px] text-(color:--d-muted)">{{ t('លទ្ធផលត្រូវបង្ហាញ', 'Expected output') }}</dt><dd class="whitespace-pre-wrap font-mono text-sm leading-relaxed">{{ question.example }}</dd></div>
    </dl>

    <div class="overflow-hidden rounded-xl border border-(--d-line-strong)">
      <div class="flex h-14 items-center justify-between gap-3 border-b border-(--d-line) bg-(--d-raised) pl-4 pr-2">
        <span class="font-mono text-[13px] text-(color:--d-muted)">{{ languageName }}</span>
        <div class="flex shrink-0 gap-2">
        <button v-if="isSql || canTrace(question.language!)" type="button" class="dash-outline h-10 cursor-pointer px-3 text-sm sm:px-4" :disabled="busy" data-simulate @click="simulate"><Footprints class="size-4" aria-hidden="true" />{{ t('ស៊ីមុយឡាទ័រ', 'Simulator') }}</button>
        <button v-if="busy && !isSql" type="button" class="dash-solid h-10 cursor-pointer px-3 text-sm sm:px-4" data-stop @click="runner.stop()"><Square class="size-3.5" fill="currentColor" aria-hidden="true" />{{ t('បញ្ឈប់', 'Stop') }}</button>
        <button v-else type="button" class="dash-solid h-10 cursor-pointer px-3 text-sm sm:px-4" :disabled="busy" data-run @click="run"><Play class="size-3.5" fill="currentColor" aria-hidden="true" />{{ t('ដំណើរការ', 'Run') }}</button>
        </div>
      </div>
      <div class="h-60 bg-(--d-panel)"><CodeEditor v-model="code" wrap :language="monacoName" :label="t('កន្លែងសរសេរកូដ', 'Code editor')" @run="run" /></div>
    </div>

    <div aria-live="polite" class="space-y-3">
      <LiveStatus v-if="busy" :text="status" />
      <p v-if="failed" class="text-[15px] leading-relaxed text-[#c22744] dark:text-[#ff8b9c]" role="alert">{{ failed }}</p>
      <p v-if="verdict" class="flex items-start gap-2 text-[15px] leading-relaxed" :class="right ? 'text-(color:--d-done)' : 'text-[#c22744] dark:text-[#ff8b9c]'" data-verdict><component :is="right ? Check : X" class="mt-1 size-4 shrink-0" aria-hidden="true" /><span class="min-w-0 break-words">{{ verdict }}</span></p>
      <p v-if="silent" class="text-[15px] leading-relaxed" data-silent>{{ t('កម្មវិធីរបស់អ្នកមិនទាន់បង្ហាញអ្វីទេ។ ប្រើ ', 'Your program did not print anything. Use ') }}<code class="rounded bg-(--d-raised) px-1.5 py-0.5 font-mono text-sm">{{ printer }}</code>{{ t(' ដើម្បីបង្ហាញចម្លើយ។', ' to show the answer.') }}</p>
      <pre v-if="wrote" class="max-h-60 overflow-auto whitespace-pre-wrap break-words rounded-xl bg-(--d-raised) px-4 py-3 font-mono text-sm leading-relaxed text-[#c22744] dark:text-[#ff8b9c]" data-output>{{ wrote }}</pre>
      <div v-if="tests" class="max-w-full overflow-x-auto rounded-xl border border-(--d-line)" data-tests>
        <table class="tests">
          <thead><tr><th scope="col">{{ t('តេស្ត', 'Test') }}</th><th v-if="question.inputs?.[0]" scope="col">{{ t('ទិន្នន័យចូល', 'Input') }}</th><th scope="col">{{ t('កូដអ្នកបង្ហាញ', 'Your output') }}</th><th scope="col">{{ t('លទ្ធផល', 'Result') }}</th></tr></thead>
          <tbody>
            <tr v-for="(good, i) in tests" :key="i">
              <td>{{ i + 1 }}</td>
              <td v-if="question.inputs?.[0]" class="font-mono">{{ flat(question.inputs[i]) }}</td>
              <td class="font-mono">{{ flat(outputs[i]) || '—' }}</td>
              <td><span class="inline-flex items-center gap-1.5" :class="good ? 'text-(color:--d-done)' : 'text-[#c22744] dark:text-[#ff8b9c]'"><component :is="good ? Check : X" class="size-4" aria-hidden="true" />{{ good ? t('ត្រូវ', 'Right') : t('ខុស', 'Wrong') }}</span></td>
            </tr>
          </tbody>
        </table>
      </div>
      <ResultTable v-if="sql && 'rows' in sql" data-result :caption="t(`លទ្ធផលរបស់អ្នក ៖ ${sql.rows.length} ជួរដេក`, `Your result: ${sql.rows.length} ${sql.rows.length === 1 ? 'row' : 'rows'}`)" :columns="sql.columns" :rows="sql.rows" />
    </div>
    <Simulator v-if="simulation" :code="simulation.code" :trace="simulation.trace" :query="simulation.query" :input="isSql ? '' : question.inputs?.[0]" @close="simulation = null" />
  </div>
</template>

<style scoped>
.tests { width: 100%; border-collapse: collapse; font-size: 14px; }
.tests th { padding: 8px 14px; text-align: left; font-weight: 400; font-size: 13px; color: var(--d-muted); white-space: nowrap; }
.tests td { padding: 8px 14px; border-top: 1px solid var(--d-line); font-variant-numeric: tabular-nums; }
</style>
