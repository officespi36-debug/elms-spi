<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Link, router, useForm } from '@inertiajs/vue3'
import { CircleCheck, Circle, ClipboardList, FileText, Layers, Settings, Users } from 'lucide-vue-next'
import TeacherLayout from '@/Layouts/TeacherLayout.vue'
import CourseBuilder from '@/Components/Teacher/Builder/CourseBuilder.vue'
import CourseFiles from '@/Components/Teacher/Builder/CourseFiles.vue'
import type { CourseContent } from '@/Components/Teacher/Builder/types'
import { field, isKm, label, looks, outline, problem, solid, t } from '@/Components/Discussions/desk'

interface CourseFacts {
  id: number; title: string; title_kh: string | null; code: string; description: string | null
  status: string; learning_mode: string; is_paid: boolean; price: string | number | null
  rejection_note: string | null; major: string | null; major_kh: string | null
}
type Tab = 'overview' | 'curriculum' | 'files' | 'students' | 'settings'
const props = defineProps<{
  course: CourseFacts; tab: string; content: CourseContent
  students: { id: number; name: string; name_kh: string; email: string; finished: number }[]
  quizzes: { id: number; title: string; type: string; status: string | null }[]
}>()
const look = looks.staff
const tabs = computed(() => [
  { key: 'overview' as Tab, icon: ClipboardList, name: t('ទិដ្ឋភាពរួម', 'Overview') },
  { key: 'curriculum' as Tab, icon: Layers, name: t('Module និងមេរៀន', 'Modules and lessons') },
  { key: 'files' as Tab, icon: FileText, name: t('ឯកសារ', 'Files') },
  { key: 'students' as Tab, icon: Users, name: t('និស្សិត', 'Students') },
  { key: 'settings' as Tab, icon: Settings, name: t('ការកំណត់', 'Settings') },
])
const read = (raw: string): Tab => tabs.value.find(item => item.key === raw)?.key ?? 'overview'
const active = ref<Tab>(read(props.tab))
watch(() => props.tab, tab => { active.value = read(tab) })
const show = (tab: Tab) => {
  active.value = tab
  const url = new URL(window.location.href)
  url.searchParams.set('tab', tab)
  window.history.replaceState(window.history.state, '', url)
}

const name = computed(() => (isKm() && props.course.title_kh) || props.course.title)
const lessons = computed(() => props.content.modules.flatMap(module => module.lessons))
const files = computed(() => props.content.files.length + lessons.value.reduce((sum, lesson) => sum + lesson.files.length, 0))
const STATUS: Record<string, [string, string, string]> = {
  published: ['បានផ្សព្វផ្សាយ', 'Published', 'text-emerald-800 dark:text-emerald-300'],
  pending: ['រង់ចាំការអនុម័ត', 'Waiting for approval', 'text-amber-800 dark:text-amber-300'],
  rejected: ['មិនបានអនុម័ត', 'Not approved', 'text-rose-700 dark:text-rose-300'],
  archived: ['បានទុកក្នុងប័ណ្ណសារ', 'Archived', 'text-slate-700 dark:text-slate-200'],
  draft: ['សេចក្តីព្រាង', 'Draft', 'text-slate-700 dark:text-slate-200'],
}
const status = computed(() => STATUS[props.course.status] ?? STATUS.draft)
const facts = computed(() => [
  [t('និស្សិត', 'Students'), props.students.length], ['Module', props.content.modules.length], [t('មេរៀន', 'Lessons'), lessons.value.length],
  [t('ឯកសារ', 'Files'), files.value], [t('កម្រងសំណួរ', 'Quizzes'), props.quizzes.length],
] as [string, number][])
// The same rules as publishing in Teacher\CourseController.
const needs = computed(() => [
  { done: !!props.course.description, text: t('ការពណ៌នាវគ្គ', 'Course description') },
  { done: !!props.course.major, text: t('ជំនាញ', 'Major') },
  { done: props.content.modules.length > 0, text: t('Module យ៉ាងតិច ១', 'At least 1 module') },
  { done: lessons.value.length > 0, text: t('មេរៀនយ៉ាងតិច ១', 'At least 1 lesson') },
  { done: !props.course.is_paid || Number(props.course.price) > 0, text: t('តម្លៃវគ្គ', 'Course price') },
])
const ready = computed(() => needs.value.every(item => item.done))
const sending = ref(false)
const submit = () => router.post(`/teacher/courses/${props.course.id}/submit`, {}, { preserveScroll: true, onStart: () => { sending.value = true }, onFinish: () => { sending.value = false } })

