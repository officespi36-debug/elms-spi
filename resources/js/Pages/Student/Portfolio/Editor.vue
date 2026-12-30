<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { ArrowLeft, Check, LoaderCircle, Save, Send, Trash2, Upload } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import Steps from '@/Components/Student/Lab/Steps.vue'
import ProjectStatus from '@/Components/Student/Portfolio/ProjectStatus.vue'
import ReviewList from '@/Components/Student/Portfolio/ReviewList.vue'
import { change, fileGlyph, keep, sizeOf, type Project, type Review } from '@/Components/Student/Portfolio/project'
import { bad, field, heading, label, panel } from '@/Components/Student/Lab/Tools/ui'
import { glyph, say, t, type Course } from '@/Components/Student/Lab/work'

const props = defineProps<{ project: Project | null; reviews: Review[]; courses: Course[]; labs: { id: number; title: string }[]; types: string[]; limits: { files: number; mb: number } }>()
const project = ref<Project | null>(props.project)
const form = reactive({
  title: props.project?.title ?? '', summary: props.project?.summary ?? '', description: props.project?.description ?? '', link_url: props.project?.link_url ?? '',
  course_id: (props.courses.find(row => row.id === props.project?.course?.id)?.id ?? (props.project ? null : props.courses.length === 1 ? props.courses[0].id : null)) as number | null,
  on_show: props.project?.on_show ?? true,
})
const kept = ref(JSON.stringify(form))
const dirty = computed(() => JSON.stringify(form) !== kept.value)
const busy = ref<'' | 'save' | 'file' | 'submit' | 'delete'>('')
const message = ref<{ text: string; ok: boolean } | null>(null)
const fail = (error: unknown) => { message.value = { text: (error as Error).message, ok: false } }
const files = computed(() => project.value?.attachments ?? [])
const full = computed(() => files.value.length >= props.limits.files)

const took = (next: Project) => {
  project.value = next
  keep(next, `/student/portfolio/${next.id}/edit`)
}
const store = async () => {
  if (!form.title.trim()) {
    document.getElementById('pf-title')?.focus()
    throw new Error(t('សូមដាក់ចំណងជើងគម្រោងជាមុនសិន', 'Give the project a title first'))
  }
  const now = JSON.stringify(form)
  const answer = await change(project.value ? `/${project.value.id}` : '', project.value ? 'PUT' : 'POST', { ...form, link_url: form.link_url.trim() || null })
  kept.value = now
  took(answer.project)
}
const work = async (kind: typeof busy.value, task: () => Promise<string | void>) => {
  if (busy.value) return
  busy.value = kind
  message.value = null
  try {
    const text = await task()
    if (text) message.value = { text, ok: true }
  } catch (error) { fail(error) } finally { busy.value = '' }
}
const save = () => work('save', async () => { await store(); return t('បានរក្សាទុកព្រាង', 'Draft saved') })

// ── Files ──
const picker = ref<HTMLInputElement | null>(null)
const over = ref(false)
const add = (list: FileList | null | undefined) => {
  const chosen: File[] = Array.from(list ?? [])
  if (picker.value) picker.value.value = ''
  if (!chosen.length) return
  void work('file', async () => {
    const large = chosen.find(file => file.size > props.limits.mb * 1024 * 1024)
    if (large) throw new Error(t(`${large.name} ធំជាង ${props.limits.mb} MB`, `${large.name} is larger than ${props.limits.mb} MB`))
    if (!project.value) await store()
    for (const file of chosen) {
      const body = new FormData()
      body.append('file', file)
      took((await change(`/${project.value!.id}/files`, 'POST', body)).project)
    }
    return t('បានបន្ថែមឯកសារ', 'File added')
  })
}
const lab = ref<number | ''>('')
const addLab = () => work('file', async () => {
  if (lab.value === '') return
  if (!project.value) await store()
  took((await change(`/${project.value!.id}/lab`, 'POST', { lab_project_id: lab.value })).project)
  lab.value = ''
  return t('បានបន្ថែមការងារអនុវត្ត', 'Lab work added')
})
const removeFile = (id: number) => work('file', async () => { took((await change(`/${project.value!.id}/files/${id}`, 'DELETE')).project) })

