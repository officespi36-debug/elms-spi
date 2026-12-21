<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'

interface Item {
  id: number
  order: number
  prompt: string
  media_url: string | null
  payload: Record<string, any>
  hint: string | null
  explanation: string | null
  points: number
}

const props = defineProps<{
  exercise: {
    id: number
    slug: string
    title: string
    description: string
    type: string
    difficulty: string
    minutes: number
    xp: number
    passingPercent: number
    major: { code: string; name: string }
  }
  items: Item[]
  attempt: { id: number; answers: Record<string, any>; hintsUsed: number; status: string }
}>()

const answers = ref<Record<string, any>>(props.attempt.answers || {})
const currentIndex = ref(0)
const hintVisible = ref(false)
const submitting = ref(false)
const result = ref<any>(null)
const resultItems = ref<Record<string, any>>({})
const current = computed(() => props.items[currentIndex.value])
const progress = computed(() => props.items.length ? ((currentIndex.value + 1) / props.items.length) * 100 : 0)

let saveTimer: number | undefined
watch(answers, () => {
  window.clearTimeout(saveTimer)
  saveTimer = window.setTimeout(async () => {
    const token = (document.querySelector('meta[name=\"csrf-token\"]') as HTMLMetaElement)?.content || ''
    await fetch(`/student/skill-practice/attempts/${props.attempt.id}`, {
      method: 'PATCH',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
      body: JSON.stringify({ answers: answers.value, hints_used: props.attempt.hintsUsed }),
    })
  }, 700)
}, { deep: true })

const submit = async () => {
  if (submitting.value) return
  submitting.value = true
  const token = (document.querySelector('meta[name=\"csrf-token\"]') as HTMLMetaElement)?.content || ''
  const response = await fetch(`/student/skill-practice/attempts/${props.attempt.id}/submit`, {
    method: 'POST',
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
    body: JSON.stringify({ answers: answers.value }),
  })
  const data = await response.json()
  if (response.ok) {
    result.value = data
    resultItems.value = data.results || {}
  }
  submitting.value = false
}

const setMatching = (itemId: number, left: string, right: string) => {
  const existing = { ...(answers.value[itemId] || {}) }
  existing[left] = right
  answers.value[itemId] = existing
}

const goBack = () => { if (currentIndex.value > 0) currentIndex.value-- }
const goNext = () => { if (currentIndex.value < props.items.length - 1) currentIndex.value++ }
</script>

