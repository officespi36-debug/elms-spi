<script setup lang="ts">
import { computed, defineAsyncComponent, ref, watch } from 'vue'
import { Check, Play, Square, X } from 'lucide-vue-next'
import type { CodeRunner, RunEnd } from '@/lab/runner'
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
const printed = ref('')
const wrote = ref('')
const tests = ref<boolean[] | null>(null)

// A changed program has not been run yet, so its old output no longer counts.
watch(code, value => {
  tests.value = null
  sql.value = null
  answer.value = isSql.value ? value : value.trim() && value !== props.question.starter ? { code: value, outputs: [] } : undefined
})

const LIMIT = 4000

const ending = (end: RunEnd) => ({
  timeout: t('កម្មវិធីដំណើរការលើស ១០ វិនាទី។ ពិនិត្យថា loop បញ្ចប់ឬអត់។', 'The program ran for more than 10 seconds. Check that the loop ends.'),
  stopped: t('បានបញ្ឈប់។', 'Stopped.'),
  'load-failed': t('មិនអាចផ្ទុកភាសានេះបានទេ។ សូមពិនិត្យអ៊ីនធឺណិត។', 'This language could not be loaded. Check your connection.'),
  exit: '',
})[end.reason]

/** Runs the program once for each test. False when it could not be finished. */
async function runProgram(): Promise<boolean> {
  const source = code.value
  const outputs: string[] = []
  printed.value = ''
  wrote.value = ''
  for (const [index, input] of (props.question.inputs ?? ['']).entries()) {
    let out = ''
    let errors = ''
    const end = await props.runner.run(props.question.language!, source, input, (text, error) => {
      if (error) errors += text
      else out += text
      if (index === 0) {
        printed.value = out.slice(0, LIMIT)
        wrote.value = errors.slice(0, LIMIT)
      }
    })
    if (end.reason !== 'exit') {
      failed.value = ending(end)
      if (end.reason !== 'timeout') return false
    }
    if (errors && !wrote.value) wrote.value = errors.slice(0, LIMIT)
    outputs.push(out.slice(0, LIMIT))
    if (end.reason === 'timeout') break
  }
  answer.value = { code: source, outputs }
  return true
}

