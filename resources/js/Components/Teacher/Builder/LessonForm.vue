<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { Check } from 'lucide-vue-next'
import { field, label, looks, outline, problem, solid, t } from '@/Components/Discussions/desk'
import { parseVideoLink } from '@/composables/videoLink'
import FileList from './FileList.vue'
import FilePick from './FilePick.vue'
import type { LessonRow } from './types'

const props = defineProps<{ moduleId: number; lesson?: LessonRow }>()
const emit = defineEmits<{ close: [] }>()
const look = looks.staff
const uid = props.lesson ? `l${props.lesson.id}` : `m${props.moduleId}`
const form = useForm({
  title: props.lesson?.title ?? '',
  kh_title: props.lesson?.kh_title ?? '',
  video_url: props.lesson?.video_url ?? '',
  minutes: props.lesson?.seconds ? String(Math.round(props.lesson.seconds / 6) / 10) : '',
  content: props.lesson?.content ?? '',
  downloadable: props.lesson?.downloadable ?? true,
  files: [] as File[],
})
// What was missing may just have been added.
watch(() => [form.video_url, form.content, form.files.length], () => form.clearErrors())
const first = ref<HTMLInputElement>()
onMounted(() => first.value?.focus({ preventScroll: true }))

const video = computed(() => parseVideoLink(form.video_url))
const direct = computed(() => /^(https:\/\/\S+|\/(?!\/)\S+)\.(mp4|webm|m4v)$/i.test(form.video_url.trim()))
const kept = computed(() => !!props.lesson?.video_url && form.video_url.trim() === props.lesson.video_url.trim())
const linkWrong = computed(() => !!form.video_url.trim() && !video.value && !direct.value && !kept.value)
const fileError = computed(() => Object.entries(form.errors).find(([key]) => key.startsWith('files'))?.[1])

const save = () => {
  if (linkWrong.value) return
  // Files can only travel in a POST, so a change is sent as one too.
  form.transform(data => ({ ...data, downloadable: data.downloadable ? 1 : 0, minutes: data.minutes === '' ? null : data.minutes, ...(props.lesson ? { _method: 'put' } : {}) }))
    .post(props.lesson ? `/teacher/lessons/${props.lesson.id}` : `/teacher/modules/${props.moduleId}/lessons`, {
      preserveScroll: true, preserveState: true, forceFormData: true, onSuccess: () => emit('close'),
    })
}
</script>

