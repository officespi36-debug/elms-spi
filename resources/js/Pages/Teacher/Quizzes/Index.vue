<script setup lang="ts">
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import TeacherLayout from '@/Layouts/TeacherLayout.vue'
import { i18n } from '@/Services/i18n'
import AssignmentTab from './AssignmentTab.vue'
import QuizTab from './QuizTab.vue'
import ResultsPanel from './ResultsPanel.vue'
import type { TeacherQuiz } from './styles'

defineProps<{ courses: Array<any>; quizzes: TeacherQuiz[]; assignments: Array<any>; currentTab?: string }>()

const page = usePage()
const query = computed(() => new URLSearchParams(page.url.split('?')[1] ?? ''))
const tab = computed(() => (['assignments', 'results'].includes(query.value.get('tab') ?? '') ? query.value.get('tab') : 'quizzes'))
const t = (km: string, en: string) => (i18n.locale.value === 'km' ? km : en)
const title = computed(() => (tab.value === 'assignments' ? t('កិច្ចការ និងដាក់ពិន្ទុ', 'Assignments & Grading') : tab.value === 'results' ? t('លទ្ធផលកម្រងសំណួរ', 'Quiz results') : t('កម្រងសំណួរ និងការប្រឡង', 'Quizzes & Exams')))
</script>

<template>
  <TeacherLayout :title="title">
    <div class="mx-auto max-w-7xl pb-12">
      <AssignmentTab v-if="tab === 'assignments'" :courses="courses" :assignments="assignments" />
      <section v-else-if="tab === 'results'" class="space-y-4">
        <div>
          <h2 class="text-lg font-bold text-slate-900 dark:text-white">{{ title }}</h2>
          <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ t('ចម្លើយដែលរង់ចាំពិនិត្យ នៅខាងលើគេ', 'Answers waiting for you come first') }}</p>
        </div>
        <ResultsPanel :key="query.get('quiz') ?? ''" :quizzes="quizzes" :quiz-id="Number(query.get('quiz')) || null" choose />
      </section>
      <QuizTab v-else :courses="courses" :quizzes="quizzes" />
    </div>
  </TeacherLayout>
</template>
