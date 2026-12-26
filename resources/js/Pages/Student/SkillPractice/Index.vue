<script setup lang="ts">
import { computed, onBeforeUnmount, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { useLanguage } from '@/Services/i18n'

interface MajorCard {
  id: number
  code: string
  name: string
  nameEn: string
  nameKh: string
  icon: string
  color: string
  progress: number
  total: number
  completed: number
}

interface ExerciseCard {
  id: number
  slug: string
  title: string
  description: string
  type: string
  difficulty: 'easy' | 'medium' | 'hard'
  minutes: number
  xp: number
  status: 'not_started' | 'in_progress' | 'completed'
  score: number | null
}

interface PracticeResult {
  id: number
  title: string
  major: string
  difficulty: string
  score: number
  passed: boolean
  xp: number
  completedAt: string | null
}

const props = defineProps<{
  majors: MajorCard[]
  studentMajorCode: string
  selectedMajorCode: string
  exercises: ExerciseCard[]
  results: PracticeResult[]
  activeTab: 'practice' | 'results'
  summary: { completed: number; total: number; average: number; xp: number; streak: number }
  resultSummary: { completed: number; average: number; xp: number; passRate: number }
  filters: { search: string; difficulty: string; status: string }
}>()

const { currentLang } = useLanguage()
const isKm = computed(() => currentLang.value === 'km')

const search = ref(props.filters.search)
const difficulty = ref(props.filters.difficulty)
const status = ref(props.filters.status)

let searchTimer: number | undefined
const applyFilters = () => {
  window.clearTimeout(searchTimer)
  router.get('/student/skill-practice', {
    major: props.selectedMajorCode,
    search: search.value,
    difficulty: difficulty.value,
    status: status.value,
  }, { preserveState: true, replace: true })
}
const onSearchInput = () => {
  window.clearTimeout(searchTimer)
  searchTimer = window.setTimeout(() => applyFilters(), 250)
}
onBeforeUnmount(() => window.clearTimeout(searchTimer))

const selectMajor = (code: string) => {
  router.get('/student/skill-practice', {
    major: code,
    search: search.value,
    difficulty: difficulty.value,
    status: status.value,
  }, { preserveState: true })
}

const statusLabel = (value: string) => ({
  not_started: isKm.value ? 'មិនទាន់ធ្វើ' : 'Not started',
  in_progress: isKm.value ? 'កំពុងធ្វើ' : 'In progress',
  completed: isKm.value ? 'រួចរាល់' : 'Completed',
}[value] || value)

const typeLabel = (value: string) => ({
  mcq: isKm.value ? 'សំណួរជ្រើសរើស' : 'Multiple choice',
  fill_blank: isKm.value ? 'បំពេញចម្លើយ' : 'Fill in the blank',
  matching: isKm.value ? 'ភ្ជាប់សំណួរ' : 'Matching',
  image_id: isKm.value ? 'សម្គាល់រូបភាព' : 'Image identification',
  code: isKm.value ? 'កូដ' : 'Code',
  scenario: isKm.value ? 'សេណារីយ៉ូ' : 'Scenario',
}[value] || value)

const cards = computed(() => props.exercises)
const openTab = (tab: 'practice' | 'results') => {
  router.get('/student/skill-practice', {
    tab,
    major: props.selectedMajorCode,
    search: search.value,
    difficulty: difficulty.value,
    status: status.value,
  }, { preserveScroll: true, preserveState: true, replace: true })
}

const difficultyLabel = (value: string) => ({
  easy: isKm.value ? 'ងាយ' : 'Easy',
  medium: isKm.value ? 'មធ្យម' : 'Medium',
  hard: isKm.value ? 'ពិបាក' : 'Hard',
}[value] || value)

const resultDate = (value: string | null) => value ? new Date(value.replace(' ', 'T')).toLocaleDateString(isKm.value ? 'km-KH' : 'en-US') : '—'
</script>

<template>
  <StudentLayout :title="isKm ? 'អនុវត្តជំនាញ' : 'Skill Practice'">
    <div class="space-y-6 max-w-7xl mx-auto">
      <div class="rounded-3xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-5 md:p-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
          <div>
            <p class="text-xs font-bold text-violet-600 dark:text-violet-300">{{ isKm ? 'អនុវត្តជំនាញ' : 'Skill Practice' }}</p>
            <h1 class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ isKm ? 'ហាត់អនុវត្តតាមជំនាញទាំង ៥' : 'Practice across five skills' }}</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ isKm ? 'ពិន្ទុ XP មិនប៉ះពាល់ពិន្ទុ GPA ឬការវាយតម្លៃផ្លូវការ' : 'Practice XP does not affect your GPA or official grades.' }}</p>
          </div>
          <div class="px-4 py-2 rounded-2xl border border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 text-sm font-bold">
            {{ isKm ? `ហាត់ជាប់គ្នា ${summary.streak} ថ្ងៃ` : `${summary.streak}-day practice streak` }}
          </div>
        </div>
      </div>

      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="rounded-2xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-4">
          <p class="text-xs text-slate-500">{{ isKm ? 'លំហាត់បានធ្វើរួច' : 'Exercises completed' }}</p>
          <p class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ summary.completed }} / {{ summary.total }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-4">
          <p class="text-xs text-slate-500">{{ isKm ? 'ពិន្ទុមធ្យម' : 'Average score' }}</p>
          <p class="mt-1 text-2xl font-black text-emerald-600">{{ summary.average }}%</p>
        </div>
        <div class="rounded-2xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-4">
          <p class="text-xs text-slate-500">{{ isKm ? 'XP សរុប' : 'Total XP' }}</p>
          <p class="mt-1 text-2xl font-black text-sky-600">{{ summary.xp }} XP</p>
        </div>
        <div class="rounded-2xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-4">
          <p class="text-xs text-slate-500">{{ isKm ? 'ជំនាញរបស់ខ្ញុំ' : 'My skill' }}</p>
          <p class="mt-1 text-xl font-black text-slate-900 dark:text-white">{{ studentMajorCode }}</p>
        </div>
      </div>

      <div class="flex gap-2 border-b border-slate-200 dark:border-student-line">
        <button type="button" @click="openTab('practice')" class="px-4 py-3 text-sm font-bold border-b-2 transition" :class="activeTab === 'practice' ? 'border-violet-600 text-violet-700 dark:text-violet-300' : 'border-transparent text-slate-500 hover:text-slate-800 dark:hover:text-slate-200'">
          {{ isKm ? 'លំហាត់' : 'Exercises' }}
        </button>
        <button type="button" @click="openTab('results')" class="px-4 py-3 text-sm font-bold border-b-2 transition" :class="activeTab === 'results' ? 'border-violet-600 text-violet-700 dark:text-violet-300' : 'border-transparent text-slate-500 hover:text-slate-800 dark:hover:text-slate-200'">
          {{ isKm ? 'លទ្ធផលរបស់ខ្ញុំ' : 'My results' }}
        </button>
      </div>

      <div v-if="activeTab === 'practice'" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
        <button
          v-for="major in majors"
          :key="major.code"
          type="button"
          @click="selectMajor(major.code)"
          class="rounded-2xl border p-4 text-left transition"
          :class="selectedMajorCode === major.code
            ? 'border-violet-500 bg-violet-50 dark:bg-violet-500/10 shadow-sm'
            : 'border-slate-200 dark:border-student-line bg-white dark:bg-student-panel hover:border-slate-300 dark:hover:border-slate-700'"
        >
          <div class="flex items-center justify-between gap-2">
            <span class="font-black text-slate-900 dark:text-white">{{ major.code }}</span>
            <span v-if="major.code === studentMajorCode" class="text-[10px] px-2 py-0.5 rounded-full bg-violet-100 dark:bg-violet-500/20 text-violet-700 dark:text-violet-300">★ {{ isKm ? 'របស់ខ្ញុំ' : 'My skill' }}</span>
          </div>
          <p class="mt-1 text-xs text-slate-500 truncate">{{ isKm ? major.nameKh : major.nameEn }}</p>
          <div class="mt-3 h-1.5 rounded-full bg-slate-100 dark:bg-student-raised overflow-hidden">
            <div class="h-full rounded-full" :style="{ width: `${major.progress}%`, backgroundColor: major.color }"></div>
          </div>
          <p class="mt-1.5 text-[11px] text-slate-500">{{ major.completed }}/{{ major.total }} {{ isKm ? 'លំហាត់' : 'exercises' }} • {{ major.progress }}%</p>
        </button>
      </div>

      <div v-if="activeTab === 'practice'" class="rounded-2xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-3 flex flex-col md:flex-row gap-3">
        <input :aria-label="isKm ? 'ស្វែងរកលំហាត់' : 'Search exercises'" v-model="search" @input="onSearchInput" @keydown.enter.prevent="applyFilters" type="search" :placeholder="isKm ? 'ស្វែងរកលំហាត់...' : 'Search exercises...'" class="flex-1 min-w-0 rounded-xl border border-slate-200 dark:border-student-line bg-slate-50 dark:bg-student-canvas px-3 py-2 text-sm text-slate-900 dark:text-white" />
        <select :aria-label="isKm ? 'កម្រិត' : 'Difficulty'" v-model="difficulty" @change="applyFilters" class="rounded-xl border border-slate-200 dark:border-student-line bg-slate-50 dark:bg-student-canvas px-3 py-2 text-sm">
          <option value="all">{{ isKm ? 'កម្រិត៖ ទាំងអស់' : 'Difficulty: All' }}</option>
          <option value="easy">{{ isKm ? 'ងាយ' : 'Easy' }}</option>
          <option value="medium">{{ isKm ? 'មធ្យម' : 'Medium' }}</option>
          <option value="hard">{{ isKm ? 'ពិបាក' : 'Hard' }}</option>
        </select>
        <select :aria-label="isKm ? 'ស្ថានភាព' : 'Status'" v-model="status" @change="applyFilters" class="rounded-xl border border-slate-200 dark:border-student-line bg-slate-50 dark:bg-student-canvas px-3 py-2 text-sm">
          <option value="all">{{ isKm ? 'ស្ថានភាព៖ ទាំងអស់' : 'Status: All' }}</option>
          <option value="not_started">{{ isKm ? 'មិនទាន់ធ្វើ' : 'Not started' }}</option>
          <option value="in_progress">{{ isKm ? 'កំពុងធ្វើ' : 'In progress' }}</option>
          <option value="completed">{{ isKm ? 'រួចរាល់' : 'Completed' }}</option>
        </select>
      </div>

      <div v-if="activeTab === 'practice'" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <article v-for="exercise in cards" :key="exercise.id" class="rounded-2xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-5 flex flex-col justify-between gap-4">
          <div>
            <div class="flex items-center justify-between gap-2">
              <span class="rounded-full px-2.5 py-1 text-xs font-bold bg-sky-50 dark:bg-sky-500/10 text-sky-700 dark:text-sky-300">{{ typeLabel(exercise.type) }}</span>
              <span class="rounded-full px-2.5 py-1 text-xs font-bold"
                :class="exercise.status === 'completed' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : exercise.status === 'in_progress' ? 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300' : 'bg-slate-100 text-slate-600 dark:bg-student-raised dark:text-slate-300'">
                {{ statusLabel(exercise.status) }}
              </span>
            </div>
            <h2 class="mt-3 text-base font-black text-slate-900 dark:text-white">{{ exercise.title }}</h2>
            <p v-if="exercise.description" class="mt-1 text-xs text-slate-500">{{ exercise.description }}</p>
            <div class="mt-3 flex flex-wrap gap-3 text-xs text-slate-500">
              <span>{{ isKm ? 'កម្រិត៖' : 'Difficulty:' }} {{ difficultyLabel(exercise.difficulty) }}</span>
              <span>{{ exercise.minutes }} {{ isKm ? 'នាទី' : 'min' }}</span>
              <span class="text-sky-600 font-bold">+{{ exercise.xp }} XP</span>
              <span v-if="exercise.score !== null" class="text-emerald-600 font-bold">{{ exercise.score }}%</span>
            </div>
          </div>
          <div class="flex justify-end">
            <Link :href="`/student/skill-practice/${exercise.slug}`" class="rounded-xl bg-violet-600 hover:bg-violet-500 px-4 py-2 text-sm font-bold text-white">
              {{ exercise.status === 'completed' ? (isKm ? 'ហាត់ម្តងទៀត' : 'Practice again') : exercise.status === 'in_progress' ? (isKm ? 'បន្តធ្វើ' : 'Continue') : (isKm ? 'ចាប់ផ្តើម' : 'Start') }}
            </Link>
          </div>
        </article>
        <div v-if="cards.length === 0" class="md:col-span-2 rounded-2xl border border-slate-200 dark:border-student-line py-12 text-center text-sm text-slate-500">
          {{ isKm ? 'មិនមានលំហាត់ត្រូវនឹងការស្វែងរកទេ' : 'No exercises match your filters.' }}
        </div>
      </div>

      <section v-else class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-violet-200 dark:border-violet-500/30 bg-violet-50 dark:bg-violet-500/10 p-4">
          <div>
            <p class="font-black text-violet-900 dark:text-violet-100">{{ isKm ? 'លទ្ធផលអនុវត្តជំនាញ' : 'Skill practice results' }}</p>
            <p class="mt-1 text-xs text-violet-800/80 dark:text-violet-200/80">{{ isKm ? 'លទ្ធផលទាំងនេះសម្រាប់ការអនុវត្ត និងមិនគិតចូល GPA ទេ។' : 'Practice results are separate from your GPA.' }}</p>
          </div>
          <span class="rounded-full border border-violet-300 dark:border-violet-400/30 bg-white/70 dark:bg-student-canvas/30 px-3 py-1 text-xs font-black text-violet-800 dark:text-violet-200">{{ isKm ? 'មិនគិតចូល GPA' : 'Does not count toward GPA' }}</span>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
          <div class="rounded-2xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-4"><p class="text-xs text-slate-500">{{ isKm ? 'បានធ្វើរួច' : 'Completed' }}</p><p class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ resultSummary.completed }}</p></div>
          <div class="rounded-2xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-4"><p class="text-xs text-slate-500">{{ isKm ? 'ពិន្ទុមធ្យម' : 'Average score' }}</p><p class="mt-1 text-2xl font-black text-emerald-600">{{ resultSummary.average }}%</p></div>
          <div class="rounded-2xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-4"><p class="text-xs text-slate-500">{{ isKm ? 'XP សរុប' : 'Total XP' }}</p><p class="mt-1 text-2xl font-black text-sky-600">{{ resultSummary.xp }} XP</p></div>
          <div class="rounded-2xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel p-4"><p class="text-xs text-slate-500">{{ isKm ? 'អត្រាជាប់' : 'Pass rate' }}</p><p class="mt-1 text-2xl font-black text-violet-600">{{ resultSummary.passRate }}%</p></div>
        </div>
        <div class="overflow-hidden rounded-2xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel">
          <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
              <thead class="bg-slate-50 dark:bg-student-canvas/60 text-xs uppercase tracking-wide text-slate-500"><tr>
                <th class="px-4 py-3">{{ isKm ? 'លំហាត់' : 'Exercise' }}</th><th class="px-4 py-3">{{ isKm ? 'កម្រិត' : 'Difficulty' }}</th><th class="px-4 py-3">{{ isKm ? 'ពិន្ទុ' : 'Score' }}</th><th class="px-4 py-3">{{ isKm ? 'លទ្ធផល' : 'Result' }}</th><th class="px-4 py-3">XP</th><th class="px-4 py-3">{{ isKm ? 'កាលបរិច្ឆេទ' : 'Completed' }}</th>
              </tr></thead>
              <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                <tr v-for="row in results" :key="row.id" class="text-slate-700 dark:text-slate-200">
                  <td class="px-4 py-3"><span class="font-bold text-slate-900 dark:text-white">{{ row.title }}</span><span class="ml-2 text-xs text-slate-500">{{ row.major }}</span></td>
                  <td class="px-4 py-3">{{ difficultyLabel(row.difficulty) }}</td><td class="px-4 py-3 font-bold">{{ row.score }}%</td>
                  <td class="px-4 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-bold" :class="row.passed ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300'">{{ row.passed ? (isKm ? 'ជាប់' : 'Passed') : (isKm ? 'ត្រូវព្យាយាមបន្ថែម' : 'Keep practicing') }}</span></td>
                  <td class="px-4 py-3 text-sky-600 font-bold">{{ row.xp }}</td><td class="px-4 py-3 text-slate-500">{{ resultDate(row.completedAt) }}</td>
                </tr>
                <tr v-if="results.length === 0"><td colspan="6" class="px-4 py-12 text-center text-slate-500">{{ isKm ? 'អ្នកមិនទាន់បានបញ្ជូនលំហាត់នៅឡើយទេ។' : 'You have not submitted an exercise yet.' }}</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>
    </div>
  </StudentLayout>
</template>