<template>
  <form class="space-y-4 bg-slate-50 px-4 py-5 sm:px-6 dark:bg-slate-900/40" novalidate data-lesson-form @submit.prevent="save">
    <div class="grid gap-4 md:grid-cols-2">
      <div>
        <label :for="`t-${uid}`" :class="label">{{ t('ចំណងជើង (អង់គ្លេស)', 'Title') }}</label>
        <input :id="`t-${uid}`" ref="first" v-model="form.title" name="title" maxlength="255" :aria-invalid="!!form.errors.title" :class="[field, look.focus]">
        <p v-if="form.errors.title" role="alert" :class="problem">{{ form.errors.title }}</p>
      </div>
      <div>
        <label :for="`k-${uid}`" :class="label">{{ t('ចំណងជើងខ្មែរ (បើមាន)', 'Khmer title (optional)') }}</label>
        <input :id="`k-${uid}`" v-model="form.kh_title" name="kh_title" maxlength="255" lang="km" :class="[field, look.focus]">
      </div>
    </div>
    <div class="grid gap-4 md:grid-cols-[1fr_11rem]">
      <div>
        <label :for="`v-${uid}`" :class="label">{{ t('តំណវីដេអូ (បើមាន)', 'Video link (optional)') }}</label>
        <input :id="`v-${uid}`" v-model="form.video_url" name="video_url" inputmode="url" maxlength="255" placeholder="https://www.youtube.com/watch?v=…" :aria-invalid="linkWrong || !!form.errors.video_url" :aria-describedby="`vh-${uid}`" :class="[field, look.focus]">
        <p v-if="linkWrong || form.errors.video_url" :id="`vh-${uid}`" role="alert" :class="problem">{{ linkWrong ? t('សូមដាក់តំណ YouTube, Vimeo ឬឯកសារ .mp4 (https)។', 'Please use a YouTube, Vimeo or .mp4 link.') : form.errors.video_url }}</p>
        <p v-else :id="`vh-${uid}`" class="mt-1.5 flex items-center gap-1.5 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
          <template v-if="video || direct"><Check class="size-4 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />{{ video ? (video.provider === 'youtube' ? 'YouTube' : 'Vimeo') : t('ឯកសារវីដេអូ', 'Video file') }}</template>
          <template v-else>{{ t('YouTube, Vimeo ឬតំណ .mp4', 'YouTube, Vimeo or an .mp4 link') }}</template>
        </p>
      </div>
      <div>
        <label :for="`d-${uid}`" :class="label">{{ t('រយៈពេល (នាទី)', 'Length (minutes)') }}</label>
        <input :id="`d-${uid}`" v-model="form.minutes" name="minutes" type="number" min="0" max="600" step="any" :placeholder="t('ស្វ័យប្រវត្តិ', 'Automatic')" :class="[field, look.focus]">
        <p v-if="form.errors.minutes" role="alert" :class="problem">{{ form.errors.minutes }}</p>
      </div>
    </div>
    <div v-if="video?.provider === 'youtube'" class="aspect-video w-full max-w-sm overflow-hidden rounded-xl bg-black">
      <iframe class="size-full" :src="`https://www.youtube-nocookie.com/embed/${video.id}`" :title="t('មើលវីដេអូសាក', 'Video preview')" loading="lazy" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
    </div>
    <div>
      <label :for="`c-${uid}`" :class="label">{{ t('អត្ថបទមេរៀន', 'Lesson text') }}</label>
      <textarea :id="`c-${uid}`" v-model="form.content" name="content" rows="7" maxlength="20000" :class="[field, look.focus]"></textarea>
      <p v-if="form.errors.content" role="alert" :class="problem">{{ form.errors.content }}</p>
    </div>
    <div>
      <p :class="label">{{ t('ឯកសារភ្ជាប់', 'Files') }}</p>
      <FileList v-if="lesson?.files.length" :files="lesson.files" class="mb-3" />
      <FilePick v-model="form.files" :error="fileError" />
    </div>
    <label class="flex cursor-pointer items-start gap-3 text-[15px] leading-relaxed text-slate-800 dark:text-slate-100"><input v-model="form.downloadable" type="checkbox" name="downloadable" class="mt-1 size-5 shrink-0 accent-blue-600"><span>{{ t('អនុញ្ញាតឲ្យនិស្សិតរក្សាទុកមេរៀននេះ សម្រាប់រៀនពេលគ្មានអ៊ីនធឺណិត', 'Students may save this lesson to study without internet') }}<span class="block text-sm text-slate-600 dark:text-slate-300">{{ t('អត្ថបទ ឯកសារ និងវីដេអូ .mp4 ប៉ុណ្ណោះ។ វីដេអូ YouTube និង Vimeo ត្រូវការអ៊ីនធឺណិត។', 'Text, files and .mp4 videos only. YouTube and Vimeo videos need internet.') }}</span></span></label>
    <p v-if="form.progress && form.files.length" role="status" class="text-[15px] leading-relaxed text-slate-800 dark:text-slate-100">{{ (form.progress.percentage ?? 0) < 100 ? t(`កំពុងផ្ញើ ${form.progress.percentage ?? 0}%`, `Sending ${form.progress.percentage ?? 0}%`) : t('កំពុងរក្សាទុក…', 'Saving…') }}</p>
    <div class="flex flex-wrap gap-3">
      <button type="submit" :disabled="form.processing || linkWrong" :class="[solid, look.solid]">{{ lesson ? t('រក្សាទុក', 'Save') : t('បន្ថែមមេរៀន', 'Add lesson') }}</button>
      <button type="button" :disabled="form.processing" :class="outline" @click="emit('close')">{{ t('បោះបង់', 'Cancel') }}</button>
    </div>
  </form>
</template>
