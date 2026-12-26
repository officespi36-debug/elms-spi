<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { useLanguage } from '@/Services/i18n'

interface Item {
  id: number
  order: number
  prompt: string
  media_url: string | null
  payload: Record<string, any>
  hint: string | null
  points: number
}

interface SubmitResult {
  completed: boolean
  score: number
  maxScore: number
  percent: number
  xpEarned: number
  passed: boolean
  results: Record<string, { correct: boolean; explanation: string | null }>
}

const props = defineProps<{
  exercise: {
    id: number
    slug: string
    title: string
    description: string | null
    type: string
    difficulty: string
    minutes: number
    xp: number
    passingPercent: number
    major: { code: string; name: string }
  }
  items: Item[]
  attempt: { id: number; answers: Record<string, any>; hintsUsed: number; status: string; startedAt: string | null; timeSpentSeconds: number }
}>()

const { currentLang } = useLanguage()
const isKm = computed(() => currentLang.value === 'km')
const answers = ref<Record<string, any>>(props.attempt.answers || {})
const currentIndex = ref(0)
const hintVisible = ref(false)
const hintedItems = ref<Set<number>>(new Set())
const hintsUsed = ref(props.attempt.hintsUsed || 0)
const submitting = ref(false)
const submitted = ref(props.attempt.status === 'completed')
const errorMessage = ref('')
const result = ref<SubmitResult | null>(null)
const resultItems = ref<Record<string, { correct: boolean; explanation: string | null }>>({})
interface RunResult {
  columns: string[]
  rows: Record<string, any>[]
  passed: boolean
  message: string
}
const runResult = ref<RunResult | null>(null)
const runError = ref('')
const running = ref(false)
const current = computed(() => props.items[currentIndex.value])
const progress = computed(() => props.items.length ? ((currentIndex.value + 1) / props.items.length) * 100 : 0)
const inputKind = computed(() => {
  const payload = current.value?.payload || {}
  if (Array.isArray(payload.options)) return 'options'
  if (Array.isArray(payload.pairs)) return 'matching'
  if (props.exercise.type === 'code') return 'code'
  return 'text'
})
const sessionStartedAtMs = Date.now()
const elapsedSeconds = () => Math.max(0, (props.attempt.timeSpentSeconds || 0) + Math.floor((Date.now() - sessionStartedAtMs) / 1000))

let saveTimer: number | undefined
watch([answers, hintsUsed], () => {
  if (submitted.value) return
  window.clearTimeout(saveTimer)
  saveTimer = window.setTimeout(async () => {
    const token = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null)?.content || ''
    try {
      const response = await fetch(`/student/skill-practice/attempts/${props.attempt.id}`, {
        method: 'PATCH',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
        body: JSON.stringify({ answers: answers.value, hints_used: hintsUsed.value, time_spent_seconds: elapsedSeconds() }),
      })
      if (!response.ok && response.status !== 409) errorMessage.value = isKm.value ? 'មិនអាចរក្សាទុកចម្លើយបានទេ។ សូមព្យាយាមម្តងទៀត។' : 'Answers could not be saved. Please try again.'
    } catch {
      errorMessage.value = isKm.value ? 'បញ្ហាក្នុងការភ្ជាប់។ ចម្លើយនឹងរក្សាទុកម្តងទៀតដោយស្វ័យប្រវត្តិ។' : 'Connection issue. Answers will be saved again automatically.'
    }
  }, 700)
}, { deep: true })

onBeforeUnmount(() => window.clearTimeout(saveTimer))

const submit = async () => {
  if (submitting.value || submitted.value || props.items.length === 0) return
  submitting.value = true
  errorMessage.value = ''
  window.clearTimeout(saveTimer)
  const token = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null)?.content || ''
  try {
    const response = await fetch(`/student/skill-practice/attempts/${props.attempt.id}/submit`, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
      body: JSON.stringify({ answers: answers.value, hints_used: hintsUsed.value, time_spent_seconds: elapsedSeconds() }),
    })
    const data = await response.json().catch(() => ({}))
    if (!response.ok) {
      errorMessage.value = response.status === 409
        ? (isKm.value ? 'លំហាត់នេះត្រូវបានបញ្ជូនរួចហើយ។' : 'This exercise was already submitted.')
        : (data.message || (isKm.value ? 'មិនអាចបញ្ជូនលំហាត់បានទេ។ សូមសាកល្បងម្តងទៀត។' : 'The exercise could not be submitted. Please try again.'))
      return
    }
    result.value = data as SubmitResult
    resultItems.value = data.results || {}
    submitted.value = true
  } catch {
    errorMessage.value = isKm.value ? 'បញ្ហាក្នុងការភ្ជាប់។ សូមព្យាយាមបញ្ជូនម្តងទៀត។' : 'Connection issue. Please try submitting again.'
  } finally {
    submitting.value = false
  }
}

