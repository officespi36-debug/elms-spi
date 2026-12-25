<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Briefcase, ExternalLink, Paperclip } from 'lucide-vue-next'
import { i18n } from '@/Services/i18n'
import StudentLayout from '@/Layouts/StudentLayout.vue'

interface Project {
  id: number
  title: string | null
  course: string | null
  course_kh: string | null
  date: string | null
  status: 'submitted' | 'graded' | 'returned'
  score: number | null
  feedback: string | null
  file_name: string | null
  link_url: string | null
  href: string | null
}
interface Exercise { id: number; title: string; percent: number; date: string | null; href: string | null }

interface LabProject { id: number; title: string; language: string; tool: string | null; tool_name: { km: string; en: string } | null; date: string | null }

defineProps<{ projects: Project[]; exercises: Exercise[]; labProjects: LabProject[] }>()

const isKm = computed(() => i18n.locale.value === 'km')
const t = (km: string, en: string) => (isKm.value ? km : en)
const title = computed(() => t('សំណុំស្នាដៃគម្រោង', 'Project Portfolio'))

const statusText = (status: Project['status']) => ({
  submitted: t('រង់ចាំដាក់ពិន្ទុ', 'Waiting for a grade'),
  graded: t('បានដាក់ពិន្ទុ', 'Graded'),
  returned: t('ត្រូវកែសម្រួល', 'Returned for changes'),
})[status]
const statusTone = {
  submitted: 'bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300',
  graded: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
  returned: 'bg-amber-50 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300',
}
const panel = 'rounded-3xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel'
const titleLink = 'hover:text-blue-700 dark:hover:text-blue-300 hover:underline underline-offset-4'
</script>