const percent = (finished: number) => (lessons.value.length ? Math.min(100, Math.round((finished / lessons.value.length) * 100)) : 0)

const form = useForm({
  title: props.course.title, code: props.course.code,
  learning_mode: props.course.learning_mode, is_paid: props.course.is_paid, price: Number(props.course.price ?? 0),
})
const save = () => form.put(`/teacher/courses/${props.course.id}`, { preserveScroll: true, preserveState: true })
</script>

<template>
  <TeacherLayout :title="name">
    <div class="space-y-5 pb-10">
      <header class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
          <h1 class="break-words text-xl font-bold leading-relaxed text-slate-900 md:text-2xl dark:text-white">{{ name }}</h1>
          <p class="text-[15px] leading-relaxed text-slate-600 dark:text-slate-300">{{ course.code }}<template v-if="course.major"> · {{ isKm() ? course.major_kh : course.major }}</template> · <span class="font-medium" :class="status[2]">{{ t(status[0], status[1]) }}</span></p>
        </div>
        <button v-if="['draft', 'rejected'].includes(course.status)" type="button" :disabled="!ready || sending" :class="[solid, look.solid]" @click="submit">{{ t('ស្នើសុំការអនុម័ត', 'Send for approval') }}</button>
      </header>
      <p v-if="course.status === 'rejected' && course.rejection_note" class="rounded-xl bg-rose-50 px-4 py-3 text-[15px] leading-relaxed text-slate-900 dark:bg-rose-950/40 dark:text-white">{{ course.rejection_note }}</p>
      <nav class="flex gap-6 overflow-x-auto border-b border-slate-200 dark:border-slate-700" :aria-label="t('ផ្នែក', 'Sections')">
        <button v-for="item in tabs" :key="item.key" type="button" :data-tab="item.key" :aria-current="item.key === active ? 'page' : undefined" class="-mb-px inline-flex h-12 shrink-0 cursor-pointer items-center gap-2 border-b-2 text-[15px]" :class="item.key === active ? [look.line, 'font-medium text-slate-900 dark:text-white'] : 'border-transparent text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white'" @click="show(item.key)">
          <component :is="item.icon" class="size-[18px]" :stroke-width="1.8" aria-hidden="true" />{{ item.name }}
        </button>
      </nav>

      <template v-if="active === 'overview'">
        <dl :class="[look.card, 'grid grid-cols-2 gap-x-6 gap-y-5 px-4 py-5 sm:grid-cols-5 sm:px-6']">
          <div v-for="[title, value] in facts" :key="title"><dt class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ title }}</dt><dd class="text-2xl font-medium tabular-nums text-slate-900 dark:text-white">{{ value }}</dd></div>
        </dl>
        <div class="grid items-start gap-5 lg:grid-cols-2">
          <section :class="[look.card, 'px-4 py-5 sm:px-6']">
            <h2 class="text-lg font-medium leading-relaxed text-slate-900 dark:text-white">{{ t('តម្រូវការមុនផ្សព្វផ្សាយ', 'Needed before publishing') }}</h2>
            <ul class="mt-2 space-y-2">
              <li v-for="item in needs" :key="item.text" class="flex items-center gap-2.5 text-[15px] leading-relaxed text-slate-800 dark:text-slate-100">
                <component :is="item.done ? CircleCheck : Circle" class="size-5 shrink-0" :class="item.done ? 'text-emerald-700 dark:text-emerald-300' : 'text-slate-500 dark:text-slate-400'" aria-hidden="true" />{{ item.text }}<span class="sr-only">{{ item.done ? t('រួចរាល់', 'done') : t('នៅខ្វះ', 'missing') }}</span>
              </li>
            </ul>
          </section>
          <section :class="[look.card, 'px-4 py-5 sm:px-6']">
            <h2 class="text-lg font-medium leading-relaxed text-slate-900 dark:text-white">{{ t('កម្រងសំណួរ និងកិច្ចការ', 'Quizzes and assignments') }}</h2>
            <ul v-if="quizzes.length" class="mt-2 divide-y divide-slate-200 dark:divide-slate-700"><li v-for="quiz in quizzes" :key="quiz.id" class="flex items-center justify-between gap-3 py-2 text-[15px] leading-relaxed text-slate-800 dark:text-slate-100"><span class="min-w-0 break-words">{{ quiz.title }}</span><span class="shrink-0 text-sm text-slate-600 dark:text-slate-300">{{ quiz.status === 'published' ? t('បានផ្សព្វផ្សាយ', 'Published') : t('សេចក្តីព្រាង', 'Draft') }}</span></li></ul>
            <p v-else class="mt-2 text-[15px] leading-relaxed text-slate-600 dark:text-slate-300">{{ t('មិនទាន់មាន', 'None yet') }}</p>
            <Link href="/teacher/assessment?tab=quizzes" :class="[outline, 'mt-4']">{{ t('គ្រប់គ្រងកម្រងសំណួរ', 'Manage quizzes') }}</Link>
          </section>
        </div>
      </template>

      <CourseBuilder v-else-if="active === 'curriculum'" :course="content" />
      <CourseFiles v-else-if="active === 'files'" :course="content" />

      <template v-else-if="active === 'students'">
        <ul v-if="students.length" :class="[look.card, 'divide-y divide-slate-200 dark:divide-slate-700']">
          <li v-for="student in students" :key="student.id" data-student class="flex flex-wrap items-center gap-x-6 gap-y-2 px-4 py-3 sm:px-6">
            <div class="min-w-48 flex-1"><p class="break-words text-base leading-relaxed text-slate-900 dark:text-white">{{ isKm() ? student.name_kh : student.name }}</p><p class="break-all text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ student.email }}</p></div>
            <div class="w-full sm:w-64">
              <p class="flex justify-between text-sm leading-relaxed text-slate-700 dark:text-slate-200"><span>{{ t(`${student.finished} នៃ ${lessons.length} មេរៀន`, `${student.finished} of ${lessons.length} lessons`) }}</span><span class="tabular-nums">{{ percent(student.finished) }}%</span></p>
              <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700"><div class="h-full rounded-full bg-blue-600 dark:bg-blue-400" :style="{ width: `${percent(student.finished)}%` }"></div></div>
            </div>
          </li>
        </ul>
        <p v-else :class="[look.card, 'px-6 py-12 text-center text-[15px] leading-relaxed text-slate-700 dark:text-slate-200']">{{ t('មិនទាន់មាននិស្សិតចុះឈ្មោះ', 'No students have enrolled yet') }}</p>
      </template>

      <form v-else :class="[look.card, 'max-w-3xl space-y-5 px-4 py-5 sm:px-6']" novalidate @submit.prevent="save">
        <fieldset>
          <legend :class="label">{{ t('របៀបរៀន', 'How it is taught') }}</legend>
          <label v-for="mode in [['instructor_led', t('មានគ្រូដឹកនាំ', 'Led by a teacher')], ['self_paced', t('រៀនដោយខ្លួនឯង', 'Self-paced')]]" :key="mode[0]" class="flex min-h-11 cursor-pointer items-center gap-3 text-[15px] leading-relaxed text-slate-800 dark:text-slate-100"><input v-model="form.learning_mode" type="radio" name="mode" :value="mode[0]" class="size-5 accent-blue-600">{{ mode[1] }}</label>
        </fieldset>
        <label class="flex min-h-11 cursor-pointer items-center gap-3 text-[15px] leading-relaxed text-slate-800 dark:text-slate-100"><input v-model="form.is_paid" type="checkbox" class="size-5 accent-blue-600">{{ t('វគ្គបង់ប្រាក់', 'Paid course') }}</label>
        <div v-if="form.is_paid" class="max-w-xs"><label for="price" :class="label">{{ t('តម្លៃ (USD)', 'Price (USD)') }}</label><input id="price" v-model.number="form.price" type="number" min="0" step="0.01" :class="[field, look.focus]"><p v-if="form.errors.price" role="alert" :class="problem">{{ form.errors.price }}</p></div>
        <button type="submit" :disabled="form.processing" :class="[solid, look.solid]">{{ t('រក្សាទុក', 'Save') }}</button>
      </form>
    </div>
  </TeacherLayout>
</template>
