<script setup lang="ts">
import { computed, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { field, isKm, label, looks, outline, problem, solid, t, type CourseOption } from '@/Components/Discussions/desk'

const props = defineProps<{ courses: CourseOption[] }>()
const emit = defineEmits<{ close: [] }>()
// A lesson page can open this form with its course and lesson already chosen.
const query = new URLSearchParams(window.location.search)
const asked = props.courses.find(c => c.id === Number(query.get('course')))
const form = useForm({
  course_id: asked?.id ?? (props.courses.length === 1 ? props.courses[0].id : ('' as number | '')),
  lesson_id: asked?.lessons?.find(l => l.id === Number(query.get('lesson')))?.id ?? ('' as number | ''),
  title: '', detail: '', urgent: false,
})
const course = computed(() => props.courses.find(c => c.id === form.course_id))
watch(() => form.data(), (now, before) => { for (const key of Object.keys(now) as (keyof typeof now)[]) if (now[key] !== before[key]) form.clearErrors(key) })
watch(() => form.course_id, () => { form.lesson_id = '' })
const save = () => form.transform(data => ({ ...data, lesson_id: data.lesson_id || null })).post('/student/discussions/questions', { preserveScroll: true, onSuccess: () => emit('close') })
const input = [field, looks.student.focus]
</script>

<template>
  <form :class="[looks.student.card, 'p-4 sm:p-6']" novalidate @submit.prevent="save">
    <h2 class="text-lg font-medium leading-relaxed text-slate-900 dark:text-white">{{ t('សួរសំណួរទៅគ្រូ', 'Ask your teacher') }}</h2>
    <div class="mt-4 max-w-3xl space-y-4">
      <div class="grid gap-4 sm:grid-cols-2">
        <div><label for="qs-course" :class="label">{{ t('វគ្គសិក្សា', 'Course') }}</label>
          <select id="qs-course" v-model="form.course_id" :class="input"><option value="" disabled>{{ t('ជ្រើសវគ្គ', 'Choose a course') }}</option><option v-for="c in courses" :key="c.id" :value="c.id">{{ isKm() ? c.title_kh : c.title }}</option></select>
          <p v-if="form.errors.course_id" role="alert" :class="problem">{{ form.errors.course_id }}</p>
          <p v-else-if="course" class="mt-1.5 text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ course.teacher ? t(`ផ្ញើទៅ ${course.teacher_kh}`, `Goes to ${course.teacher}`) : t('វគ្គនេះមិនទាន់មានគ្រូទេ', 'This course has no teacher yet') }}</p></div>
        <div><label for="qs-lesson" :class="label">{{ t('មេរៀន (មិនចាំបាច់)', 'Lesson (optional)') }}</label>
          <select id="qs-lesson" v-model="form.lesson_id" :disabled="!course?.lessons?.length" :class="[input, 'disabled:opacity-60']"><option value="">{{ t('សំណួរទូទៅ', 'General question') }}</option><option v-for="l in course?.lessons" :key="l.id" :value="l.id">{{ isKm() ? l.title_kh : l.title }}</option></select></div>
      </div>
      <div><label for="qs-title" :class="label">{{ t('សំណួរ', 'Question') }}</label><input id="qs-title" v-model="form.title" maxlength="200" :placeholder="t('ឧ. ហេតុអ្វី loop របស់ខ្ញុំមិនឈប់?', 'e.g. Why does my loop never stop?')" :class="input" /><p v-if="form.errors.title" role="alert" :class="problem">{{ form.errors.title }}</p></div>
      <div><label for="qs-detail" :class="label">{{ t('ព័ត៌មានបន្ថែម (មិនចាំបាច់)', 'More detail (optional)') }}</label><textarea id="qs-detail" v-model="form.detail" rows="4" maxlength="5000" :placeholder="t('អ្វីដែលអ្នកបានសាក កូដ ឬសារ error', 'What you tried, your code or the error message')" :class="input"></textarea><p v-if="form.errors.detail" role="alert" :class="problem">{{ form.errors.detail }}</p></div>
      <label class="flex min-h-11 cursor-pointer items-center gap-3 text-[15px] leading-relaxed text-slate-800 dark:text-slate-100"><input v-model="form.urgent" type="checkbox" class="size-5 accent-violet-600" />{{ t('បន្ទាន់ (ជិតផុតកំណត់ ឬជិតប្រឡង)', 'Urgent (a deadline or exam is close)') }}</label>
      <div class="flex flex-wrap gap-3"><button type="submit" :disabled="form.processing" :class="[solid, looks.student.solid]">{{ form.processing ? t('កំពុងផ្ញើ...', 'Sending...') : t('ផ្ញើទៅគ្រូ', 'Send to teacher') }}</button><button type="button" :class="outline" @click="emit('close')">{{ t('បោះបង់', 'Cancel') }}</button></div>
    </div>
  </form>
</template>
