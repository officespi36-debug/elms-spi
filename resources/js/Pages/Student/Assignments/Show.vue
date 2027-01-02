<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Link, router, useForm } from '@inertiajs/vue3'
import { ArrowLeft, Check, Download, ExternalLink, Eye, EyeOff, FileText, Link2, Lock, MessageCircle, RotateCcw, UploadCloud, X } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import FilePreview from '@/Components/Common/FilePreview.vue'
import PersonAvatar from '@/Components/Common/PersonAvatar.vue'
import { workLinks } from '@/Components/Common/workLinks'
import { useAssignmentWords, type AssignmentBase } from '@/Components/Student/Assignments/assignment'

interface Detail extends AssignmentBase {
  module: string | null
  module_km: string | null
  instructions: string | null
  instructions_en: string | null
  locks: boolean
  files: Array<{ name: string; url: string }>
  types: string[]
  max_mb: number
  submission: {
    id: number
    answer: string | null
    link_url: string | null
    message: string | null
    file: { name: string; size: string | null; url: string | null } | null
    score: number | null
    feedback: string | null
    reviewed_at: string | null
    saved_at: string | null
  } | null
}

const props = defineProps<{ assignment: Detail }>()
const { km, t, when, isPast, left, isPressing, courseName, teacherName, score } = useAssignmentWords()
const a = computed(() => props.assignment)
const work = computed(() => a.value.submission)
const state = computed(() => a.value.state)
const instructions = computed(() => (km.value ? a.value.instructions : a.value.instructions_en || a.value.instructions) || '')
const moduleName = computed(() => (km.value ? a.value.module_km || a.value.module : a.value.module) || '')

// ---- The work
const values = () => ({
  answer: work.value?.answer ?? '',
  link_url: work.value?.link_url ?? '',
  teacher_message: work.value?.message ?? '',
  remove_file: false,
  file: null as File | null,
})
const form = useForm(values())
const editing = ref(false)
const showForm = computed(() => a.value.can_submit && (state.value !== 'submitted' || editing.value))
const picker = ref<HTMLInputElement | null>(null)
const dragging = ref(false)
const fileError = ref('')
const sending = ref<'submit' | 'draft' | ''>('')
const links = computed(() => workLinks(form.link_url))
const sentLinks = computed(() => workLinks(work.value?.link_url))
// A file just chosen is shown at once; one already kept is fetched only when asked for.
const viewing = ref(false)
const kept = computed(() => (form.remove_file || form.file ? null : work.value?.file ?? null))
const problem = computed(() => (form.errors as Record<string, string>).work ?? '')

const size = (bytes: number) => (bytes >= 1048576 ? `${(bytes / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`)
const take = (file?: File | null) => {
  if (!file) return
  fileError.value = ''
  if (!a.value.types.includes(file.name.split('.').pop()?.toLowerCase() ?? '')) fileError.value = t('ប្រភេទឯកសារនេះប្រើមិនបានទេ។', 'This type of file cannot be used.')
  else if (file.size > a.value.max_mb * 1048576) fileError.value = t(`ឯកសារត្រូវតូចជាង ${a.value.max_mb} MB។`, `The file must be smaller than ${a.value.max_mb} MB.`)
  else if (!file.size) fileError.value = t('ឯកសារនេះទទេ។', 'This file is empty.')
  else { form.file = file; viewing.value = true }
}
const pick = (event: Event) => {
  const input = event.target as HTMLInputElement
  take(input.files?.[0])
  input.value = '' // the same file can be chosen again
}
const drop = (event: DragEvent) => { dragging.value = false; take(event.dataTransfer?.files?.[0]) }
const dropFile = () => {
  viewing.value = false
  if (form.file) form.file = null
  else form.remove_file = true
}