async function run() {
  if (busy.value) return
  busy.value = true
  failed.value = ''
  sql.value = null
  tests.value = null
  try {
    if (isSql.value) {
      sql.value = await send<SqlResult>(`/student/skill-practice/${props.slug}/check`, 'POST', { no: props.question.no, answer: code.value })
    } else if (await runProgram()) {
      tests.value = (await send<{ tests: boolean[] }>(`/student/skill-practice/${props.slug}/check`, 'POST', { no: props.question.no, answer: answer.value })).tests
    }
  } catch (error) { failed.value = problem(error) } finally { busy.value = false }
}
/** Before the answers are sent: a program that was changed after its last run is run again. */
async function finish() {
  if (!isSql.value && answer.value && typeof answer.value === 'object' && !answer.value.outputs.length) await runProgram()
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
const show = (value: unknown) => (value === null ? 'NULL' : String(value))
</script>

<template>
  <div class="space-y-4">
    <details v-if="question.tables" class="group" open>
      <summary class="inline-flex min-h-11 cursor-pointer items-center text-sm text-(color:--d-muted) hover:text-(color:--d-ink)">{{ t('តារាងទិន្នន័យ', 'Data tables') }}</summary>
      <div class="flex flex-wrap gap-4 pt-1">
        <div v-for="table in question.tables" :key="table.name" class="max-w-full overflow-x-auto rounded-xl border border-(--d-line)">
          <table class="grid-table">
            <caption class="border-b border-(--d-line) px-3 py-2 text-left font-mono text-[13px] text-(color:--d-ink)">{{ table.name }}</caption>
            <thead><tr><th v-for="name in table.columns" :key="name" scope="col">{{ name }}</th></tr></thead>
            <tbody><tr v-for="(row, i) in table.rows" :key="i"><td v-for="(value, j) in row" :key="j">{{ show(value) }}</td></tr></tbody>
          </table>
        </div>
      </div>
    </details>
    <dl v-else class="grid gap-3 sm:grid-cols-2">
      <div v-if="question.inputs?.[0]" class="rounded-xl bg-(--d-raised) px-4 py-3"><dt class="text-[13px] text-(color:--d-muted)">{{ t('ឧទាហរណ៍ទិន្នន័យចូល', 'Example input') }}</dt><dd class="whitespace-pre-wrap font-mono text-sm leading-relaxed">{{ question.inputs[0].trim() }}</dd></div>
      <div class="rounded-xl bg-(--d-raised) px-4 py-3"><dt class="text-[13px] text-(color:--d-muted)">{{ t('លទ្ធផលត្រូវបង្ហាញ', 'Expected output') }}</dt><dd class="whitespace-pre-wrap font-mono text-sm leading-relaxed">{{ question.example }}</dd></div>
    </dl>

    <div class="overflow-hidden rounded-xl border border-(--d-line-strong)">
      <div class="flex h-14 items-center justify-between gap-3 border-b border-(--d-line) bg-(--d-raised) pl-4 pr-2">
        <span class="font-mono text-[13px] text-(color:--d-muted)">{{ languageName }}</span>
        <button v-if="busy && !isSql" type="button" class="dash-outline h-10 cursor-pointer px-4 text-sm" data-stop @click="runner.stop()"><Square class="size-3.5" fill="currentColor" aria-hidden="true" />{{ t('បញ្ឈប់', 'Stop') }}</button>
        <button v-else type="button" class="dash-outline h-10 cursor-pointer px-4 text-sm" :disabled="busy" data-run @click="run"><Play class="size-3.5" fill="currentColor" aria-hidden="true" />{{ t('ដំណើរការ', 'Run') }}</button>
      </div>
      <div class="h-60 bg-(--d-panel)"><CodeEditor v-model="code" wrap :language="monacoName" :label="t('កន្លែងសរសេរកូដ', 'Code editor')" @run="run" /></div>
    </div>

    <div aria-live="polite" class="space-y-3">
      <p v-if="busy && !isSql && !printed" class="text-sm text-(color:--d-muted)">{{ t('កំពុងដំណើរការ… លើកដំបូងត្រូវទាញយកភាសាបន្តិច។', 'Running… the first time the language is downloaded.') }}</p>
      <p v-if="failed" class="text-[15px] leading-relaxed text-[#c22744] dark:text-[#ff8b9c]" role="alert">{{ failed }}</p>
      <p v-if="verdict" class="flex items-start gap-2 text-[15px] leading-relaxed" :class="right ? 'text-(color:--d-done)' : 'text-[#c22744] dark:text-[#ff8b9c]'" data-verdict><component :is="right ? Check : X" class="mt-1 size-4 shrink-0" aria-hidden="true" /><span class="min-w-0 break-words">{{ verdict }}</span></p>
      <ul v-if="tests && tests.length > 1" class="flex flex-wrap gap-x-5 gap-y-1 text-sm text-(color:--d-muted)" data-tests>
        <li v-for="(good, i) in tests" :key="i" class="inline-flex items-center gap-1.5"><component :is="good ? Check : X" class="size-4" :class="good ? 'text-(color:--d-done)' : 'text-[#c22744] dark:text-[#ff8b9c]'" aria-hidden="true" />{{ t('តេស្ត', 'Test') }} {{ i + 1 }}<span class="sr-only">{{ good ? t('ជាប់', 'passed') : t('ធ្លាក់', 'failed') }}</span></li>
      </ul>
      <div v-if="printed || wrote" class="rounded-xl bg-(--d-raised) px-4 py-3">
        <p class="text-[13px] text-(color:--d-muted)">{{ t('លទ្ធផលកម្មវិធី', 'Your output') }}</p>
        <pre class="max-h-60 overflow-auto whitespace-pre-wrap break-words font-mono text-sm leading-relaxed" data-output>{{ printed }}<span v-if="wrote" class="text-[#c22744] dark:text-[#ff8b9c]">{{ wrote }}</span></pre>
      </div>
      <div v-if="sql && 'rows' in sql" class="max-w-full overflow-x-auto rounded-xl border border-(--d-line)" data-result>
        <table class="grid-table">
          <caption class="border-b border-(--d-line) px-3 py-2 text-left text-[13px] text-(color:--d-muted)">{{ t(`លទ្ធផលរបស់អ្នក ៖ ${sql.rows.length} ជួរដេក`, `Your result: ${sql.rows.length} ${sql.rows.length === 1 ? 'row' : 'rows'}`) }}</caption>
          <thead><tr><th v-for="(name, i) in sql.columns" :key="i" scope="col">{{ name }}</th></tr></thead>
          <tbody><tr v-for="(row, i) in sql.rows" :key="i"><td v-for="(value, j) in row" :key="j">{{ show(value) }}</td></tr></tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<style scoped>
.grid-table { min-width: 100%; border-collapse: collapse; font-size: 14px; }
.grid-table th { padding: 8px 14px; text-align: left; font-weight: 500; color: var(--d-muted); white-space: nowrap; }
.grid-table td { padding: 6px 14px; border-top: 1px solid var(--d-line); white-space: nowrap; font-variant-numeric: tabular-nums; }
</style>
