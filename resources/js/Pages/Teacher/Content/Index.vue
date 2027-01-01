<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { FileText, FlaskConical, Layers, Sparkles } from 'lucide-vue-next'
import TeacherLayout from '@/Layouts/TeacherLayout.vue'
import CourseBuilder from '@/Components/Teacher/Builder/CourseBuilder.vue'
import CourseFiles from '@/Components/Teacher/Builder/CourseFiles.vue'
import type { CourseContent } from '@/Components/Teacher/Builder/types'
import { field, isKm, looks, t } from '@/Components/Discussions/desk'
import AiContentTab from './AiContent.vue'
import PracticeLabsTab from './PracticeLabs.vue'

type Tab = 'modules' | 'notes' | 'ai-content' | 'coding-lab'
const props = defineProps<{ tab: string; courses: any[]; content: CourseContent | null; aiContents: any[]; labIntegrations: any[] }>()
const look = looks.staff
const tabs = computed(() => [
  { key: 'modules' as Tab, icon: Layers, name: t('Module និងមេរៀន', 'Modules and lessons') },
  { key: 'notes' as Tab, icon: FileText, name: t('ឯកសារ', 'Files') },
  ...(usePage<any>().props.ai_teaching === false ? [] : [{ key: 'ai-content' as Tab, icon: Sparkles, name: t('មាតិកាដោយ AI', 'AI content') }]),
  { key: 'coding-lab' as Tab, icon: FlaskConical, name: t('បន្ទប់អនុវត្ត', 'Practice lab') },
])
// Older addresses: ?tab=videos, pdfs, slides, practice-lab…
const read = (raw: string): Tab => {
  const word = raw.toLowerCase()
  if (word.startsWith('ai')) return 'ai-content'
  if (word.includes('lab')) return 'coding-lab'
  return /pdf|slide|note|download|file/.test(word) ? 'notes' : 'modules'
}
const active = ref<Tab>(read(props.tab))
watch(() => props.tab, tab => { active.value = read(tab) })
const course = computed(() => props.content?.id ?? null)

const show = (tab: Tab) => {
  active.value = tab
  const url = new URL(window.location.href)
  url.searchParams.set('tab', tab)
  window.history.replaceState(window.history.state, '', url)
  window.dispatchEvent(new Event('elms:tab')) // the sidebar follows
}
const choose = (event: Event) => router.get('/teacher/content', { course_id: (event.target as HTMLSelectElement).value, tab: active.value }, { preserveScroll: true })
</script>

<template>
  <TeacherLayout :title="t('មាតិកាមេរៀន', 'Lesson content')">
    <div class="space-y-5 pb-10">
      <header class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-xl font-bold leading-relaxed text-slate-900 md:text-2xl dark:text-white">{{ t('មាតិកាមេរៀន', 'Lesson content') }}</h1>
        <select v-if="courses.length" data-course :value="course" :aria-label="t('វគ្គសិក្សា', 'Course')" :class="[field, look.focus, 'sm:w-96!']" @change="choose">
          <option v-for="c in courses" :key="c.id" :value="c.id">{{ (isKm() && c.title_kh) || c.title }}</option>
        </select>
      </header>
      <nav class="flex gap-6 overflow-x-auto border-b border-slate-200 dark:border-slate-700" :aria-label="t('ផ្នែក', 'Sections')">
        <button v-for="item in tabs" :key="item.key" type="button" :data-tab="item.key" :aria-current="item.key === active ? 'page' : undefined" class="-mb-px inline-flex h-12 shrink-0 cursor-pointer items-center gap-2 border-b-2 text-[15px]" :class="item.key === active ? [look.line, 'font-medium text-slate-900 dark:text-white'] : 'border-transparent text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white'" @click="show(item.key)">
          <component :is="item.icon" class="size-[18px]" :stroke-width="1.8" aria-hidden="true" />{{ item.name }}
        </button>
      </nav>

      <p v-if="!content" :class="[look.card, 'p-8 text-center text-[15px] leading-relaxed text-slate-700 dark:text-slate-200']">{{ t('អ្នកមិនទាន់មានវគ្គសិក្សាទេ។', 'You have no courses yet.') }}</p>
      <CourseBuilder v-else-if="active === 'modules'" :key="content.id" :course="content" />
      <CourseFiles v-else-if="active === 'notes'" :key="content.id" :course="content" />
      <AiContentTab v-else-if="active === 'ai-content'" :courses="courses" :ai-contents="aiContents" :selected-course-id="course" />
      <PracticeLabsTab v-else :courses="courses" :lab-integrations="labIntegrations" :selected-course-id="course" />
    </div>
  </TeacherLayout>
</template>