const nothing = computed(() => !form.file && !kept.value && !form.answer.trim() && !form.link_url.trim())
const send = (action: 'submit' | 'draft') => {
  fileError.value = ''
  form.clearErrors()
  if (action === 'submit' && nothing.value) {
    form.setError('work' as any, t('សូមភ្ជាប់ឯកសារ សរសេរចម្លើយ ឬដាក់តំណ មុនពេលប្រគល់។', 'Add a file, an answer or a link before you hand in.'))
    return
  }
  sending.value = action
  form.transform(data => ({ ...data, link_url: data.link_url.trim(), remove_file: data.remove_file ? 1 : 0, action, lang: km.value ? 'km' : 'en' }))
    .post(`/student/assignments/${a.value.id}/submit`, {
      forceFormData: true,
      preserveScroll: action === 'draft',
      onSuccess: () => restore(),
      onFinish: () => { sending.value = '' },
    })
}
const restore = () => {
  form.defaults(values())
  form.reset()
  fileError.value = ''
  editing.value = false
  viewing.value = false
}
watch(() => a.value.id, restore)

// ---- Nothing typed here is lost by leaving the page
const dirty = computed(() => showForm.value && form.isDirty && !form.processing)
const warnClose = (event: BeforeUnloadEvent) => { if (dirty.value) event.preventDefault() }
let stop: (() => void) | undefined
onMounted(() => {
  window.addEventListener('beforeunload', warnClose)
  stop = router.on('before', (event) => {
    const visit = event.detail.visit as any
    if (!dirty.value || visit.prefetch || visit.only?.length || visit.method !== 'get') return
    return window.confirm(t('អ្នកមានការកែប្រែដែលមិនទាន់រក្សាទុក។ ចាកចេញមែនទេ?', 'You have changes that are not saved. Leave this page?'))
  })
})
onBeforeUnmount(() => { window.removeEventListener('beforeunload', warnClose); stop?.() })

// ---- Where the work stands
const steps = computed(() => {
  const sent = ['submitted', 'graded', 'returned'].includes(state.value)
  return [
    { label: t('អ្នកធ្វើកិច្ចការ', 'You do the work'), note: state.value === 'draft' ? t(`ព្រាងរក្សាទុក ${when(work.value?.saved_at ?? null)}`, `Draft saved ${when(work.value?.saved_at ?? null)}`) : '', done: sent, here: !sent },
    { label: t('ប្រគល់ជូនគ្រូ', 'Handed in'), note: sent ? when(a.value.submitted_at) + (a.value.late ? ` · ${t('យឺត', 'Late')}` : '') : '', done: sent, here: false },
    { label: state.value === 'returned' ? t('គ្រូសុំឲ្យកែ', 'Teacher asked for changes') : t('គ្រូពិនិត្យ', 'Teacher reviews'), note: state.value === 'submitted' ? t('កំពុងរង់ចាំគ្រូ', 'Waiting for your teacher') : state.value === 'returned' ? when(work.value?.reviewed_at ?? null) : '', done: state.value === 'graded', here: state.value === 'submitted' || state.value === 'returned' },
    { label: t('ពិន្ទុ និងមតិយោបល់', 'Score and comment'), note: state.value === 'graded' ? when(work.value?.reviewed_at ?? null) : '', done: state.value === 'graded', here: false },
  ]
})
// Numbered lines become steps, and what to hand in stands apart; any other text stays as the teacher wrote it.
const task = computed(() => {
  const lines = (instructions.value ?? '').split(/\r?\n/)
  const list: string[] = []
  while (lines.length && new RegExp(`^${list.length + 1}[.)]\\s`).test(lines[0])) list.push(lines.shift()!.replace(/^\d+[.)]\s+/, ''))
  const rest = lines.join('\n').trim()
  const give = rest.match(/^(អ្វីដែលត្រូវប្រគល់|What to hand in)\s*[៖:]\s*([\s\S]+)$/)
  return { list, rest: give ? '' : rest, give: give ? [give[1], give[2]] : null }
})
const field = 'w-full rounded-full border border-(--d-line-strong) bg-transparent px-3.5 text-[15px] leading-relaxed placeholder:text-(color:--d-muted)'
</script>