<template>
  <StudentLayout :title="title" :breadcrumbs="[{ label: 'Dashboard', href: '/student/dashboard' }, { label: title }]">
    <div class="space-y-6 pb-8">
      <header>
        <h1 class="text-xl md:text-2xl font-bold text-slate-900 dark:text-white">{{ title }}</h1>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
          {{ t('កិច្ចការដែលអ្នកបានដាក់ស្នើ និងលំហាត់ជំនាញដែលអ្នកបានបញ្ចប់។', 'Work you have handed in and skill exercises you have completed.') }}
        </p>
      </header>

      <section aria-labelledby="portfolio-projects">
        <h2 id="portfolio-projects" class="mb-3 text-base font-semibold text-slate-900 dark:text-white">
          {{ t('គម្រោង និងកិច្ចការ', 'Projects and assignments') }} ({{ projects.length }})
        </h2>

        <ul v-if="projects.length" role="list" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
          <li v-for="project in projects" :key="project.id" :class="[panel, 'flex flex-col p-5']">
            <div class="flex items-center justify-between gap-3">
              <span :class="['rounded-full px-2.5 py-1 text-xs font-medium', statusTone[project.status]]">{{ statusText(project.status) }}</span>
              <span v-if="project.score !== null" class="text-sm font-semibold text-slate-900 dark:text-white">{{ project.score }}%</span>
            </div>
            <h3 class="mt-3 font-semibold text-slate-900 dark:text-white break-words">
              <Link v-if="project.href" :href="project.href" :class="titleLink">{{ project.title || t('កិច្ចការ', 'Assignment') }}</Link>
              <template v-else>{{ project.title || t('កិច្ចការ', 'Assignment') }}</template>
            </h3>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
              {{ [(isKm ? project.course_kh : null) || project.course, project.date].filter(Boolean).join(' · ') }}
            </p>
            <p v-if="project.feedback" class="mt-3 text-sm leading-relaxed text-slate-700 dark:text-slate-200 line-clamp-3">
              <span class="font-medium">{{ t('មតិគ្រូ៖', 'Teacher feedback:') }}</span> {{ project.feedback }}
            </p>
            <div v-if="project.file_name || project.link_url" class="mt-auto pt-4 space-y-1.5 text-sm">
              <p v-if="project.file_name" class="flex items-center gap-2 text-slate-600 dark:text-slate-300">
                <Paperclip class="w-4 h-4 shrink-0" aria-hidden="true" /><span class="truncate">{{ project.file_name }}</span>
              </p>
              <a v-if="project.link_url" :href="project.link_url" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 font-medium text-blue-700 dark:text-blue-300 hover:underline">
                <ExternalLink class="w-4 h-4 shrink-0" aria-hidden="true" />{{ t('បើកតំណគម្រោង', 'Open project link') }}
              </a>
            </div>
          </li>
        </ul>

        <div v-else :class="[panel, 'px-6 py-12 text-center']">
          <Briefcase class="w-10 h-10 mx-auto text-slate-400 dark:text-slate-500" aria-hidden="true" />
          <p class="mt-4 font-semibold text-slate-900 dark:text-white">{{ t('មិនទាន់មានកិច្ចការដាក់ស្នើ', 'No work handed in yet') }}</p>
          <p class="mt-1.5 text-sm text-slate-600 dark:text-slate-300">{{ t('កិច្ចការដែលអ្នកដាក់ស្នើនឹងបង្ហាញនៅទីនេះ។', 'Assignments you submit will appear here.') }}</p>
          <Link href="/student/assignments" class="mt-5 inline-flex items-center h-11 px-5 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition-colors">
            {{ t('មើលកិច្ចការ', 'View assignments') }}
          </Link>
        </div>
      </section>

      <section v-if="labProjects.length" aria-labelledby="portfolio-lab">
        <h2 id="portfolio-lab" class="mb-3 text-base font-semibold text-slate-900 dark:text-white">
          {{ t('គម្រោងពីមន្ទីរអនុវត្ត', 'Practice lab projects') }} ({{ labProjects.length }})
        </h2>
        <ul role="list" :class="[panel, 'divide-y divide-slate-200 dark:divide-student-line']">
          <li v-for="work in labProjects" :key="work.id" class="px-5 py-4">
            <Link :href="`/student/practice-lab/${work.tool ? `tools/${work.tool}` : 'it'}?project=${work.id}`" :class="['font-medium text-slate-900 dark:text-white break-words', titleLink]">{{ work.title }}</Link>
            <p class="text-sm text-slate-600 dark:text-slate-300">{{ [work.tool_name ? t(work.tool_name.km, work.tool_name.en) : work.language === 'mermaid' ? t('ដ្យាក្រាម', 'Diagram') : work.language, work.date].filter(Boolean).join(' · ') }}</p>
          </li>
        </ul>
      </section>

      <section aria-labelledby="portfolio-skills">
        <h2 id="portfolio-skills" class="mb-3 text-base font-semibold text-slate-900 dark:text-white">
          {{ t('លំហាត់ជំនាញដែលបានបញ្ចប់', 'Completed skill exercises') }} ({{ exercises.length }})
        </h2>
        <ul v-if="exercises.length" role="list" :class="[panel, 'divide-y divide-slate-200 dark:divide-student-line']">
          <li v-for="exercise in exercises" :key="exercise.id" class="flex items-center justify-between gap-4 px-5 py-4">
            <div class="min-w-0">
              <p class="font-medium text-slate-900 dark:text-white break-words">
                <Link v-if="exercise.href" :href="exercise.href" :class="titleLink">{{ exercise.title }}</Link>
                <template v-else>{{ exercise.title }}</template>
              </p>
              <p v-if="exercise.date" class="text-sm text-slate-600 dark:text-slate-300">{{ exercise.date }}</p>
            </div>
            <span class="shrink-0 text-sm font-semibold text-slate-900 dark:text-white">{{ exercise.percent }}%</span>
          </li>
        </ul>
        <div v-else :class="[panel, 'px-5 py-5 text-sm text-slate-600 dark:text-slate-300']">
          {{ t('មិនទាន់មានលំហាត់ដែលបានបញ្ចប់ទេ។', 'No completed exercises yet.') }}
          <Link href="/student/skill-practice" class="font-medium text-blue-700 dark:text-blue-300 hover:underline">{{ t('ចាប់ផ្តើមអនុវត្តជំនាញ', 'Start skill practice') }}</Link>
        </div>
      </section>
    </div>
  </StudentLayout>
</template>