const setMatching = (itemId: number, left: string, right: string) => {
  const existing = { ...(answers.value[itemId] || {}) }
  existing[left] = right
  answers.value[itemId] = existing
}

const runCode = async () => {
  if (running.value || submitted.value || !current.value) return
  const code = typeof answers.value[current.value.id] === 'string' ? answers.value[current.value.id] : ''
  if (!code.trim()) {
    runError.value = isKm.value ? 'សូមសរសេរ SQL មុននឹងរត់។' : 'Write your SQL before running it.'
    return
  }
  running.value = true
  runError.value = ''
  runResult.value = null
  const token = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null)?.content || ''
  try {
    const response = await fetch(`/student/skill-practice/attempts/${props.attempt.id}/run`, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
      body: JSON.stringify({ item_id: current.value.id, code }),
    })
    const data = await response.json().catch(() => ({}))
    if (!response.ok) {
      runError.value = data.message || (isKm.value ? 'SQL មានបញ្ហា។ សូមពិនិត្យឡើងវិញ។' : 'The SQL could not run. Please check it.')
      return
    }
    runResult.value = data as RunResult
  } catch {
    runError.value = isKm.value ? 'បញ្ហាក្នុងការភ្ជាប់។ សូមព្យាយាមម្តងទៀត។' : 'Connection issue. Please try again.'
  } finally {
    running.value = false
  }
}

const toggleHint = () => {
  hintVisible.value = !hintVisible.value
  if (hintVisible.value && current.value?.hint && !hintedItems.value.has(current.value.id)) {
    hintedItems.value.add(current.value.id)
    hintsUsed.value++
  }
}

const goBack = () => {
  if (currentIndex.value > 0) {
    currentIndex.value--
    hintVisible.value = false
  }
}
const goNext = () => {
  if (currentIndex.value < props.items.length - 1) {
    currentIndex.value++
    hintVisible.value = false
  }
}
</script>

