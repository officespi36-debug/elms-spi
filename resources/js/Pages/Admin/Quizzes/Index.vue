<script setup lang="ts">
import { computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { i18n } from '@/Services/i18n'
import AssignmentTab from '@/Pages/Teacher/Quizzes/AssignmentTab.vue'
import QuizTab from '@/Pages/Teacher/Quizzes/QuizTab.vue'
import ResultsPanel from '@/Pages/Teacher/Quizzes/ResultsPanel.vue'
import type { TeacherQuiz } from '@/Pages/Teacher/Quizzes/styles'

// The teachers' own pages, for every course the administrator may see.
defineProps<{ courses: Array<any>; quizzes: TeacherQuiz[]; assignments: Array<any>; currentTab?: string }>()

const page = usePage()
const query = computed(() => new URLSearchParams(page.url.split('?')[1] ?? ''))
const t = (km: string, en: string) => (i18n.locale.value === 'km' ? km : en)
const tabs = computed(() => [
  { key: 'quizzes', label: t('កម្រងសំណួរ និងការប្រឡង', 'Quizzes & Exams') },
  { key: 'assignments', label: t('កិច្ចការ និងដាក់ពិន្ទុ', 'Assignments & Grading') },
  { key: 'results', label: t('លទ្ធផល', 'Results') },
])
const tab = computed(() => tabs.value.find(row => row.key === query.value.get('tab'))?.key ?? 'quizzes')
</script>

<template>
  <AdminLayout :title="t('កម្រងសំណួរ និងកិច្ចការ', 'Quizzes & Assignments')">
    <div class="mx-auto max-w-7xl space-y-6 pb-12" data-admin-assessment>
      <nav class="flex gap-6 overflow-x-auto border-b border-slate-200 dark:border-slate-800" :aria-label="t('ផ្នែក', 'Sections')">
        <Link v-for="row in tabs" :key="row.key" :href="`/admin/quizzes?tab=${row.key}`" :aria-current="tab === row.key ? 'page' : undefined"
          :class="['-mb-px flex h-12 shrink-0 items-center whitespace-nowrap border-b-2 text-sm font-semibold', tab === row.key ? 'border-blue-600 text-blue-700 dark:border-blue-400 dark:text-blue-300' : 'border-transparent text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white']">{{ row.label }}</Link>
      </nav>
      <AssignmentTab v-if="tab === 'assignments'" :courses="courses" :assignments="assignments" />
      <ResultsPanel v-else-if="tab === 'results'" :key="query.get('quiz') ?? ''" :quizzes="quizzes" :quiz-id="Number(query.get('quiz')) || null" choose />
      <QuizTab v-else :courses="courses" :quizzes="quizzes" />
    </div>
  </AdminLayout>
</template>
