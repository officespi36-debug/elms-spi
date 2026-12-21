<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'

interface MajorCard {
  id: number
  code: string
  name: string
  icon: string
  color: string
  progress: number
  total: number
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

const props = defineProps<{
  majors: MajorCard[]
  studentMajorCode: string
  selectedMajorCode: string
  exercises: ExerciseCard[]
  summary: { completed: number; average: number; xp: number; streak: number }
  filters: { search: string; difficulty: string; status: string }
}>()

const search = ref(props.filters.search)
const difficulty = ref(props.filters.difficulty)
const status = ref(props.filters.status)

const applyFilters = () => {
  router.get('/student/skill-practice', {
    major: props.selectedMajorCode,
    search: search.value,
    difficulty: difficulty.value,
    status: status.value,
  }, { preserveState: true, replace: true })
}

const selectMajor = (code: string) => {
  router.get('/student/skill-practice', {
    major: code,
    search: search.value,
    difficulty: difficulty.value,
    status: status.value,
  }, { preserveState: true })
}

const difficultyLabel = (value: string) => ({ easy: 'ងាយ', medium: 'មធ្យម', hard: 'ពិបាក' }[value] || value)
const statusLabel = (value: string) => ({
  not_started: 'មិនទាន់ធ្វើ',
  in_progress: 'កំពុងធ្វើ',
  completed: 'រួចរាល់',
}[value] || value)

const typeLabel = (value: string) => ({
  mcq: 'សំណួរជ្រើសរើស',
  fill_blank: 'បំពេញចម្លើយ',
  matching: 'ភ្ជាប់សំណួរ',
  image_id: 'សម្គាល់រូបភាព',
  code: 'កូដ',
  scenario: 'សេណារីយ៉ូ',
}[value] || value)

const cards = computed(() => props.exercises)
</script>

<template>
  <StudentLayout title="អនុវត្តជំនាញ">
    <div class="space-y-6 max-w-7xl mx-auto">
      <div class="rounded-3xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 md:p-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
          <div>
            <p class="text-xs font-bold text-violet-600 dark:text-violet-300">អនុវត្តជំនាញ</p>
            <h1 class="mt-1 text-2xl font-black text-slate-900 dark:text-white">ហាត់អនុវត្តតាមជំនាញទាំង ៥</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">ពិន្ទុ XP មិនប៉ះពាល់ពិន្ទុ GPA ឬការវាយតម្លៃផ្លូវការ</p>
          </div>
          <div class="px-4 py-2 rounded-2xl border border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 text-sm font-bold">
            🔥 ហាត់ជាប់គ្នា {{ summary.streak }} ថ្ងៃ
          </div>
        </div>
      </div>

      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
          <p class="text-xs text-slate-500">បានធ្វើរួច</p>
          <p class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ summary.completed }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
          <p class="text-xs text-slate-500">ពិន្ទុមធ្យម</p>
          <p class="mt-1 text-2xl font-black text-emerald-600">{{ summary.average }}%</p>
        </div>
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
          <p class="text-xs text-slate-500">ពិន្ទុ XP</p>
          <p class="mt-1 text-2xl font-black text-sky-600">{{ summary.xp }} XP</p>
        </div>
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
          <p class="text-xs text-slate-500">ជំនាញរបស់ខ្ញុំ</p>
          <p class="mt-1 text-xl font-black text-slate-900 dark:text-white">{{ studentMajorCode }}</p>
        </div>
      </div>

      <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
        <button
          v-for="major in majors"
          :key="major.code"
          type="button"
          @click="selectMajor(major.code)"
          class="rounded-2xl border p-4 text-left transition"
          :class="selectedMajorCode === major.code
            ? 'border-violet-500 bg-violet-50 dark:bg-violet-500/10 shadow-sm'
            : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:border-slate-300 dark:hover:border-slate-700'"
        >
          <div class="flex items-center justify-between gap-2">
            <span class="font-black text-slate-900 dark:text-white">{{ major.code }}</span>
            <span v-if="major.code === studentMajorCode" class="text-[10px] px-2 py-0.5 rounded-full bg-violet-100 dark:bg-violet-500/20 text-violet-700 dark:text-violet-300">★ របស់ខ្ញុំ</span>
          </div>
          <p class="mt-1 text-xs text-slate-500 truncate">{{ major.name }}</p>
          <div class="mt-3 h-1.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
            <div class="h-full rounded-full" :style="{ width: `${major.progress}%`, backgroundColor: major.color }"></div>
          </div>
          <p class="mt-1.5 text-[11px] text-slate-500">{{ major.total }} លំហាត់ • {{ major.progress }}%</p>
        </button>
      </div>

      <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-3 flex flex-col md:flex-row gap-3">
        <input v-model="search" @input="applyFilters" type="search" placeholder="ស្វែងរកលំហាត់..." class="flex-1 min-w-0 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2 text-sm text-slate-900 dark:text-white" />
        <select v-model="difficulty" @change="applyFilters" class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2 text-sm">
          <option value="all">កម្រិត៖ ទាំងអស់</option>
          <option value="easy">ងាយ</option>
          <option value="medium">មធ្យម</option>
          <option value="hard">ពិបាក</option>
        </select>
        <select v-model="status" @change="applyFilters" class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2 text-sm">
          <option value="all">ស្ថានភាព៖ ទាំងអស់</option>
          <option value="not_started">មិនទាន់ធ្វើ</option>
          <option value="in_progress">កំពុងធ្វើ</option>
          <option value="completed">រួចរាល់</option>
        </select>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <article v-for="exercise in cards" :key="exercise.id" class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 flex flex-col justify-between gap-4">
          <div>
            <div class="flex items-center justify-between gap-2">
              <span class="rounded-full px-2.5 py-1 text-xs font-bold bg-sky-50 dark:bg-sky-500/10 text-sky-700 dark:text-sky-300">{{ typeLabel(exercise.type) }}</span>
              <span class="rounded-full px-2.5 py-1 text-xs font-bold"
                :class="exercise.status === 'completed' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : exercise.status === 'in_progress' ? 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'">
                {{ statusLabel(exercise.status) }}
              </span>
            </div>
            <h2 class="mt-3 text-base font-black text-slate-900 dark:text-white">{{ exercise.title }}</h2>
            <p v-if="exercise.description" class="mt-1 text-xs text-slate-500">{{ exercise.description }}</p>
            <div class="mt-3 flex flex-wrap gap-3 text-xs text-slate-500">
              <span>កម្រិត៖ {{ difficultyLabel(exercise.difficulty) }}</span>
              <span>{{ exercise.minutes }} នាទី</span>
              <span class="text-sky-600 font-bold">+{{ exercise.xp }} XP</span>
              <span v-if="exercise.score !== null" class="text-emerald-600 font-bold">{{ exercise.score }}%</span>
            </div>
          </div>
          <div class="flex justify-end">
            <Link :href="`/student/skill-practice/${exercise.slug}`" class="rounded-xl bg-violet-600 hover:bg-violet-500 px-4 py-2 text-sm font-bold text-white">
              {{ exercise.status === 'completed' ? 'ហាត់ម្តងទៀត' : exercise.status === 'in_progress' ? 'បន្តធ្វើ' : 'ចាប់ផ្តើម' }}
            </Link>
          </div>
        </article>
        <div v-if="cards.length === 0" class="md:col-span-2 rounded-2xl border border-slate-200 dark:border-slate-800 py-12 text-center text-sm text-slate-500">
          មិនមានលំហាត់ត្រូវនឹងការស្វែងរកទេ
        </div>
      </div>
    </div>
  </StudentLayout>
</template>