<template>
  <StudentLayout :title="assignment.title">
    <div class="mx-auto max-w-6xl pb-10 text-(color:--d-ink)" data-assignment-page :data-state="state">
      <Link href="/student/assignments" class="inline-flex min-h-11 items-center gap-2 text-sm text-(color:--d-muted) hover:text-(color:--d-ink)"><ArrowLeft class="h-4 w-4" aria-hidden="true" />{{ t('កិច្ចការទាំងអស់', 'All assignments') }}</Link>

      <header class="mt-2 mb-6">
        <h1 class="max-w-3xl text-2xl font-normal leading-relaxed sm:text-3xl sm:leading-relaxed">{{ assignment.title }}</h1>
        <p class="mt-1 text-sm leading-relaxed text-(color:--d-muted)">{{ [courseName(assignment), moduleName].filter(Boolean).join(' · ') }}</p>
        <div v-if="assignment.teacher_id" class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-3" data-teacher>
          <PersonAvatar :name="assignment.teacher" :src="assignment.teacher_avatar" class="size-14 !text-lg" />
          <p class="min-w-0"><span class="block text-sm leading-relaxed text-(color:--d-muted)">{{ t('គ្រូដែលទទួល និងដាក់ពិន្ទុកិច្ចការនេះ', 'Receives and grades this work') }}</span><span class="block text-base font-medium leading-relaxed">{{ teacherName(assignment) }}</span></p>
          <Link :href="`/student/messages?with=${assignment.teacher_id}`" class="dash-outline h-11 px-5 text-sm sm:ml-4"><MessageCircle class="size-4" aria-hidden="true" />{{ t('ផ្ញើសារទៅគ្រូ', 'Message the teacher') }}</Link>
        </div>
      </header>

      <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="min-w-0 space-y-6">
          <!-- The teacher's answer comes first -->
          <section v-if="state === 'graded'" class="dash-glow flex flex-wrap items-center gap-x-8 gap-y-4 rounded-[28px] p-5 sm:p-7" data-result>
            <p class="shrink-0"><span class="text-6xl font-light tabular-nums" :class="(work?.score ?? 0) >= 50 ? 'text-(color:--d-done)' : 'text-(color:--d-accent)'">{{ score(work?.score) }}</span><span class="text-lg text-(color:--d-muted)"> / 100</span></p>
            <div class="min-w-0 flex-1 basis-64">
              <h2 class="text-sm text-(color:--d-muted)">{{ t('មតិយោបល់របស់គ្រូ', 'Comment from your teacher') }}</h2>
              <p class="mt-1 whitespace-pre-line break-words text-[15px] leading-relaxed">{{ work?.feedback || t('គ្រូមិនបានសរសេរមតិយោបល់ទេ។', 'Your teacher left no comment.') }}</p>
            </div>
          </section>
          <section v-else-if="state === 'returned'" class="rounded-[28px] border border-(--d-accent) bg-(--d-panel) p-5 sm:p-7" data-returned>
            <h2 class="flex items-center gap-2 text-lg"><RotateCcw class="h-5 w-5 text-(color:--d-accent)" aria-hidden="true" />{{ t('គ្រូសុំឲ្យអ្នកកែ', 'Your teacher asked for changes') }}</h2>
            <p class="mt-3 whitespace-pre-line break-words text-[15px] leading-relaxed">{{ work?.feedback }}</p>
          </section>

          <section class="rounded-[28px] border border-(--d-line) bg-(--d-panel) p-5 sm:p-7">
            <h2 class="flex items-center gap-3 text-lg"><img :src="'/images/duo/document.svg'" alt="" width="32" height="32" class="size-8" />{{ t('អ្វីដែលត្រូវធ្វើ', 'What to do') }}</h2>
            <template v-if="instructions">
              <ol v-if="task.list.length" class="mt-5 space-y-3.5">
                <li v-for="(line, i) in task.list" :key="i" class="flex gap-3.5 text-[15px] leading-relaxed"><span class="grid size-7 shrink-0 place-items-center rounded-full bg-(--d-raised) text-sm tabular-nums">{{ i + 1 }}</span><span class="min-w-0 break-words pt-0.5">{{ line }}</span></li>
              </ol>
              <p v-if="task.rest" class="mt-4 whitespace-pre-line break-words text-[15px] leading-loose">{{ task.rest }}</p>
              <div v-if="task.give" class="mt-5 border-t border-(--d-line) pt-4" data-give><p class="text-sm text-(color:--d-muted)">{{ task.give[0] }}</p><p class="mt-1 whitespace-pre-line break-words text-[15px] leading-relaxed">{{ task.give[1] }}</p></div>
            </template>
            <p v-else class="mt-3 text-sm leading-relaxed text-(color:--d-muted)">{{ t('គ្រូមិនបានសរសេរសេចក្ដីណែនាំបន្ថែមទេ។ បើមិនច្បាស់ សូមសួរគ្រូ។', 'Your teacher added no instructions. Ask them if anything is unclear.') }}</p>
            <ul v-if="assignment.files.length" class="mt-5 space-y-2">
              <li v-for="file in assignment.files" :key="file.url">
                <a :href="file.url" target="_blank" rel="noopener" class="flex min-h-12 items-center gap-3 rounded-xl border border-(--d-line) px-4 py-2 text-sm hover:border-(--d-line-strong)">
                  <FileText class="h-5 w-5 shrink-0 text-(color:--d-accent)" aria-hidden="true" /><span class="min-w-0 flex-1 truncate">{{ file.name }}</span><Download class="h-4 w-4 shrink-0 text-(color:--d-muted)" aria-hidden="true" />
                </a>
              </li>
            </ul>
          </section>

          <!-- Hand in -->
          <form v-if="showForm" class="rounded-[28px] border border-(--d-line) bg-(--d-panel) p-5 sm:p-7" novalidate data-work-form @submit.prevent="send('submit')">
            <h2 class="flex items-center gap-3 text-lg"><img :src="'/images/duo/hand-in.svg'" alt="" width="32" height="32" class="size-8" />{{ t('កិច្ចការរបស់អ្នក', 'Your work') }}</h2>
            <p class="mt-1 text-sm leading-relaxed text-(color:--d-muted)">{{ t('ភ្ជាប់ឯកសារ សរសេរចម្លើយ ឬដាក់តំណ។ យ៉ាងហោចណាស់មួយ។', 'Add a file, write an answer or paste a link. At least one of them.') }}</p>

            <div class="mt-5">
              <p id="file-label" class="mb-2 text-sm">{{ t('ឯកសារ', 'File') }}</p>
              <div v-if="form.file || kept" class="flex min-h-16 items-center gap-3 rounded-xl border border-(--d-line-strong) px-4 py-3" data-chosen>
                <FileText class="h-5 w-5 shrink-0 text-(color:--d-accent)" aria-hidden="true" />
                <span class="min-w-0 flex-1"><span class="block truncate text-sm">{{ form.file?.name ?? kept?.name }}</span><span class="block text-[13px] text-(color:--d-muted)">{{ form.file ? size(form.file.size) : kept?.url ? kept.size : t('ឯកសារចាស់នេះបាត់ពីប្រព័ន្ធ សូមដាក់ម្ដងទៀត', 'This older file is gone. Please add it again.') }}</span></span>
                <button v-if="form.file || kept?.url" type="button" class="dash-outline h-10 px-3 text-[13px]" :aria-expanded="viewing" data-view @click="viewing = !viewing"><component :is="viewing ? EyeOff : Eye" class="h-4 w-4" aria-hidden="true" /><span class="max-sm:sr-only">{{ viewing ? t('លាក់', 'Hide') : t('មើល', 'View') }}</span></button>
                <button type="button" class="dash-outline h-10 px-3 text-[13px]" @click="picker?.click()">{{ t('ប្ដូរ', 'Replace') }}</button>
                <button type="button" class="grid h-10 w-10 shrink-0 place-items-center rounded-full text-(color:--d-muted) hover:text-(color:--d-ink)" :aria-label="t('ដកឯកសារចេញ', 'Remove the file')" @click="dropFile"><X class="h-4 w-4" aria-hidden="true" /></button>
              </div>
              <button
                v-else type="button" aria-describedby="file-hint" class="flex w-full flex-col items-center gap-2 rounded-xl border border-dashed px-4 py-8 text-center transition-colors" data-drop
                :class="dragging ? 'border-(--d-accent) bg-(--d-raised)' : 'border-(--d-line-strong) hover:border-(--d-accent)'"
                @click="picker?.click()" @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="drop"
              >
                <UploadCloud class="h-7 w-7 text-(color:--d-accent)" aria-hidden="true" />
                <span class="text-[15px]">{{ t('ជ្រើសឯកសារ ឬអូសមកដាក់ទីនេះ', 'Choose a file or drop it here') }}</span>
                <span id="file-hint" class="text-[13px] leading-relaxed text-(color:--d-muted)">{{ t(`PDF, Word, Excel, PowerPoint, រូបភាព, កូដ ឬ ZIP។ មិនលើស ${assignment.max_mb} MB`, `PDF, Word, Excel, PowerPoint, images, code or ZIP, up to ${assignment.max_mb} MB`) }}</span>
              </button>
              <FilePreview v-if="viewing && (form.file || kept?.url)" class="mt-3" :name="(form.file?.name ?? kept?.name)!" :file="form.file" :url="kept?.url" />
              <input ref="picker" type="file" class="hidden" :accept="assignment.types.map(type => `.${type}`).join(',')" aria-labelledby="file-label" @change="pick" />
              <p v-if="fileError || form.errors.file" role="alert" class="mt-2 text-sm text-(color:--d-accent)">{{ fileError || form.errors.file }}</p>
            </div>

            <div class="mt-5">
              <label for="w-answer" class="mb-2 block text-sm">{{ t('ចម្លើយជាអត្ថបទ', 'Written answer') }}</label>
              <textarea id="w-answer" v-model="form.answer" name="answer" rows="6" maxlength="15000" :class="[field, 'block resize-y py-3']" :aria-invalid="!!form.errors.answer"></textarea>
              <p v-if="form.errors.answer" role="alert" class="mt-2 text-sm text-(color:--d-accent)">{{ form.errors.answer }}</p>
            </div>
            <div class="mt-5">
              <label for="w-link" class="mb-2 block text-sm">{{ t('តំណ', 'Link') }}</label>
              <textarea id="w-link" v-model="form.link_url" name="link_url" rows="2" maxlength="2048" :placeholder="t('GitHub, YouTube, Google Drive, Canva ឬអ្វីផ្សេងទៀត', 'GitHub, YouTube, Google Drive, Canva or anything else')" aria-describedby="w-link-hint" :class="[field, 'block min-h-20 resize-y py-3 field-sizing-content']" :aria-invalid="!!form.errors.link_url"></textarea>
              <p id="w-link-hint" class="mt-2 text-[13px] leading-relaxed text-(color:--d-muted)">{{ t('ដាក់បានច្រើន ក្នុងមួយបន្ទាត់មួយ។', 'You can add several, one on each line.') }}</p>
              <ul v-if="links.some(link => link.url)" class="mt-2 flex flex-wrap gap-2" data-links>
                <li v-for="(link, i) in links.filter(item => item.url)" :key="i" class="max-w-full"><a :href="link.url!" target="_blank" rel="noopener noreferrer" class="flex min-h-10 items-center gap-2 rounded-full border border-(--d-line) px-3 text-[13px] hover:border-(--d-line-strong)"><Link2 class="h-4 w-4 shrink-0 text-(color:--d-accent)" aria-hidden="true" /><span class="truncate">{{ link.text }}</span></a></li>
              </ul>
              <p v-if="form.errors.link_url" role="alert" class="mt-2 text-sm text-(color:--d-accent)">{{ form.errors.link_url }}</p>
            </div>
            <div class="mt-5">
              <label for="w-message" class="mb-2 block text-sm">{{ t('សារជូនគ្រូ (មិនបង្ខំ)', 'Message to your teacher (optional)') }}</label>
              <input id="w-message" v-model="form.teacher_message" name="teacher_message" maxlength="2000" :class="[field, 'h-12']" />
            </div>

            <p v-if="problem" role="alert" class="mt-5 rounded-xl border border-(--d-accent) px-4 py-3 text-sm leading-relaxed" data-problem>{{ problem }}</p>
            <div v-if="form.progress && form.file" class="mt-5" role="status">
              <p class="mb-2 text-sm text-(color:--d-muted)">{{ (form.progress.percentage ?? 0) < 100 ? t(`កំពុងផ្ញើឯកសារ ${form.progress.percentage ?? 0}%`, `Sending the file ${form.progress.percentage ?? 0}%`) : t('កំពុងរក្សាទុកឯកសារ…', 'Saving the file…') }}</p>
              <span class="block h-1.5 overflow-hidden rounded-full bg-(--d-raised)"><span class="block h-full rounded-full bg-(--d-accent)" :style="{ width: `${form.progress.percentage ?? 0}%` }" /></span>
            </div>

            <div class="mt-6 flex flex-wrap items-center gap-3 border-t border-(--d-line) pt-5">
              <button type="submit" class="dash-solid h-12 px-7 text-[15px] max-sm:w-full" :disabled="form.processing" data-submit>{{ sending === 'submit' ? t('កំពុងប្រគល់…', 'Handing in…') : state === 'submitted' ? t('ផ្ញើការកែប្រែ', 'Send changes') : state === 'returned' ? t('ប្រគល់ម្ដងទៀត', 'Hand in again') : t('ប្រគល់កិច្ចការ', 'Hand in') }}</button>
              <button v-if="state !== 'submitted'" type="button" class="dash-outline h-12 px-5 text-sm max-sm:w-full" :disabled="form.processing" data-draft @click="send('draft')">{{ sending === 'draft' ? t('កំពុងរក្សាទុក…', 'Saving…') : t('រក្សាទុកជាព្រាង', 'Save draft') }}</button>
              <button v-else type="button" class="dash-outline h-12 px-5 text-sm max-sm:w-full" :disabled="form.processing" @click="restore">{{ t('បោះបង់', 'Cancel') }}</button>
              <p class="text-[13px] leading-relaxed text-(color:--d-muted) max-sm:w-full">{{ t('អ្នកអាចកែបាន រហូតដល់គ្រូដាក់ពិន្ទុ។', 'You can change it until your teacher grades it.') }}</p>
            </div>
          </form>

          <!-- What was handed in -->
          <section v-else-if="work && (work.answer || work.link_url || work.file || work.message)" class="rounded-[28px] border border-(--d-line) bg-(--d-panel) p-5 sm:p-7" data-sent>
            <div class="flex flex-wrap items-center justify-between gap-3">
              <h2 class="text-lg">{{ state === 'draft' ? t('សេចក្ដីព្រាងរបស់អ្នក', 'Your draft') : t('កិច្ចការដែលអ្នកបានប្រគល់', 'What you handed in') }}</h2>
              <button v-if="assignment.can_submit" type="button" class="dash-outline h-10 px-4 text-[13px]" data-edit @click="editing = true">{{ t('កែកិច្ចការ', 'Change it') }}</button>
            </div>
            <template v-if="work.file?.url">
              <div class="mt-4 flex min-h-16 items-center gap-3 rounded-xl border border-(--d-line) px-4 py-2 text-sm" data-file>
                <FileText class="h-5 w-5 shrink-0 text-(color:--d-accent)" aria-hidden="true" /><span class="min-w-0 flex-1"><span class="block truncate">{{ work.file.name }}</span><span class="block text-[13px] text-(color:--d-muted)">{{ work.file.size }}</span></span>
                <button type="button" class="dash-outline h-10 px-3 text-[13px]" :aria-expanded="viewing" data-view @click="viewing = !viewing"><component :is="viewing ? EyeOff : Eye" class="h-4 w-4" aria-hidden="true" /><span class="max-sm:sr-only">{{ viewing ? t('លាក់', 'Hide') : t('មើល', 'View') }}</span></button>
                <a :href="`${work.file.url}?download=1`" class="dash-outline h-10 w-10" :aria-label="t('ទាញយក', 'Download')"><Download class="h-4 w-4" aria-hidden="true" /></a>
              </div>
              <FilePreview v-if="viewing" class="mt-3" :name="work.file.name" :url="work.file.url" />
            </template>
            <p v-else-if="work.file" class="mt-4 text-sm leading-relaxed text-(color:--d-muted)">{{ t(`ឯកសារ ${work.file.name} បាត់ពីប្រព័ន្ធ។`, `The file ${work.file.name} is no longer on the system.`) }}</p>
            <template v-for="(link, i) in sentLinks" :key="i">
              <a v-if="link.url" :href="link.url" target="_blank" rel="noopener noreferrer" class="mt-3 flex min-h-12 items-center gap-3 rounded-xl border border-(--d-line) px-4 py-2 text-sm hover:border-(--d-line-strong)"><ExternalLink class="h-5 w-5 shrink-0 text-(color:--d-accent)" aria-hidden="true" /><span class="min-w-0 truncate">{{ link.text }}</span></a>
              <p v-else class="mt-3 break-words text-[15px] leading-relaxed">{{ link.text }}</p>
            </template>
            <p v-if="work.answer" class="mt-4 whitespace-pre-line break-words text-[15px] leading-loose">{{ work.answer }}</p>
            <p v-if="work.message" class="mt-4 break-words text-sm leading-relaxed text-(color:--d-muted)">{{ t('សារជូនគ្រូ៖', 'Message to your teacher:') }} {{ work.message }}</p>
          </section>
          <section v-else-if="assignment.closed && state !== 'graded' && state !== 'submitted'" class="flex items-start gap-3 rounded-[28px] border border-(--d-line) bg-(--d-panel) p-5 sm:p-7" data-closed>
            <Lock class="mt-1 h-5 w-5 shrink-0 text-(color:--d-muted)" aria-hidden="true" />
            <div><h2 class="text-lg">{{ t('កិច្ចការនេះបិទទទួលហើយ', 'This assignment is closed') }}</h2><p class="mt-1 text-sm leading-relaxed text-(color:--d-muted)">{{ t('ថ្ងៃកំណត់បានហួស។ បើអ្នកមានហេតុផល សូមទាក់ទងគ្រូ។', 'The due date has passed. Contact your teacher if you had a reason.') }}</p></div>
          </section>
        </div>

        <aside class="max-lg:order-first lg:sticky lg:top-24 rounded-[28px] border border-(--d-line) bg-(--d-panel) p-5 lg:p-6">
          <p class="text-sm text-(color:--d-muted)">{{ t('ថ្ងៃផុតកំណត់', 'Due') }}</p>
          <p class="mt-1 text-xl font-normal leading-relaxed">{{ when(assignment.due_at) }}</p>
          <p v-if="assignment.due_at && ['todo', 'draft'].includes(state)" class="text-sm leading-relaxed" :class="isPressing(assignment.due_at) ? 'text-(color:--d-accent)' : 'text-(color:--d-muted)'">{{ left(assignment.due_at) }}</p>
          <p v-if="assignment.due_at && ['todo', 'draft'].includes(state) && !assignment.closed" class="mt-1 text-[13px] leading-relaxed text-(color:--d-muted)">{{ assignment.locks ? t('ហួសម៉ោងនេះ ប្រគល់មិនបានទេ។', 'You cannot hand in after this time.') : isPast(assignment.due_at) ? t('នៅប្រគល់បាន តែគ្រូនឹងឃើញថាយឺត។', 'You can still hand in; it will be marked late.') : t('ហួសម៉ោងនេះ នឹងកត់ថាយឺត។', 'After this time it is marked late.') }}</p>

          <ol class="mt-5 border-t border-(--d-line) pt-5 max-lg:hidden">
            <li v-for="(step, i) in steps" :key="i" class="relative flex gap-3 pb-5 last:pb-0" :aria-current="step.here ? 'step' : undefined">
              <span v-if="i < steps.length - 1" class="absolute bottom-0 left-[11px] top-7 w-px" :class="step.done ? 'bg-(--d-done)' : 'bg-(--d-line-strong)'" aria-hidden="true" />
              <span class="mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-full border" :class="step.done ? 'border-(--d-done) text-(color:--d-done)' : step.here ? 'border-(--d-accent)' : 'border-(--d-line-strong)'"><Check v-if="step.done" class="h-3.5 w-3.5" aria-hidden="true" /><span v-else-if="step.here" class="h-2 w-2 rounded-full bg-(--d-accent)" /></span>
              <span class="min-w-0"><span class="block text-sm leading-relaxed" :class="!step.done && !step.here && 'text-(color:--d-muted)'">{{ step.label }}</span><span v-if="step.note" class="block text-[13px] leading-relaxed text-(color:--d-muted)">{{ step.note }}</span></span>
            </li>
          </ol>
          <p v-if="state === 'submitted'" class="mt-3 text-sm leading-relaxed text-(color:--d-done) lg:hidden">{{ t('បានប្រគល់ · កំពុងរង់ចាំគ្រូ', 'Handed in, waiting for your teacher') }}</p>
        </aside>
      </div>
    </div>
  </StudentLayout>
</template>
