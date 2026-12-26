<script setup lang="ts">
import { ref, watch } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { Pencil, Pin, Trash2 } from 'lucide-vue-next'
import { formatMoment, toInputParts } from '@/composables/cambodiaTime'
import { field, isKm, label, looks, outline, problem, quiet, solid, t, type CourseOption } from '@/Components/Discussions/desk'

interface Row { id: number; title: string; title_en: string | null; body: string; body_en: string | null; course_id: number; urgent: boolean; pinned: boolean; later: boolean; at: string | null; reads: number; students: number }
const props = defineProps<{ rows: Row[]; courses: CourseOption[] }>()
const adding = defineModel<boolean>('adding', { required: true })
const look = looks.staff
const input = [field, look.focus]
const editing = ref<Row | null>(null)
const blank = () => ({ course_id: props.courses.length === 1 ? props.courses[0].id : ('' as number | ''), title: '', body: '', title_en: '', body_en: '', urgent: false, pinned: false, date: '', time: '' })
const form = useForm(blank())
watch(adding, on => { if (on && !editing.value) { Object.assign(form, blank()); form.clearErrors() } if (!on) editing.value = null })
const edit = (row: Row) => {
  editing.value = row
  const when = row.later && row.at ? toInputParts(row.at) : { date: '', time: '' }
  Object.assign(form, { course_id: row.course_id, title: row.title, body: row.body, title_en: row.title_en ?? '', body_en: row.body_en ?? '', urgent: row.urgent, pinned: row.pinned, ...when })
  form.clearErrors()
  adding.value = true
  window.scrollTo({ top: 0 })
}
watch(() => form.data(), (now, before) => { for (const key of Object.keys(now) as (keyof typeof now)[]) if (now[key] !== before[key]) form.clearErrors(key) })
const save = () => {
  const options = { preserveScroll: true, preserveState: true, onSuccess: () => { adding.value = false } }
  editing.value ? form.put(`/teacher/discussions/announcement/${editing.value.id}`, options) : form.post('/teacher/discussions/announcement', options)
}
const remove = (row: Row) => {
  if (confirm(t(`លុប «${row.title}»?`, `Delete "${row.title}"?`))) router.delete(`/teacher/discussions/announcement/${row.id}`, { preserveScroll: true, preserveState: true })
}
const courseName = (id: number) => { const c = props.courses.find(item => item.id === id); return c ? (isKm() ? c.title_kh : c.title) : '' }
</script>