<template>
  <StudentLayout :title="exercise.title">
    <div class="max-w-5xl mx-auto space-y-5">
      <div class="rounded-3xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-5">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
          <div>
            <p class="text-xs font-bold text-violet-600 dark:text-violet-300">{{ exercise.major.code }} • {{ exercise.major.name }}</p>
            <h1 class="mt-1 text-xl font-black text-slate-900 dark:text-white">{{ exercise.title }}</h1>
            <p v-if="exercise.description" class="mt-1 text-sm text-slate-500">{{ exercise.description }}</p>
          </div>
          <button type="button" @click="router.visit('/student/skill-practice')" class="rounded-xl border border-slate-200 dark:border-student-line px-4 py-2 text-sm font-bold text-slate-600 dark:text-slate-300">
            {{ isKm ? 'ចាកចេញ' : 'Exit practice' }}
          </button>
        </div>
        <template v-if="items.length">
          <div class="mt-4 h-2 rounded-full bg-slate-100 dark:bg-student-raised overflow-hidden">
            <div class="h-full rounded-full bg-violet-600 transition-all" :style="{ width: `${progress}%` }"></div>
          </div>
          <p class="mt-2 text-xs text-slate-500">{{ isKm ? `សំណួរទី ${currentIndex + 1} / ${items.length}` : `Question ${currentIndex + 1} / ${items.length}` }}</p>
        </template>
      </div>

      <div v-if="current" class="rounded-3xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-5 md:p-6">
        <div class="flex items-start justify-between gap-3">
          <h2 class="text-lg font-black text-slate-900 dark:text-white">{{ current.prompt }}</h2>
          <span class="shrink-0 rounded-full bg-sky-50 dark:bg-sky-500/10 px-2.5 py-1 text-xs font-bold text-sky-700 dark:text-sky-300">{{ current.points }} {{ isKm ? 'ពិន្ទុ' : 'points' }}</span>
        </div>

        <img v-if="current.media_url" :src="current.media_url" :alt="isKm ? 'រូបភាពលំហាត់' : 'Exercise image'" class="mt-4 max-h-96 w-full rounded-2xl object-contain bg-slate-100 dark:bg-student-canvas" />

        <div v-if="inputKind === 'options'" class="mt-5 grid gap-2">
          <button
            v-for="option in current.payload.options"
            :key="option"
            type="button"
            :disabled="submitted"
            @click="answers[current.id] = option"
            class="rounded-xl border px-4 py-3 text-left text-sm font-bold transition disabled:cursor-default"
            :class="answers[current.id] === option ? 'border-violet-500 bg-violet-50 dark:bg-violet-500/10 text-violet-700 dark:text-violet-300' : 'border-slate-200 dark:border-student-line text-slate-700 dark:text-slate-300'"
          >{{ option }}</button>
        </div>

        <div v-else-if="inputKind === 'matching'" class="mt-5 space-y-3">
          <div v-for="pair in current.payload.pairs" :key="pair[0]" class="grid grid-cols-1 sm:grid-cols-[1fr_1fr] gap-2 items-center">
            <span class="rounded-xl border border-slate-200 dark:border-student-line px-3 py-2 text-sm font-bold text-slate-800 dark:text-slate-200">{{ pair[0] }}</span>
            <select :aria-label="pair[0]" :value="(answers[current.id] || {})[pair[0]]" :disabled="submitted" @change="setMatching(current.id, pair[0], ($event.target as HTMLSelectElement).value)" class="rounded-xl border border-slate-200 dark:border-student-line bg-slate-50 dark:bg-student-canvas px-3 py-2 text-sm text-slate-900 dark:text-white disabled:opacity-60">
              <option value="">{{ isKm ? 'ជ្រើសរើស' : 'Choose an answer' }}</option>
              <option v-for="option in current.payload.pairs.map((p: string[]) => p[1])" :key="option" :value="option">{{ option }}</option>
            </select>
          </div>
        </div>

        <div v-else-if="inputKind === 'code'" class="mt-5">
          <textarea :aria-label="isKm ? 'ចម្លើយរបស់អ្នក' : 'Your answer'" v-model="answers[current.id]" :disabled="submitted" rows="12" :placeholder="current.payload.placeholder || '// SQL ឬកូដរបស់អ្នក...'" class="w-full rounded-xl border border-slate-200 dark:border-student-line bg-slate-950 px-4 py-3 font-mono text-sm text-slate-100 disabled:opacity-60"></textarea>
          <div v-if="current.payload.run_enabled" class="mt-3 space-y-3">
            <button type="button" :disabled="running || submitted" @click="runCode" class="rounded-xl bg-slate-900 dark:bg-white px-4 py-2 text-sm font-bold text-white dark:text-slate-900 disabled:opacity-60">
              {{ running ? (isKm ? 'កំពុងរត់...' : 'Running...') : (isKm ? 'រត់កូដ' : 'Run code') }}
            </button>
            <p v-if="runError" class="rounded-xl border border-rose-200 dark:border-rose-500/30 bg-rose-50 dark:bg-rose-500/10 px-3 py-2 text-sm font-medium text-rose-700 dark:text-rose-300">{{ runError }}</p>
            <div v-if="runResult" class="rounded-xl border p-3" :class="runResult.passed ? 'border-emerald-200 dark:border-emerald-500/30 bg-emerald-50 dark:bg-emerald-500/10' : 'border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10'">
              <p class="text-sm font-bold" :class="runResult.passed ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300'">{{ runResult.message }}</p>
              <div v-if="runResult.columns.length" class="mt-2 overflow-x-auto">
                <table class="min-w-full text-left text-xs">
                  <thead class="text-slate-500"><tr><th v-for="column in runResult.columns" :key="column" class="px-2 py-1 font-bold">{{ column }}</th></tr></thead>
                  <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <tr v-for="(row, rowIndex) in runResult.rows" :key="rowIndex">
                      <td v-for="column in runResult.columns" :key="column" class="px-2 py-1 text-slate-700 dark:text-slate-200">{{ row[column] ?? 'NULL' }}</td>
                    </tr>
                    <tr v-if="runResult.rows.length === 0"><td :colspan="runResult.columns.length" class="px-2 py-2 text-center text-slate-500">{{ isKm ? 'គ្មានទិន្នន័យ' : 'No rows returned' }}</td></tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

        <div v-else class="mt-5">
          <input :aria-label="isKm ? 'ចម្លើយរបស់អ្នក' : 'Your answer'" v-if="current.payload.placeholder" v-model="answers[current.id]" :disabled="submitted" type="text" :placeholder="current.payload.placeholder" class="w-full rounded-xl border border-slate-200 dark:border-student-line bg-slate-50 dark:bg-student-canvas px-4 py-3 text-sm text-slate-900 dark:text-white disabled:opacity-60" />
          <textarea :aria-label="isKm ? 'ចម្លើយរបស់អ្នក' : 'Your answer'" v-else v-model="answers[current.id]" :disabled="submitted" rows="6" class="w-full rounded-xl border border-slate-200 dark:border-student-line bg-slate-50 dark:bg-student-canvas px-4 py-3 text-sm text-slate-900 dark:text-white disabled:opacity-60" :placeholder="isKm ? 'សរសេរចម្លើយ...' : 'Type your answer...'" />
        </div>

        <div class="mt-5 flex flex-wrap items-center gap-2">
          <button v-if="current.hint" type="button" :disabled="submitted" @click="toggleHint" class="rounded-xl border border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10 px-4 py-2 text-sm font-bold text-amber-700 dark:text-amber-300 disabled:opacity-60">
            {{ hintVisible ? (isKm ? 'លាក់គន្លឹះ' : 'Hide hint') : (isKm ? 'មើលគន្លឹះ' : 'Show hint') }}
          </button>
          <Link href="/student/ai-tutor/chat" class="rounded-xl border border-sky-200 dark:border-sky-500/30 bg-sky-50 dark:bg-sky-500/10 px-4 py-2 text-sm font-bold text-sky-700 dark:text-sky-300">
            {{ isKm ? 'សួរជំនួយការ AI' : 'Ask AI tutor' }}
          </Link>
        </div>

        <div v-if="hintVisible && current.hint" class="mt-3 rounded-xl border border-amber-200 dark:border-amber-500/30 bg-amber-50/70 dark:bg-amber-500/10 p-3 text-sm text-amber-800 dark:text-amber-200">{{ current.hint }}</div>
        <div v-if="resultItems[current.id]" class="mt-3 rounded-xl border border-slate-200 dark:border-student-line bg-slate-50 dark:bg-student-canvas p-3 text-sm text-slate-700 dark:text-slate-300">
          <span class="font-black" :class="resultItems[current.id].correct ? 'text-emerald-600' : 'text-rose-600'">{{ resultItems[current.id].correct ? (isKm ? 'ចម្លើយត្រឹមត្រូវ' : 'Correct answer') : (isKm ? 'ចម្លើយមិនត្រឹមត្រូវ' : 'Incorrect answer') }}</span>
          <p v-if="resultItems[current.id].explanation" class="mt-1">{{ resultItems[current.id].explanation }}</p>
        </div>
      </div>

      <div v-if="errorMessage" role="alert" class="rounded-xl border border-rose-200 dark:border-rose-500/30 bg-rose-50 dark:bg-rose-500/10 px-4 py-3 text-sm font-medium text-rose-700 dark:text-rose-300">{{ errorMessage }}</div>

      <div v-if="items.length" class="flex items-center justify-between gap-3">
        <button type="button" :disabled="currentIndex === 0" @click="goBack" class="rounded-xl border border-slate-200 dark:border-student-line px-4 py-2 text-sm font-bold disabled:opacity-40">{{ isKm ? '← មុន' : '← Previous' }}</button>
        <button v-if="currentIndex < items.length - 1" type="button" @click="goNext" class="rounded-xl bg-slate-900 dark:bg-white px-5 py-2 text-sm font-bold text-white dark:text-slate-900">{{ isKm ? 'បន្ទាប់ →' : 'Next →' }}</button>
        <button v-else-if="!submitted" type="button" :disabled="submitting" @click="submit" class="rounded-xl bg-violet-600 hover:bg-violet-500 px-5 py-2 text-sm font-black text-white disabled:opacity-60">
          {{ submitting ? (isKm ? 'កំពុងបញ្ជូន...' : 'Submitting...') : (isKm ? 'បញ្ជូនលំហាត់' : 'Submit exercise') }}
        </button>
        <Link v-else href="/student/skill-practice?tab=results" class="rounded-xl bg-violet-600 hover:bg-violet-500 px-5 py-2 text-sm font-black text-white">{{ isKm ? 'មើលលទ្ធផលរបស់ខ្ញុំ' : 'View my results' }}</Link>
      </div>

      <div v-if="items.length === 0" class="rounded-2xl border border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10 p-5 text-sm text-amber-800 dark:text-amber-200">
        {{ isKm ? 'លំហាត់នេះមិនទាន់មានសំណួរទេ។ សូមជ្រើសរើសលំហាត់ផ្សេង។' : 'This exercise has no questions yet. Please choose another exercise.' }}
      </div>

      <div v-if="result" class="rounded-2xl border p-5" :class="result.passed ? 'border-emerald-300 bg-emerald-50 dark:bg-emerald-500/10' : 'border-amber-300 bg-amber-50 dark:bg-amber-500/10'">
        <p class="text-lg font-black" :class="result.passed ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300'">{{ result.passed ? (isKm ? 'អបអរសាទរ! អ្នកបានជាប់លំហាត់' : 'Congratulations, you passed!') : (isKm ? 'សូមហាត់បន្ថែម ហើយសាកល្បងម្តងទៀត' : 'Keep practicing and try again.') }}</p>
        <p class="mt-1 text-sm text-slate-700 dark:text-slate-300">{{ isKm ? 'ពិន្ទុ' : 'Score' }} {{ result.score }}/{{ result.maxScore }} • {{ result.percent }}% • {{ isKm ? 'ទទួលបាន' : 'Earned' }} {{ result.xpEarned }} XP</p>
        <p class="mt-1 text-xs font-medium text-slate-500">{{ isKm ? 'លទ្ធផលនេះមិនគិតចូល GPA ទេ។' : 'This result does not count toward GPA.' }}</p>
      </div>
    </div>
  </StudentLayout>
</template>
