<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { LoaderCircle, Save, Trash2 } from 'lucide-vue-next'
import { card, day, field, rate, statusName, statusTone, STATUSES, t, td, th, titleOf, type Status, type Summary } from '@/Components/Attendance/attendance'
import { i18n } from '@/Services/i18n'
import TeacherLayout from '@/Layouts/TeacherLayout.vue'

interface Student { id: number; name: string; name_kh: string | null; code: string | null }
interface Session { id: number; date: string; period: number; topic: string | null; summary: Summary; records: { student_id: number; status: Status; note: string | null }[] }
const props = defineProps<{ courses: { id: number; title: string; title_kh: string | null }[]; courseId: number | null; today: string; students: Student[]; sessions: Session[] }>()

const form = useForm({ course_id: props.courseId, date: props.today, period: 1, topic: '', records: [] as { student_id: number; status: Status | ''; note: string }[] })
const saved = ref('')
const nameOf = (student: Student) => (i18n.locale.value === 'km' && student.name_kh) || student.name
const byId = computed(() => new Map(props.students.map(student => [student.id, student])))
// The class that is already recorded for the chosen day and period, if there is one.
const existing = computed(() => props.sessions.find(item => item.date === form.date && item.period === Number(form.period)))

// Shows what is recorded. A new class starts with no status, so nobody is marked by accident.
const fill = () => {
  const kept = new Map(existing.value?.records.map(record => [record.student_id, record]))
  form.records = props.students.map(({ id }) => ({ student_id: id, status: kept.get(id)?.status ?? '', note: kept.get(id)?.note ?? '' }))
  form.topic = existing.value?.topic ?? ''
}
watch([() => form.date, () => form.period, () => props.courseId], () => { form.course_id = props.courseId; form.clearErrors(); saved.value = ''; fill() }, { immediate: true })

const missing = computed(() => form.records.filter(record => !record.status).length)
const markRest = () => form.records.forEach(record => { record.status ||= 'present' })
const save = () => form.post('/teacher/attendance', { preserveScroll: true, preserveState: true, onSuccess: () => { saved.value = t('បានរក្សាទុកវត្តមាន។', 'Attendance saved.'); fill() } })
const choose = (event: Event) => router.get('/teacher/attendance', { course: (event.target as HTMLSelectElement).value }, { preserveState: true })
const openClass = (item: Session) => { form.date = item.date; form.period = item.period; window.scrollTo({ top: 0 }) }
const remove = (item: Session) => {
  if (!confirm(t(`លុបវត្តមានថ្ងៃ ${day(item.date)} វេនទី ${item.period}?`, `Delete the attendance of ${day(item.date)}, period ${item.period}?`))) return
  router.delete(`/teacher/attendance/${item.id}`, { preserveScroll: true, preserveState: true, onSuccess: () => { fill(); saved.value = t('បានលុប។', 'Deleted.') } })
}
const errors = computed(() => [...new Set(Object.values(form.errors))])
</script>

