<script setup lang="ts">
import { computed } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { isKm, looks, solid, t } from '@/Components/Discussions/desk'
import FileList from './FileList.vue'
import FilePick from './FilePick.vue'
import type { CourseContent } from './types'

const props = defineProps<{ course: CourseContent }>()
const look = looks.staff
const form = useForm({ files: [] as File[] })
const error = computed(() => Object.values(form.errors)[0])
const send = () => form.post(`/teacher/courses/${props.course.id}/materials`, { preserveScroll: true, preserveState: true, forceFormData: true, onSuccess: () => form.reset() })
const groups = computed(() => [
  { key: 0, name: t('សម្រាប់វគ្គទាំងមូល', 'For the whole course'), files: props.course.files },
  ...props.course.modules.flatMap(module => module.lessons).filter(lesson => lesson.files.length)
    .map(lesson => ({ key: lesson.id, name: (isKm() && lesson.kh_title) || lesson.title, files: lesson.files })),
].filter(group => group.files.length))
</script>

<template>
  <section class="space-y-4" data-course-files>
    <form :class="[look.card, 'space-y-3 px-4 py-5 sm:px-6']" @submit.prevent="send">
      <h3 class="text-lg font-medium leading-relaxed text-slate-900 dark:text-white">{{ t('ដាក់ឯកសារសម្រាប់វគ្គទាំងមូល', 'Add files for the whole course') }}</h3>
      <FilePick v-model="form.files" :error="error" />
      <p v-if="form.progress" role="status" class="text-[15px] leading-relaxed text-slate-800 dark:text-slate-100">{{ (form.progress.percentage ?? 0) < 100 ? t(`កំពុងផ្ញើ ${form.progress.percentage ?? 0}%`, `Sending ${form.progress.percentage ?? 0}%`) : t('កំពុងរក្សាទុក…', 'Saving…') }}</p>
      <button v-if="form.files.length" type="submit" :disabled="form.processing" :class="[solid, look.solid]">{{ t('ដាក់ឯកសារ', 'Add files') }}</button>
    </form>
    <div v-for="group in groups" :key="group.key" :class="[look.card, 'px-4 py-4 sm:px-6']">
      <h3 class="mb-1 text-base font-medium leading-relaxed text-slate-900 dark:text-white">{{ group.name }}</h3>
      <FileList :files="group.files" />
    </div>
    <p v-if="!groups.length" :class="[look.card, 'px-6 py-10 text-center text-[15px] leading-relaxed text-slate-700 dark:text-slate-200']">{{ t('វគ្គនេះមិនទាន់មានឯកសារ', 'This course has no files yet') }}</p>
  </section>
</template>