<template>
  <StudentLayout :title="exercise.title">
    <div class="max-w-5xl mx-auto space-y-5">
      <div class="rounded-3xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
          <div>
            <p class="text-xs font-bold text-violet-600">{{ exercise.major.code }} • {{ exercise.major.name }}</p>
            <h1 class="mt-1 text-xl font-black text-slate-900 dark:text-white">{{ exercise.title }}</h1>
          </div>
          <button type="button" @click="router.visit('/student/skill-practice')" class="rounded-xl border border-slate-200 dark:border-slate-700 px-4 py-2 text-sm font-bold text-slate-600 dark:text-slate-300">
            ចាកចេញ
          </button>
        </div>
        <div class="mt-4 h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
          <div class="h-full rounded-full bg-violet-600 transition-all" :style="{ width: `${progress}%` }"></div>
        </div>
        <p class="mt-2 text-xs text-slate-500">សំណួរទី {{ currentIndex + 1 }} / {{ items.length }}</p>
      </div>

      <div v-if="current" class="rounded-3xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 md:p-6">
        <div class="flex items-start justify-between gap-3">
          <h2 class="text-lg font-black text-slate-900 dark:text-white">{{ current.prompt }}</h2>
          <span class="shrink-0 rounded-full bg-sky-50 dark:bg-sky-500/10 px-2.5 py-1 text-xs font-bold text-sky-700 dark:text-sky-300">{{ current.points }} ពិន្ទុ</span>
        </div>

        <img v-if="current.media_url" :src="current.media_url" alt="រូបភាពលំហាត់" class="mt-4 max-h-96 w-full rounded-2xl object-contain bg-slate-100 dark:bg-slate-950" />

        <div v-if="exercise.type === 'mcq' || exercise.type === 'scenario' || exercise.type === 'image_id'" class="mt-5 grid gap-2">
          <button
            v-for="option in current.payload.options"
            :key="option"
            type="button"
            @click="answers[current.id] = option"
            class="rounded-xl border px-4 py-3 text-left text-sm font-bold transition"
            :class="answers[current.id] === option ? 'border-violet-500 bg-violet-50 dark:bg-violet-500/10 text-violet-700 dark:text-violet-300' : 'border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300'"
          >
            {{ option }}
          </button>
        </div>

        <div v-else-if="exercise.type === 'fill_blank'" class="mt-5">
          <input
            v-model="answers[current.id]"
            type="text"
            :placeholder="current.payload.placeholder"
            class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-4 py-3 text-sm text-slate-900 dark:text-white"
          />
        </div>

        <div v-else-if="exercise.type === 'code'" class="mt-5">
          <textarea v-model="answers[current.id]" rows="12" :placeholder="current.payload.placeholder || '// សរសេរកូដ...'" class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-950 px-4 py-3 font-mono text-sm text-slate-100"></textarea>
        </div>

        <div v-else-if="exercise.type === 'matching'" class="mt-5 space-y-3">
          <div v-for="pair in current.payload.pairs" :key="pair[0]" class="grid grid-cols-1 sm:grid-cols-[1fr_1fr] gap-2 items-center">
            <span class="rounded-xl border border-slate-200 dark:border-slate-700 px-3 py-2 text-sm font-bold">{{ pair[0] }}</span>
            <select :value="(answers[current.id] || {})[pair[0]]" @change="setMatching(current.id, pair[0], ($event.target as HTMLSelectElement).value)" class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2 text-sm">
              <option value="">ជ្រើសរើស</option>
              <option v-for="option in current.payload.pairs.map((p: string[]) => p[1])" :key="option" :value="option">{{ option }}</option>
            </select>
          </div>
        </div>

        <div v-else class="mt-5">
          <textarea v-model="answers[current.id]" rows="6" class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-4 py-3 text-sm text-slate-900 dark:text-white" placeholder="សរសេរចម្លើយ..."></textarea>
        </div>

        <div class="mt-5 flex flex-wrap items-center gap-2">
          <button type="button" @click="hintVisible = !hintVisible" class="rounded-xl border border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10 px-4 py-2 text-sm font-bold text-amber-700 dark:text-amber-300">
            💡 គន្លឹះ
          </button>
          <button type="button" @click="router.visit('/student/ai-tutor/chat')" class="rounded-xl border border-sky-200 dark:border-sky-500/30 bg-sky-50 dark:bg-sky-500/10 px-4 py-2 text-sm font-bold text-sky-700 dark:text-sky-300">
            សួរជំនួយការ AI
          </button>
        </div>

        <div v-if="hintVisible && current.hint" class="mt-3 rounded-xl border border-amber-200 dark:border-amber-500/30 bg-amber-50/70 dark:bg-amber-500/10 p-3 text-sm text-amber-800 dark:text-amber-200">
          {{ current.hint }}
        </div>
        <div v-if="resultItems[current.id]?.explanation" class="mt-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 p-3 text-sm text-slate-700 dark:text-slate-300">
          <span class="font-black" :class="resultItems[current.id].correct ? 'text-emerald-600' : 'text-rose-600'">
            {{ resultItems[current.id].correct ? 'ចម្លើយត្រឹមត្រូវ' : 'ចម្លើយមិនត្រឹមត្រូវ' }}
          </span>
          <p class="mt-1">{{ resultItems[current.id].explanation }}</p>
        </div>
      </div>

      <div class="flex items-center justify-between gap-3">
        <button type="button" :disabled="currentIndex === 0" @click="goBack" class="rounded-xl border border-slate-200 dark:border-slate-700 px-4 py-2 text-sm font-bold disabled:opacity-40">← មុន</button>
        <button v-if="currentIndex < items.length - 1" type="button" @click="goNext" class="rounded-xl bg-slate-900 dark:bg-white px-5 py-2 text-sm font-bold text-white dark:text-slate-900">បន្ទាប់ →</button>
        <button v-else type="button" :disabled="submitting" @click="submit" class="rounded-xl bg-violet-600 hover:bg-violet-500 px-5 py-2 text-sm font-black text-white disabled:opacity-60">
          {{ submitting ? 'កំពុងបញ្ជូន...' : 'បញ្ជូនលំហាត់' }}
        </button>
      </div>

      <div v-if="result" class="rounded-2xl border p-5" :class="result.passed ? 'border-emerald-300 bg-emerald-50 dark:bg-emerald-500/10' : 'border-amber-300 bg-amber-50 dark:bg-amber-500/10'">
        <p class="text-lg font-black" :class="result.passed ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300'">
          {{ result.passed ? 'អបអរសាទរ! អ្នកបានឆ្លងលំហាត់' : 'កុំភ័យខ្លាច — សាកល្បងម្តងទៀត' }}
        </p>
        <p class="mt-1 text-sm text-slate-700 dark:text-slate-300">ពិន្ទុ {{ result.score }}/{{ result.maxScore }} • {{ result.percent }}% • ទទួល {{ result.xpEarned }} XP</p>
      </div>
    </div>
  </StudentLayout>
</template>