<template>
  <TeacherLayout :title="t('វត្តមាន', 'Attendance')">
    <div class="space-y-5 pb-8">
      <h1 class="text-xl md:text-2xl font-bold text-slate-900 dark:text-white">{{ t('វត្តមាន', 'Attendance') }}</h1>
      <p v-if="!courses.length" :class="[card, 'p-8 text-center text-sm text-slate-600 dark:text-slate-300']">{{ t('អ្នកមិនទាន់មានវគ្គសិក្សាទេ។', 'You have no courses yet.') }}</p>
      <template v-else>
        <form :class="[card, 'p-4 sm:p-5']" @submit.prevent="save">
          <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div><label for="at-course" class="block mb-1 text-sm font-medium text-slate-700 dark:text-slate-200">{{ t('វគ្គសិក្សា', 'Course') }}</label><select id="at-course" :value="courseId ?? ''" :class="field" @change="choose"><option v-for="item in courses" :key="item.id" :value="item.id">{{ titleOf(item) }}</option></select></div>
            <div><label for="at-date" class="block mb-1 text-sm font-medium text-slate-700 dark:text-slate-200">{{ t('ថ្ងៃ', 'Date') }}</label><input id="at-date" v-model="form.date" type="date" required :max="today" :class="field" /></div>
            <div><label for="at-period" class="block mb-1 text-sm font-medium text-slate-700 dark:text-slate-200">{{ t('វេន', 'Period') }}</label><select id="at-period" v-model.number="form.period" :class="field"><option v-for="n in 6" :key="n" :value="n">{{ n }}</option></select></div>
            <div><label for="at-topic" class="block mb-1 text-sm font-medium text-slate-700 dark:text-slate-200">{{ t('មេរៀន (មិនចាំបាច់)', 'Topic (optional)') }}</label><input id="at-topic" v-model="form.topic" maxlength="150" :class="field" /></div>
          </div>

          <p v-if="!students.length" class="mt-5 text-sm text-slate-600 dark:text-slate-300">{{ t('វគ្គនេះមិនទាន់មាននិស្សិតចុះឈ្មោះទេ។', 'No students are enrolled in this course yet.') }}</p>
          <template v-else>
            <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
              <p class="text-sm text-slate-600 dark:text-slate-300" aria-live="polite">{{ existing ? t('កំពុងកែវត្តមានដែលបានរក្សាទុក។', 'You are correcting a saved class.') : '' }} {{ missing ? t(`នៅសល់ ${missing} នាក់មិនទាន់គូស។`, `${missing} not marked yet.`) : t('បានគូសគ្រប់គ្នា។', 'Everyone is marked.') }}</p>
              <button v-if="missing" type="button" class="min-h-10 px-4 rounded-full border border-slate-300 dark:border-slate-600 text-sm font-semibold text-slate-800 dark:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer" @click="markRest">{{ t('គូសអ្នកនៅសល់ថាមានវត្តមាន', 'Mark the rest present') }}</button>
            </div>
            <ul role="list" class="mt-3 divide-y divide-slate-200 dark:divide-slate-700">
              <li v-for="record in form.records" :key="record.student_id" class="py-3 grid gap-3 lg:grid-cols-[minmax(0,1fr)_auto_14rem] lg:items-center">
                <div class="min-w-0"><p class="font-medium text-slate-900 dark:text-white break-words">{{ nameOf(byId.get(record.student_id)!) }}</p><p v-if="byId.get(record.student_id)?.code" class="text-xs text-slate-600 dark:text-slate-300">{{ byId.get(record.student_id)?.code }}</p></div>
                <fieldset class="grid grid-cols-2 sm:flex gap-2"><legend class="sr-only">{{ t('ស្ថានភាព', 'Status') }} {{ nameOf(byId.get(record.student_id)!) }}</legend>
                  <label v-for="status in STATUSES" :key="status" class="flex items-center gap-2 min-h-10 px-3 rounded-lg border text-sm cursor-pointer has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-blue-600" :class="record.status === status ? ['border-current font-semibold', statusTone[status]] : 'border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-200'"><input v-model="record.status" type="radio" :name="`s-${record.student_id}`" :value="status" class="accent-blue-600" />{{ statusName(status) }}</label>
                </fieldset>
                <input v-model="record.note" maxlength="150" :aria-label="`${t('កំណត់ចំណាំ', 'Note')} ${nameOf(byId.get(record.student_id)!)}`" :placeholder="t('កំណត់ចំណាំ', 'Note')" :class="field" />
              </li>
            </ul>
            <div class="mt-4 flex flex-wrap items-center gap-3">
              <button type="submit" :disabled="form.processing || !!missing" class="inline-flex items-center gap-2 min-h-11 px-6 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold cursor-pointer disabled:opacity-50 disabled:cursor-default"><LoaderCircle v-if="form.processing" class="w-4 h-4 animate-spin" aria-hidden="true" /><Save v-else class="w-4 h-4" aria-hidden="true" />{{ t('រក្សាទុកវត្តមាន', 'Save attendance') }}</button>
              <p v-if="saved" role="status" class="text-sm text-emerald-700 dark:text-emerald-400">{{ saved }}</p>
              <p v-for="error in errors" :key="error" role="alert" class="text-sm text-rose-700 dark:text-rose-400">{{ error }}</p>
            </div>
          </template>
        </form>

        <section v-if="sessions.length" :class="[card, 'overflow-hidden']">
          <h2 class="px-4 pt-4 text-base font-semibold text-slate-900 dark:text-white">{{ t('ថ្នាក់ដែលបានកត់ត្រា', 'Recorded classes') }} ({{ sessions.length }})</h2>
          <div class="relative overflow-x-auto"><table class="w-full">
            <thead class="border-b border-slate-200 dark:border-slate-700"><tr><th scope="col" :class="th">{{ t('ថ្ងៃ', 'Date') }}</th><th scope="col" :class="th">{{ t('វេន', 'Period') }}</th><th scope="col" :class="th">{{ t('មេរៀន', 'Topic') }}</th><th v-for="status in STATUSES" :key="status" scope="col" :class="th">{{ statusName(status) }}</th><th scope="col" :class="th">{{ t('អត្រា', 'Rate') }}</th><th><span class="sr-only">{{ t('សកម្មភាព', 'Actions') }}</span></th></tr></thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-700"><tr v-for="item in sessions" :key="item.id"><td :class="[td, 'whitespace-nowrap']"><button type="button" class="min-h-10 font-medium text-blue-700 dark:text-blue-300 hover:underline cursor-pointer" @click="openClass(item)">{{ day(item.date) }}</button></td><td :class="td">{{ item.period }}</td><td :class="td">{{ item.topic || '—' }}</td><td v-for="status in STATUSES" :key="status" :class="td">{{ item.summary[status] }}</td><td :class="[td, 'font-semibold']">{{ rate(item.summary.rate) }}</td><td class="pr-2"><button type="button" class="grid place-items-center w-10 h-10 rounded-lg text-slate-500 dark:text-slate-400 hover:text-rose-700 dark:hover:text-rose-400 cursor-pointer" :aria-label="`${t('លុប', 'Delete')} ${day(item.date)}`" @click="remove(item)"><Trash2 class="w-4 h-4" aria-hidden="true" /></button></td></tr></tbody>
          </table></div>
        </section>
      </template>
    </div>
  </TeacherLayout>
</template>
