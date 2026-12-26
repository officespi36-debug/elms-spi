<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { Megaphone, MessagesSquare, CircleHelp, Plus, Search } from 'lucide-vue-next'
import TeacherLayout from '@/Layouts/TeacherLayout.vue'
import TopicForm from '@/Components/Discussions/TopicForm.vue'
import TopicList from '@/Components/Discussions/TopicList.vue'
import AnnouncementDesk from './AnnouncementDesk.vue'
import QuestionDesk from './QuestionDesk.vue'
import { field, isKm, looks, solid, t, type CourseOption } from '@/Components/Discussions/desk'

type Tab = 'questions' | 'topics' | 'announcements'
const props = defineProps<{ tab: Tab; open: number | null; courses: CourseOption[]; counts: Record<Tab, number>; rows: any[] }>()
const look = looks.staff
const tabs = computed(() => [
  { key: 'questions' as Tab, icon: CircleHelp, name: t('សំណួររបស់និស្សិត', 'Student questions'), add: '', empty: t('មិនមានសំណួរ', 'No questions'), hint: t('សំណួរពីវគ្គរបស់អ្នកនឹងបង្ហាញនៅទីនេះ។', 'Questions from your courses appear here.') },
  { key: 'topics' as Tab, icon: MessagesSquare, name: t('ពិភាក្សាក្នុងវគ្គ', 'Course topics'), add: t('ប្រធានបទថ្មី', 'New topic'), empty: t('មិនទាន់មានប្រធានបទ', 'No topics yet'), hint: t('បើកប្រធានបទ ដើម្បីឲ្យនិស្សិតពិភាក្សា។', 'Open a topic for your students to discuss.') },
  { key: 'announcements' as Tab, icon: Megaphone, name: t('សេចក្តីប្រកាស', 'Announcements'), add: t('សេចក្តីប្រកាសថ្មី', 'New announcement'), empty: t('មិនទាន់មានសេចក្តីប្រកាស', 'No announcements yet'), hint: t('និស្សិតក្នុងវគ្គឃើញវានៅ Dashboard និងកណ្ដឹង។', 'Students of the course see it on their dashboard and under the bell.') },
])
const here = computed(() => tabs.value.find(item => item.key === props.tab)!)
const adding = ref(false)
const words = ref('')
const course = ref<number | ''>('')
watch(() => props.tab, () => { adding.value = false; words.value = '' })
const shown = computed(() => {
  const w = words.value.trim().toLowerCase()
  return props.rows.filter(row => (!course.value || row.course_id === course.value)
    && (!w || [row.title, row.detail, row.body, row.answer, row.student, row.student_kh, row.code].some(text => String(text ?? '').toLowerCase().includes(w))))
})
let timer: ReturnType<typeof setInterval> | undefined
onMounted(() => { timer = setInterval(() => { if (!document.hidden && navigator.onLine) router.reload({ only: ['rows', 'counts'], showProgress: false }) }, 45_000) })
onUnmounted(() => clearInterval(timer))
</script>

<template>
  <TeacherLayout :title="t('ការពិភាក្សា និងសេចក្តីប្រកាស', 'Discussions and announcements')">
    <div class="space-y-5 pb-10">
      <header class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-xl font-bold leading-relaxed text-slate-900 md:text-2xl dark:text-white">{{ t('ការពិភាក្សា និងសេចក្តីប្រកាស', 'Discussions and announcements') }}</h1>
        <button v-if="here.add && courses.length && !adding" type="button" data-add :class="[solid, look.solid]" @click="adding = true"><Plus class="size-5" aria-hidden="true" />{{ here.add }}</button>
      </header>
      <nav class="flex gap-6 overflow-x-auto border-b border-slate-200 dark:border-slate-700" :aria-label="t('ផ្នែក', 'Sections')">
        <Link v-for="item in tabs" :key="item.key" :href="`/teacher/discussions?tab=${item.key}`" :data-tab="item.key" :aria-current="item.key === tab ? 'page' : undefined" class="-mb-px inline-flex h-12 shrink-0 items-center gap-2 border-b-2 text-[15px]" :class="item.key === tab ? [look.line, 'font-medium text-slate-900 dark:text-white'] : 'border-transparent text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white'">
          <component :is="item.icon" class="size-[18px]" :stroke-width="1.8" aria-hidden="true" />{{ item.name }} <span class="tabular-nums">{{ counts[item.key] }}</span>
        </Link>
      </nav>

      <p v-if="!courses.length" :class="[look.card, 'p-8 text-center text-[15px] leading-relaxed text-slate-700 dark:text-slate-200']">{{ t('អ្នកមិនទាន់មានវគ្គសិក្សាទេ។', 'You have no courses yet.') }}</p>
      <template v-else>
        <TopicForm v-if="adding && tab === 'topics'" :courses="courses" look="staff" to="/teacher/discussions/topics" @close="adding = false" />
        <div v-if="rows.length" class="flex flex-wrap gap-3">
          <div class="relative min-w-56 flex-1 sm:max-w-sm"><Search class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-500 dark:text-slate-400" aria-hidden="true" /><input v-model="words" type="search" :aria-label="t('ស្វែងរក', 'Search')" :placeholder="t('ស្វែងរក', 'Search')" :class="[field, look.focus, 'pl-10']" /></div>
          <select v-if="courses.length > 1" v-model="course" :aria-label="t('វគ្គសិក្សា', 'Course')" :class="[field, look.focus, 'sm:w-72!']"><option value="">{{ t('គ្រប់វគ្គ', 'All courses') }}</option><option v-for="c in courses" :key="c.id" :value="c.id">{{ isKm() ? c.title_kh : c.title }}</option></select>
        </div>
        <AnnouncementDesk v-if="tab === 'announcements'" v-model:adding="adding" :rows="shown" :courses="courses" />
        <template v-if="shown.length">
          <QuestionDesk v-if="tab === 'questions'" :rows="shown" :open-id="open" />
          <TopicList v-else-if="tab === 'topics'" :rows="shown" look="staff" base="/teacher/discussions/topics" :open-id="open" />
        </template>
        <div v-else-if="!adding" :class="[look.card, 'px-6 py-12 text-center']">
          <p class="text-lg leading-relaxed text-slate-900 dark:text-white">{{ rows.length ? t('រកមិនឃើញ', 'Nothing found') : here.empty }}</p>
          <p v-if="!rows.length" class="mt-1 text-[15px] leading-relaxed text-slate-600 dark:text-slate-300">{{ here.hint }}</p>
        </div>
      </template>
    </div>
  </TeacherLayout>
</template>