// ── Hand in ──
const needs = computed(() => [
  { name: t('ចំណងជើង', 'Title'), done: !!form.title.trim() },
  { name: t('ការពិពណ៌នា (យ៉ាងតិច 20 តួអក្សរ)', 'Description (at least 20 characters)'), done: [...form.description.trim()].length >= 20 },
  { name: t('ឯកសារ ឬតំណមួយ', 'A file or a link'), done: files.value.length > 0 || !!form.link_url.trim() },
  { name: t('វគ្គសិក្សា', 'Course'), done: form.course_id !== null },
])
const ready = computed(() => needs.value.every(row => row.done))
const leaving = ref(false)
const submit = () => work('submit', async () => {
  if (dirty.value || !project.value) await store()
  const { project: sent } = await change(`/${project.value!.id}/submit`, 'POST')
  leaving.value = true
  router.visit(`/student/portfolio/${sent.id}`, { replace: true })
})
const remove = () => {
  if (!confirm(t('លុបគម្រោងនេះ និងឯកសាររបស់វា?', 'Delete this project and its files?'))) return
  void work('delete', async () => {
    await change(`/${project.value!.id}`, 'DELETE')
    leaving.value = true
    router.visit('/student/portfolio', { replace: true })
  })
}
const steps = computed(() => [
  { name: t('បង្កើត', 'Create'), done: !!project.value },
  { name: t('ឯកសារ និងពិពណ៌នា', 'Files and description'), done: needs.value[1].done && needs.value[2].done },
  { name: t('រក្សាទុកព្រាង', 'Save draft'), done: !!project.value && !dirty.value },
  { name: t('ប្រគល់', 'Submit'), done: false },
  { name: t('គ្រូពិនិត្យ', 'Teacher review'), done: false },
])

// ── Nothing typed is lost by accident ──
const guard = (event: BeforeUnloadEvent) => { if (dirty.value && !leaving.value) event.preventDefault() }
let off = () => {}
onMounted(() => {
  window.addEventListener('beforeunload', guard)
  off = router.on('before', event => {
    if (event.detail.visit.prefetch || leaving.value || !dirty.value) return
    if (!confirm(t('ការកែប្រែមិនទាន់រក្សាទុក។ ចាកចេញ?', 'Your changes are not saved. Leave?'))) event.preventDefault()
  })
})
onBeforeUnmount(() => { window.removeEventListener('beforeunload', guard); off() })
</script>