<template>
  <div class="space-y-5">
    <form v-if="adding" :class="[look.card, 'p-4 sm:p-6']" novalidate @submit.prevent="save">
      <h2 class="text-lg font-medium leading-relaxed text-slate-900 dark:text-white">{{ editing ? t('កែសេចក្តីប្រកាស', 'Edit announcement') : t('សេចក្តីប្រកាសថ្មី', 'New announcement') }}</h2>
      <div class="mt-4 max-w-3xl space-y-4">
        <div><label for="an-course" :class="label">{{ t('ជូននិស្សិតក្នុងវគ្គ', 'For students of') }}</label><select id="an-course" v-model="form.course_id" :class="input"><option value="" disabled>{{ t('ជ្រើសវគ្គ', 'Choose a course') }}</option><option v-for="c in courses" :key="c.id" :value="c.id">{{ isKm() ? c.title_kh : c.title }}</option></select><p v-if="form.errors.course_id" role="alert" :class="problem">{{ form.errors.course_id }}</p></div>
        <div><label for="an-title" :class="label">{{ t('ចំណងជើង', 'Title') }}</label><input id="an-title" v-model="form.title" maxlength="200" :class="input" /><p v-if="form.errors.title" role="alert" :class="problem">{{ form.errors.title }}</p></div>
        <div><label for="an-body" :class="label">{{ t('ខ្លឹមសារ', 'Text') }}</label><textarea id="an-body" v-model="form.body" rows="4" maxlength="5000" :class="input"></textarea><p v-if="form.errors.body" role="alert" :class="problem">{{ form.errors.body }}</p></div>
        <details :open="!!form.title_en || !!form.body_en"><summary class="min-h-10 cursor-pointer text-[15px] leading-10 text-slate-800 dark:text-slate-100">{{ t('បន្ថែមជាភាសាអង់គ្លេស', 'Add an English version') }}</summary>
          <div class="mt-2 space-y-4"><div><label for="an-title-en" :class="label">{{ t('ចំណងជើង (អង់គ្លេស)', 'Title (English)') }}</label><input id="an-title-en" v-model="form.title_en" maxlength="200" :class="input" /></div><div><label for="an-body-en" :class="label">{{ t('ខ្លឹមសារ (អង់គ្លេស)', 'Text (English)') }}</label><textarea id="an-body-en" v-model="form.body_en" rows="4" maxlength="5000" :class="input"></textarea></div></div></details>
        <fieldset class="grid gap-4 sm:grid-cols-2"><legend :class="label">{{ t('ផ្សាយនៅពេលណា (ទុកទទេ = ឥឡូវនេះ)', 'When (leave empty for now)') }}</legend><input v-model="form.date" type="date" :aria-label="t('ថ្ងៃ', 'Date')" :class="input" /><input v-model="form.time" type="time" :aria-label="t('ម៉ោង', 'Time')" :class="input" /><p v-if="form.errors.date || form.errors.time" role="alert" :class="problem">{{ t('សូមបំពេញទាំងថ្ងៃ និងម៉ោង។', 'Fill in both the date and the time.') }}</p></fieldset>
        <div class="flex flex-wrap gap-x-8"><label class="flex min-h-11 cursor-pointer items-center gap-3 text-[15px] text-slate-800 dark:text-slate-100"><input v-model="form.urgent" type="checkbox" class="size-5 accent-blue-600" />{{ t('សំខាន់', 'Important') }}</label><label class="flex min-h-11 cursor-pointer items-center gap-3 text-[15px] text-slate-800 dark:text-slate-100"><input v-model="form.pinned" type="checkbox" class="size-5 accent-blue-600" />{{ t('ខ្ទាស់ខាងលើ', 'Pin to the top') }}</label></div>
        <div class="flex flex-wrap gap-3"><button type="submit" :disabled="form.processing" :class="[solid, look.solid]">{{ editing ? t('រក្សាទុក', 'Save') : t('ផ្សាយ', 'Publish') }}</button><button type="button" :class="outline" @click="adding = false">{{ t('បោះបង់', 'Cancel') }}</button></div>
      </div>
    </form>

    <ul v-if="rows.length" :class="[look.card, 'divide-y divide-slate-200 overflow-hidden dark:divide-slate-700']">
      <li v-for="row in rows" :key="row.id" data-announcement class="px-4 py-4 sm:px-6">
        <div class="flex flex-wrap items-start justify-between gap-x-4">
          <div class="min-w-0 flex-1"><h3 class="flex items-center gap-2 text-base font-medium leading-relaxed text-slate-900 dark:text-white"><Pin v-if="row.pinned" class="size-4 shrink-0 text-blue-700 dark:text-blue-300" :aria-label="t('ខ្ទាស់', 'Pinned')" /><span class="break-words">{{ row.title }}</span></h3>
            <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ courseName(row.course_id) }}<template v-if="row.at"> · {{ row.later ? t('នឹងផ្សាយ ', 'Goes out ') : '' }}{{ formatMoment(row.at, isKm()) }}</template><template v-if="!row.later"> · {{ t(`បានអាន ${row.reads}/${row.students} នាក់`, `Read by ${row.reads} of ${row.students}`) }}</template></p></div>
          <div class="-mr-2.5 flex"><button type="button" :class="quiet" @click="edit(row)"><Pencil class="size-4" aria-hidden="true" />{{ t('កែ', 'Edit') }}</button><button type="button" :class="quiet" @click="remove(row)"><Trash2 class="size-4" aria-hidden="true" />{{ t('លុប', 'Delete') }}</button></div>
        </div>
        <p class="mt-1.5 max-w-3xl whitespace-pre-line break-words text-[15px] leading-relaxed text-slate-800 dark:text-slate-100">{{ row.body }}</p>
      </li>
    </ul>
  </div>
</template>
