<script setup lang="ts">
import { computed, onBeforeUnmount, ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { FileUp, ImagePlus, LoaderCircle, Trash2, X } from 'lucide-vue-next'
import { area, field } from '@/Components/Attendance/attendance'
import { useDialog } from '@/composables/useDialog'
import ItemCover from './ItemCover.vue'
import { categoryGlyph, categoryName, nameOf, SHELVES, t, titleOf, type Category, type Format, type Named, type Subject } from './library'
import type { Shelved } from './types'

// Putting a book or document into the library, or changing one.
const props = defineProps<{ programs: Named[]; subjects: Subject[]; types: string[]; maxMb: number }>()
const isOpen = ref(false)
const editing = ref<Shelved | null>(null)
const panel = ref<HTMLElement | null>(null)
const blank = {
  title: '', title_kh: '', author: '', description: '', category: 'book' as Category, major_id: '' as number | '', subject_id: '' as number | '',
  access: 'all' as 'all' | 'program', year: '' as number | '', source: 'file' as 'file' | 'link', url: '', file: null as File | null,
  cover: null as File | null, without_cover: false, downloadable: true, published: true,
}
const form = useForm({ ...blank })
const errors = computed(() => form.errors as Record<string, string>)
const picture = ref('')
const setPicture = (file: File | null) => { if (picture.value) URL.revokeObjectURL(picture.value); picture.value = file ? URL.createObjectURL(file) : '' }
const close = () => { if (!form.processing) { isOpen.value = false; setPicture(null) } }
onBeforeUnmount(() => setPicture(null))
useDialog(isOpen, panel, close)

const open = (item: Shelved | null) => {
  form.clearErrors()
  setPicture(null)
  editing.value = item
  Object.assign(form, blank, item && {
    title: item.title, title_kh: item.title_kh ?? '', author: item.author ?? '', description: item.description ?? '', category: item.category,
    major_id: item.major_id ?? '', subject_id: item.subject_id ?? '', access: item.access, year: item.year ?? '', source: item.url ? 'link' : 'file',
    url: item.url ?? '', downloadable: item.downloadable, published: item.published,
  })
  isOpen.value = true
}
defineExpose({ open })

const subjectChoices = computed(() => props.subjects.filter(row => !form.major_id || row.major_id === form.major_id))
const pickProgram = () => { if (!subjectChoices.value.some(row => row.id === form.subject_id)) form.subject_id = '' }
const pickSubject = () => { form.major_id = props.subjects.find(row => row.id === form.subject_id)?.major_id ?? form.major_id }
const mb = (bytes: number) => (bytes >= 1048576 ? `${(bytes / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`)
const pickFile = (e: Event) => {
  const file = (e.target as HTMLInputElement).files?.[0]
  if (!file) return
  form.clearErrors('file')
  // Said at once, not after the whole file was sent.
  if (file.size > props.maxMb * 1048576) { form.setError('file', t(`ឯកសារធំជាង ${props.maxMb} MB។ សូមប្រើតំណជំនួស។`, `The file is larger than ${props.maxMb} MB. Use a link instead.`)); return }
  form.file = file
  if (!form.title) form.title = file.name.replace(/\.[^.]+$/, '').replace(/[_-]+/g, ' ').trim().slice(0, 200)
}
const pickCover = (e: Event) => {
  const file = (e.target as HTMLInputElement).files?.[0]
  if (!file) return
  form.clearErrors('cover')
  form.cover = file
  form.without_cover = false
  setPicture(file)
}
const dropCover = () => { form.cover = null; form.without_cover = !!editing.value?.cover; setPicture(null) }
const coverNow = computed(() => picture.value || (form.without_cover ? null : editing.value?.cover ?? null))
const formatNow = computed<Format>(() => {
  if (form.source === 'link') return 'link'
  const ext = (form.file?.name ?? editing.value?.file_name ?? '').split('.').pop()?.toLowerCase() ?? ''
  return ({ pdf: 'pdf', epub: 'epub', doc: 'word', docx: 'word', ppt: 'powerpoint', pptx: 'powerpoint', xls: 'excel', xlsx: 'excel', jpg: 'image', jpeg: 'image', png: 'image', webp: 'image' } as Record<string, Format>)[ext] ?? 'file'
})

const save = () => form.post(editing.value ? `/admin/content/${editing.value.id}` : '/admin/content', { forceFormData: true, preserveScroll: true, preserveState: true, onSuccess: () => { isOpen.value = false; setPicture(null) } })
const removing = ref(false)
const remove = () => {
  const item = editing.value
  if (!item || !window.confirm(t(`លុប «${titleOf(item)}» ចេញពីបណ្ណាល័យ? និស្សិតនឹងមិនអាចអានវាទៀតទេ។`, `Remove "${titleOf(item)}" from the library? Students can no longer read it.`))) return
  router.delete(`/admin/content/${item.id}`, { preserveScroll: true, preserveState: true, onStart: () => { removing.value = true }, onFinish: () => { removing.value = false }, onSuccess: () => { isOpen.value = false } })
}
const input = `${field} h-11! rounded-xl!`
</script>

<template>
  <div v-if="isOpen" class="fixed inset-0 z-[80] flex items-end justify-center bg-black/60 sm:items-center sm:p-6 notranslate" translate="no">
    <form ref="panel" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="library-form" class="flex max-h-[92dvh] w-full flex-col overflow-hidden rounded-t-[22px] border border-(--d-line) bg-(--d-panel) text-(color:--d-ink) outline-none sm:max-w-[760px] sm:rounded-[22px]" @submit.prevent="save">
      <div class="flex items-center gap-3.5 border-b border-(--d-line) py-3.5 pl-5 pr-3 sm:pl-7 sm:pr-4">
        <img :src="categoryGlyph(form.category)" alt="" width="36" height="36" class="size-9 shrink-0" />
        <h2 id="library-form" class="min-w-0 flex-1 truncate text-lg font-medium leading-relaxed">{{ editing ? t('កែព័ត៌មានឯកសារ', 'Change this item') : t('ដាក់ចូលបណ្ណាល័យ', 'Add to the library') }}</h2>
        <button type="button" class="grid size-11 shrink-0 cursor-pointer place-items-center rounded-full text-(color:--d-muted) transition-colors hover:bg-(--d-raised) hover:text-(color:--d-ink)" :aria-label="t('បិទ', 'Close')" @click="close"><X class="size-5" aria-hidden="true" /></button>
      </div>

      <div class="custom-scrollbar min-h-0 flex-1 space-y-5 overflow-y-auto px-5 py-6 sm:px-7">
        <div class="grid gap-x-7 gap-y-5 sm:grid-cols-[150px_minmax(0,1fr)]">
          <div class="flex items-start gap-4 sm:block">
            <ItemCover :title="form.title" :cover="coverNow" :category="form.category" :format="formatNow" class="w-24 shrink-0 border border-(--d-line) sm:w-full" />
            <div class="sm:mt-3">
              <label class="dash-outline relative h-10 cursor-pointer px-3.5 text-sm focus-within:outline-2 sm:w-full"><ImagePlus class="size-4" aria-hidden="true" />{{ t('រូបក្រប', 'Cover') }}<input id="lf-cover" type="file" accept="image/jpeg,image/png,image/webp" class="absolute inset-0 cursor-pointer opacity-0" @change="pickCover" /></label>
              <button v-if="coverNow" type="button" class="mt-1.5 block h-9 cursor-pointer text-sm text-(color:--d-muted) hover:text-(color:--d-ink) hover:underline sm:w-full" @click="dropCover">{{ t('ដករូបចេញ', 'Remove picture') }}</button>
              <p v-if="errors.cover" role="alert" class="err">{{ errors.cover }}</p>
            </div>
          </div>
          <div class="min-w-0 space-y-4">
            <div>
              <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                <span class="text-[15px] font-medium leading-relaxed">{{ t('ឯកសារ', 'File') }}</span>
                <div class="inline-flex rounded-xl border border-(--d-line-strong) p-1 text-sm" role="group" :aria-label="t('ប្រភព', 'Source')"><button v-for="item in (['file', 'link'] as const)" :key="item" type="button" class="h-8 cursor-pointer rounded-lg px-3 transition-colors" :class="form.source === item ? 'bg-(--d-ink) text-(color:--d-canvas)' : 'text-(color:--d-muted) hover:text-(color:--d-ink)'" :aria-pressed="form.source === item" :data-source="item" @click="form.source = item">{{ item === 'file' ? t('ផ្ញើឯកសារ', 'Upload') : t('តំណ', 'Link') }}</button></div>
              </div>
              <template v-if="form.source === 'file'">
                <label class="relative flex min-h-20 cursor-pointer items-center gap-4 rounded-xl border border-dashed border-(--d-line-strong) px-4 py-3 transition-colors focus-within:border-(--d-accent) hover:border-(--d-ink)">
                  <FileUp class="size-6 shrink-0 text-(color:--d-muted)" aria-hidden="true" />
                  <span class="min-w-0"><span class="block truncate text-[15px] leading-relaxed">{{ form.file?.name ?? editing?.file_name ?? t('ជ្រើសរើសឯកសារ', 'Choose a file') }}</span><span class="block text-[13px] leading-relaxed text-(color:--d-muted)">{{ form.file ? mb(form.file.size) : editing?.file_name ? [editing.size, t('ចុចដើម្បីប្តូរ', 'click to replace')].filter(Boolean).join(' · ') : t(`PDF, EPUB, Word, PowerPoint, Excel ឬរូបភាព មិនលើស ${maxMb} MB`, `PDF, EPUB, Word, PowerPoint, Excel or a picture, up to ${maxMb} MB`) }}</span></span>
                  <input id="lf-file" type="file" :accept="types.map(type => `.${type}`).join(',')" class="absolute inset-0 cursor-pointer opacity-0" @change="pickFile" />
                </label>
                <p v-if="errors.file" role="alert" class="err">{{ errors.file }}</p>
              </template>
              <template v-else><label for="lf-url" class="sr-only">{{ t('តំណ', 'Link') }}</label><input id="lf-url" v-model="form.url" type="url" maxlength="500" placeholder="https://" :class="input" /><p v-if="errors.url" role="alert" class="err">{{ errors.url }}</p></template>
            </div>
            <div><label for="lf-title" class="lab">{{ t('ចំណងជើង', 'Title') }}</label><input id="lf-title" v-model="form.title" required maxlength="200" :class="input" /><p v-if="errors.title" role="alert" class="err">{{ errors.title }}</p></div>
            <div><label for="lf-title-kh" class="lab">{{ t('ចំណងជើងជាភាសាខ្មែរ', 'Title in Khmer') }} <span class="opt">{{ t('(មិនបាច់ក៏បាន)', '(optional)') }}</span></label><input id="lf-title-kh" v-model="form.title_kh" maxlength="200" :class="input" /></div>
          </div>
        </div>

        <div class="grid gap-x-6 gap-y-4 sm:grid-cols-2">
          <div><label for="lf-category" class="lab">{{ t('ប្រភេទ', 'Category') }}</label><select id="lf-category" v-model="form.category" :class="input"><option v-for="item in SHELVES" :key="item" :value="item">{{ item === 'document' ? t('ឯកសារមេរៀន', 'Course documents') : categoryName(item) }}</option></select></div>
          <div class="grid grid-cols-[minmax(0,1fr)_96px] gap-3"><div><label for="lf-author" class="lab">{{ t('អ្នកនិពន្ធ', 'Author') }} <span class="opt">{{ t('(មិនបាច់ក៏បាន)', '(optional)') }}</span></label><input id="lf-author" v-model="form.author" maxlength="150" :class="input" /></div><div><label for="lf-year" class="lab">{{ t('ឆ្នាំ', 'Year') }}</label><input id="lf-year" v-model="form.year" type="number" min="1000" max="2100" :class="input" /></div></div>
          <div><label for="lf-major" class="lab">{{ t('ជំនាញ', 'Program') }}</label><select id="lf-major" v-model="form.major_id" :class="input" @change="pickProgram"><option value="">{{ t('គ្រប់ជំនាញ', 'All programs') }}</option><option v-for="row in programs" :key="row.id" :value="row.id">{{ nameOf(row) }}</option></select><p v-if="errors.major_id" role="alert" class="err">{{ errors.major_id }}</p></div>
          <div><label for="lf-subject" class="lab">{{ t('មុខវិជ្ជា', 'Subject') }}</label><select id="lf-subject" v-model="form.subject_id" :class="input" @change="pickSubject"><option value="">{{ t('មិនកំណត់', 'Not set') }}</option><option v-for="row in subjectChoices" :key="row.id" :value="row.id">{{ nameOf(row) }}</option></select><p v-if="errors.subject_id" role="alert" class="err">{{ errors.subject_id }}</p></div>
          <p v-if="errors.year" role="alert" class="err sm:col-span-2">{{ errors.year }}</p>
        </div>
        <div><label for="lf-about" class="lab">{{ t('ខ្លឹមសារសង្ខេប', 'About it') }} <span class="opt">{{ t('(មិនបាច់ក៏បាន)', '(optional)') }}</span></label><textarea id="lf-about" v-model="form.description" rows="3" maxlength="2000" :class="area"></textarea></div>

        <div class="space-y-1 border-t border-(--d-line) pt-5">
          <div class="grid gap-x-6 sm:grid-cols-2">
            <div class="mb-3 sm:col-span-2"><label for="lf-access" class="lab">{{ t('អ្នកណាអាចអាន', 'Who may read it') }}</label><select id="lf-access" v-model="form.access" :class="input"><option value="all">{{ t('និស្សិតទាំងអស់', 'All students') }}</option><option value="program">{{ t('តែនិស្សិតក្នុងជំនាញដែលបានជ្រើស', 'Only students of the chosen program') }}</option></select></div>
            <label v-if="form.source === 'file'" class="check"><input id="lf-download" v-model="form.downloadable" type="checkbox" />{{ t('អនុញ្ញាតឲ្យទាញយក', 'Students may download it') }}</label>
            <label class="check"><input id="lf-published" v-model="form.published" type="checkbox" />{{ t('បង្ហាញដល់និស្សិត', 'Shown to students') }}</label>
          </div>
          <p v-if="errors.downloadable" role="alert" class="err">{{ errors.downloadable }}</p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2.5 border-t border-(--d-line) px-5 py-4 sm:px-7">
        <button v-if="editing" type="button" class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-xl px-3 text-sm text-[#c22744] hover:underline dark:text-[#ff8b9c]" :disabled="removing || form.processing" data-remove @click="remove"><Trash2 class="size-4" aria-hidden="true" />{{ t('លុប', 'Remove') }}</button>
        <span v-if="form.progress && form.file" class="text-sm tabular-nums text-(color:--d-muted)" role="status">{{ t('កំពុងផ្ញើ', 'Sending') }} {{ Math.round(form.progress.percentage ?? 0) }}%</span>
        <button type="button" class="dash-outline ml-auto h-11 cursor-pointer px-5 text-sm" :disabled="form.processing" @click="close">{{ t('បោះបង់', 'Cancel') }}</button>
        <button type="submit" class="dash-solid h-11 cursor-pointer px-6 text-sm" :disabled="form.processing" data-save><LoaderCircle v-if="form.processing" class="size-4 animate-spin" aria-hidden="true" />{{ t('រក្សាទុក', 'Save') }}</button>
      </div>
    </form>
  </div>
</template>

<style scoped>
.lab { display: block; margin-bottom: .5rem; font-size: 15px; font-weight: 500; line-height: 1.625; }
.opt { font-weight: 400; color: var(--d-muted); }
.err { margin-top: .375rem; font-size: 14px; line-height: 1.6; color: #c22744; }
html.dark .err { color: #ff8b9c; }
.check { display: flex; min-height: 44px; cursor: pointer; align-items: center; gap: .75rem; font-size: 15px; line-height: 1.6; }
.check input { width: 18px; height: 18px; accent-color: var(--d-accent); }
</style>
