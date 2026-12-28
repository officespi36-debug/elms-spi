<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch, type Component } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { CircleHelp, LifeBuoy, Lightbulb, MessagesSquare, Plus, Search } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import TopicForm from '@/Components/Discussions/TopicForm.vue'
import TopicList from '@/Components/Discussions/TopicList.vue'
import QuestionForm from './QuestionForm.vue'
import QuestionList from './QuestionList.vue'
import TicketForm from './TicketForm.vue'
import TicketList from './TicketList.vue'
import { field, looks, solid, t, type CourseOption, type QuestionRow, type TicketRow, type TopicRow } from '@/Components/Discussions/desk'

type Tab = 'questions' | 'topics' | 'answers' | 'support'
const props = defineProps<{ tab: Tab; asking: boolean; open: number | null; courses: CourseOption[]; counts: Record<Tab, number>; rows: any[] }>()

const look = looks.student
const tabs = computed<{ key: Tab; href: string; name: string; icon: Component; about: string; add?: string; empty: string; hint: string }[]>(() => [
  { key: 'questions', href: '/student/discussions/my-questions', icon: CircleHelp, name: t('សំណួរទៅគ្រូ', 'Ask my teacher'), add: t('សួរសំណួរ', 'Ask a question'),
    about: t('សំណួរទៅដល់គ្រូនៃវគ្គនោះផ្ទាល់។ ពេលគ្រូឆ្លើយ អ្នកទទួលការជូនដំណឹង។', 'Your question goes straight to the teacher of the course. You are notified when they answer.'),
    empty: t('អ្នកមិនទាន់បានសួរសំណួរ', 'You have not asked anything yet'), hint: t('មិនយល់មេរៀនត្រង់ណា? សួរគ្រូបានគ្រប់ពេល។', 'Stuck on a lesson? Ask your teacher any time.') },
  { key: 'topics', href: '/student/discussions/course-discussions', icon: MessagesSquare, name: t('ពិភាក្សាក្នុងវគ្គ', 'Course topics'), add: t('ប្រធានបទថ្មី', 'New topic'),
    about: t('និស្សិត និងគ្រូក្នុងវគ្គដែលអ្នករៀន អាចអាន និងឆ្លើយ។', 'Students and teachers of your courses can read and reply.'),
    empty: t('មិនទាន់មានប្រធានបទ', 'No topics yet'), hint: t('ចាប់ផ្តើមការពិភាក្សាដំបូងជាមួយមិត្តរួមថ្នាក់។', 'Start the first discussion with your classmates.') },
  { key: 'answers', href: '/student/discussions/faq', icon: Lightbulb, name: t('ចម្លើយដែលគ្រូចែករំលែក', 'Shared answers'),
    about: t('សំណួរដែលនិស្សិតសួរញឹកញាប់ និងចម្លើយរបស់គ្រូ។', 'Common questions, answered by your teachers.'),
    empty: t('មិនទាន់មានចម្លើយដែលបានចែករំលែក', 'No shared answers yet'), hint: t('ពេលគ្រូចែករំលែកចម្លើយ វានឹងបង្ហាញនៅទីនេះ។', 'Answers your teachers share appear here.') },
  { key: 'support', href: '/student/discussions/tickets', icon: LifeBuoy, name: t('ជំនួយពីការិយាល័យ', 'Support office'), add: t('ស្នើសុំជំនួយ', 'Ask for help'),
    about: t('សម្រាប់បញ្ហាគណនី ការបង់ប្រាក់ ឬប្រព័ន្ធ។', 'For problems with your account, payments or the system.'),
    empty: t('អ្នកមិនទាន់មានសំណើជំនួយ', 'You have no support requests'), hint: t('មានបញ្ហាអ្វី? ការិយាល័យនឹងឆ្លើយអ្នកនៅទីនេះ។', 'Something wrong? The office replies to you here.') },
])
const here = computed(() => tabs.value.find(item => item.key === props.tab)!)
const needsCourse = computed(() => props.tab === 'questions' || props.tab === 'topics')
const canAdd = computed(() => !!here.value.add && (!needsCourse.value || props.courses.length > 0))
const adding = ref(props.asking && canAdd.value)
const words = ref('')
watch(() => [props.tab, props.asking], () => { adding.value = props.asking && canAdd.value; words.value = '' })

const shown = computed(() => {
  const w = words.value.trim().toLowerCase()
  return w ? props.rows.filter(row => [row.title, row.detail, row.body, row.answer, row.subject, row.course, row.course_kh, row.code].some(text => String(text ?? '').toLowerCase().includes(w))) : props.rows
})