<template>
  <StudentLayout :title="project ? project.title : t('គម្រោងថ្មី', 'New project')">
    <div class="mx-auto w-full max-w-[1280px] min-w-0 pb-24 text-(color:--d-ink) notranslate" translate="no" data-editor>
      <header class="pb-6 pt-1">
        <Link href="/student/portfolio" class="inline-flex min-h-10 items-center gap-2 text-sm text-(color:--d-muted) hover:text-(color:--d-ink)"><ArrowLeft class="size-4" aria-hidden="true" />{{ t('សំណុំស្នាដៃ', 'Project Portfolio') }}</Link>
        <div class="mt-1 flex min-w-0 items-center gap-4"><img :src="glyph('portfolio')" alt="" width="48" height="48" class="size-11 shrink-0 sm:size-12" /><h1 class="min-w-0 flex-1 truncate text-[24px] font-light leading-[1.5] sm:text-[32px]">{{ project ? project.title : t('គម្រោងថ្មី', 'New project') }}</h1><ProjectStatus v-if="project" :status="project.status" /></div>
        <Steps :steps="steps" class="mt-5 max-w-5xl" />
      </header>

      <form class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_340px]" @submit.prevent="save">
        <div class="min-w-0 space-y-5">
          <section :class="panel" class="space-y-5">
            <div><label for="pf-title" :class="label">{{ t('ចំណងជើង', 'Title') }}</label><input id="pf-title" v-model="form.title" maxlength="150" autocomplete="off" :class="field" /></div>
            <div><label for="pf-summary" :class="label">{{ t('សេចក្តីសង្ខេប (បង្ហាញលើកាត)', 'Summary (shown on the card)') }}</label><input id="pf-summary" v-model="form.summary" maxlength="300" autocomplete="off" :class="field" /></div>
            <div><label for="pf-text" :class="label">{{ t('ការពិពណ៌នា៖ គោលបំណង របៀបធ្វើ និងលទ្ធផល', 'Description: the aim, how you did it and the result') }}</label><textarea id="pf-text" v-model="form.description" rows="10" maxlength="10000" :class="[field, 'leading-[1.8]!']"></textarea></div>
            <div><label for="pf-link" :class="label">{{ t('តំណ (GitHub, Google Drive, វេបសាយ…)', 'Link (GitHub, Google Drive, website…)') }}</label><input id="pf-link" v-model="form.link_url" type="url" maxlength="500" placeholder="https://" autocomplete="off" :class="field" /></div>
          </section>

          <section :class="panel" data-attachments>
            <h2 :class="heading">{{ t('ឯកសារ', 'Files') }} <span class="text-(color:--d-muted) tabular-nums">{{ files.length }}/{{ limits.files }}</span></h2>
            <ul v-if="files.length" class="mt-3 grid gap-3 sm:grid-cols-2">
              <li v-for="file in files" :key="file.id" class="flex min-w-0 items-center gap-3 rounded-[22px] border border-(--d-line) p-3" :data-file="file.id"><img :src="file.picture ? file.url : fileGlyph(file.name)" alt="" class="size-11 shrink-0 rounded-lg" :class="file.picture ? 'object-cover' : 'object-contain p-1'" /><span class="min-w-0 flex-1"><a :href="file.url" target="_blank" rel="noopener" class="block truncate text-[15px] leading-relaxed hover:underline">{{ file.name }}</a><span class="block text-[13px] leading-snug tabular-nums text-(color:--d-muted)">{{ sizeOf(file.size) }}</span></span><button type="button" class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-xl text-(color:--d-muted) hover:text-[#c22744] dark:hover:text-[#ff8b9c]" :disabled="!!busy" :aria-label="`${t('លុប', 'Delete')} ${file.name}`" @click="removeFile(file.id)"><Trash2 class="size-[18px]" aria-hidden="true" /></button></li>
            </ul>
            <template v-if="!full">
              <button type="button" class="mt-4 flex w-full cursor-pointer flex-col items-center gap-1.5 rounded-[22px] border border-dashed px-4 py-7 text-center transition-colors" :class="over ? 'border-(--d-accent) bg-(--d-raised)/60' : 'border-(--d-line-strong) hover:border-(--d-ink)'" :disabled="!!busy" data-drop @click="picker?.click()" @dragover.prevent="over = true" @dragleave="over = false" @drop.prevent="over = false; add($event.dataTransfer?.files)"><LoaderCircle v-if="busy === 'file'" class="size-6 animate-spin" aria-hidden="true" /><Upload v-else class="size-6 text-(color:--d-muted)" aria-hidden="true" /><span class="text-[15px] leading-relaxed">{{ t('ជ្រើសឯកសារ ឬអូសមកដាក់ទីនេះ', 'Choose files or drop them here') }}</span><span class="text-[13px] leading-relaxed text-(color:--d-muted)">{{ t(`រូបភាព PDF Word Excel កូដ ឬ ZIP · ធំបំផុត ${limits.mb} MB`, `Pictures, PDF, Word, Excel, code or ZIP · up to ${limits.mb} MB`) }}</span></button>
              <input ref="picker" type="file" multiple class="hidden" :accept="types.map(type => `.${type}`).join(',')" data-picker @change="add(($event.target as HTMLInputElement).files)" />
              <div v-if="labs.length" class="mt-4 flex flex-wrap items-end gap-3"><div class="min-w-0 flex-1 basis-60"><label for="pf-lab" :class="label">{{ t('ឬយកពីការងារអនុវត្តដែលបានរក្សាទុក', 'Or add work saved in the labs') }}</label><select id="pf-lab" v-model="lab" :class="field"><option value="" disabled>{{ t('ជ្រើសការងារ', 'Choose work') }}</option><option v-for="row in labs" :key="row.id" :value="row.id">{{ row.title }}</option></select></div><button type="button" class="dash-outline h-11 cursor-pointer px-5 text-sm max-sm:w-full" :disabled="lab === '' || !!busy" data-add-lab @click="addLab">{{ t('បន្ថែម', 'Add') }}</button></div>
            </template>
          </section>
        </div>

        <aside class="min-w-0 space-y-5 lg:sticky lg:top-[76px]">
          <section :class="panel" class="space-y-5">
            <div><label for="pf-course" :class="label">{{ t('វគ្គសិក្សា (គ្រូដែលពិនិត្យ)', 'Course (its teacher reviews it)') }}</label><select id="pf-course" v-model="form.course_id" :class="field"><option :value="null">{{ courses.length ? t('ជ្រើសវគ្គ', 'Choose a course') : t('មិនទាន់មានវគ្គ', 'No course yet') }}</option><option v-for="row in courses" :key="row.id" :value="row.id">{{ say(row) }}{{ row.teacher ? ` — ${say(row.teacher)}` : '' }}</option></select><p v-if="!courses.length" class="mt-2 text-[13px] leading-relaxed text-(color:--d-muted)">{{ t('ចុះឈ្មោះក្នុងវគ្គដែលមានគ្រូ ទើបអាចប្រគល់បាន', 'Enrol in a course with a teacher to hand in a project') }} <Link href="/student/browse" class="whitespace-nowrap text-(color:--d-accent) underline underline-offset-4" data-find-course>{{ t('រកវគ្គសិក្សា', 'Find a course') }}</Link></p></div>
            <label class="flex cursor-pointer items-start gap-3 text-[15px] leading-relaxed"><input v-model="form.on_show" type="checkbox" class="mt-1 size-[18px] shrink-0 accent-(--d-accent)" />{{ t('បង្ហាញជាសាធារណៈក្នុងសាលា ពេលគ្រូអនុម័ត', 'Show it to other students once approved') }}</label>
            <ul class="space-y-2 border-t border-(--d-line) pt-4" data-needs><li v-for="row in needs" :key="row.name" class="flex items-start gap-2.5 text-sm leading-relaxed" :class="!row.done && 'text-(color:--d-muted)'"><span class="mt-0.5 grid size-[18px] shrink-0 place-items-center rounded-full border" :class="row.done ? 'border-(--d-done) bg-(--d-done) text-(color:--d-panel)' : 'border-(--d-line-strong)'"><Check v-if="row.done" class="size-3" aria-hidden="true" /></span>{{ row.name }}</li></ul>
            <div class="grid gap-2.5"><button type="button" class="dash-solid h-11 cursor-pointer px-5 text-sm" :disabled="!ready || !!busy" data-submit @click="submit"><LoaderCircle v-if="busy === 'submit'" class="size-4 animate-spin" aria-hidden="true" /><Send v-else class="size-4" aria-hidden="true" />{{ project?.status === 'changes' ? t('ប្រគល់ម្តងទៀត', 'Hand in again') : t('ប្រគល់ជូនគ្រូ', 'Hand in to the teacher') }}</button><button type="submit" class="dash-outline h-11 cursor-pointer px-5 text-sm" :disabled="!!busy || (!!project && !dirty)" data-save><LoaderCircle v-if="busy === 'save'" class="size-4 animate-spin" aria-hidden="true" /><Save v-else class="size-4" aria-hidden="true" />{{ t('រក្សាទុកព្រាង', 'Save draft') }}</button></div>
            <p v-if="message" :role="message.ok ? 'status' : 'alert'" :class="['text-sm leading-relaxed [overflow-wrap:anywhere]', message.ok ? 'text-(color:--d-done)' : bad]" data-message>{{ message.text }}</p>
          </section>
          <ReviewList :reviews="reviews" />
          <button v-if="project" type="button" class="inline-flex min-h-10 cursor-pointer items-center gap-2 px-1 text-sm text-(color:--d-muted) hover:text-[#c22744] dark:hover:text-[#ff8b9c]" :disabled="!!busy" data-delete @click="remove"><Trash2 class="size-4" aria-hidden="true" />{{ t('លុបគម្រោង', 'Delete project') }}</button>
        </aside>
      </form>
    </div>
  </StudentLayout>
</template>