// Answers arrive while the page is open.
let timer: ReturnType<typeof setInterval> | undefined
onMounted(() => { timer = setInterval(() => { if (!document.hidden && navigator.onLine) router.reload({ only: ['rows', 'counts'], showProgress: false }) }, 45_000) })
onUnmounted(() => clearInterval(timer))
</script>

<template>
  <StudentLayout :title="t('សំណួរ និងការពិភាក្សា', 'Questions and discussions')">
    <div class="space-y-6 pb-12">
      <header class="flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
          <h1 class="text-2xl font-medium leading-relaxed text-slate-900 md:text-3xl md:leading-relaxed dark:text-white">{{ t('សំណួរ និងការពិភាក្សា', 'Questions and discussions') }}</h1>
          <p class="max-w-2xl text-[15px] leading-relaxed text-slate-600 dark:text-slate-300">{{ here.about }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
          <Link href="/student/messages" class="inline-flex h-11 items-center gap-2 rounded-[10px] border border-slate-300 px-4 text-sm text-slate-800 hover:border-slate-500 dark:border-white/[0.16] dark:text-slate-100 dark:hover:border-white/40"><img :src="'/images/glyphs/message.svg'" alt="" width="20" height="20" class="size-5" />{{ t('សារ', 'Messages') }}</Link>
          <button v-if="canAdd && !adding" type="button" data-add :class="[solid, look.solid]" @click="adding = true"><Plus class="size-5" aria-hidden="true" />{{ here.add }}</button>
        </div>
      </header>

      <nav class="custom-scrollbar flex gap-6 overflow-x-auto border-b border-slate-200 dark:border-white/[0.1]" :aria-label="t('ផ្នែក', 'Sections')">
        <Link v-for="item in tabs" :key="item.key" :href="item.href" :data-tab="item.key" :aria-current="item.key === tab ? 'page' : undefined" class="-mb-px inline-flex h-12 shrink-0 items-center gap-2 border-b-2 text-[15px] transition-colors" :class="item.key === tab ? [look.line, 'font-medium text-slate-900 dark:text-white'] : 'border-transparent text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white'">
          <component :is="item.icon" class="size-[18px]" :stroke-width="1.8" aria-hidden="true" />{{ item.name }} <span class="tabular-nums text-slate-600 dark:text-slate-300">{{ counts[item.key] }}</span>
        </Link>
      </nav>

      <template v-if="adding">
        <QuestionForm v-if="tab === 'questions'" :courses="courses" @close="adding = false" />
        <TopicForm v-else-if="tab === 'topics'" :courses="courses" look="student" to="/student/discussions/threads" @close="adding = false" />
        <TicketForm v-else-if="tab === 'support'" @close="adding = false" />
      </template>

      <p v-if="needsCourse && !courses.length" :class="[look.card, 'px-6 py-5 text-[15px] leading-relaxed text-slate-700 dark:text-slate-200']">
        {{ t('ចុះឈ្មោះវគ្គមួយជាមុន ទើបអាចសួរគ្រូ ឬពិភាក្សាបាន។', 'Enroll in a course first to ask a teacher or join a discussion.') }}
        <Link href="/student/browse" class="font-medium underline-offset-4 hover:underline" :class="look.text">{{ t('ស្វែងរកវគ្គ', 'Browse courses') }}</Link>
      </p>

      <div v-if="rows.length > 5" class="relative max-w-md">
        <Search class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-500 dark:text-slate-400" aria-hidden="true" />
        <input v-model="words" type="search" :aria-label="t('ស្វែងរក', 'Search')" :placeholder="t('ស្វែងរក', 'Search')" :class="[field, look.focus, 'pl-10']" />
      </div>

      <template v-if="shown.length">
        <QuestionList v-if="tab === 'questions' || tab === 'answers'" :key="tab" :rows="(shown as QuestionRow[])" :shared="tab === 'answers'" :open-id="open" />
        <TopicList v-else-if="tab === 'topics'" :rows="(shown as TopicRow[])" look="student" base="/student/discussions/threads" :open-id="open" />
        <TicketList v-else :rows="(shown as TicketRow[])" :open-id="open" />
      </template>
      <div v-else-if="!adding" :class="[look.card, 'flex flex-col items-center px-6 py-14 text-center']">
        <component :is="here.icon" class="size-8 text-slate-500 dark:text-slate-400" :stroke-width="1.5" aria-hidden="true" />
        <p class="mt-4 text-lg leading-relaxed text-slate-900 dark:text-white">{{ words ? t('រកមិនឃើញ', 'Nothing found') : here.empty }}</p>
        <p class="mt-1 max-w-md text-[15px] leading-relaxed text-slate-600 dark:text-slate-300">{{ words ? t('សូមសាកពាក្យផ្សេង។', 'Try another word.') : here.hint }}</p>
      </div>
    </div>
  </StudentLayout>
</template>
