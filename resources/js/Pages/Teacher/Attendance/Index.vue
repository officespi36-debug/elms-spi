<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { Check, LoaderCircle, Save, Trash2 } from 'lucide-vue-next'
import StatusChoice from '@/Components/Attendance/StatusChoice.vue'
import { day, field, rate, statusGlyph, statusName, STATUSES, t, titleOf, type Status, type Summary } from '@/Components/Attendance/attendance'
import { i18n } from '@/Services/i18n'
import TeacherLayout from '@/Layouts/TeacherLayout.vue'

interface Student { id: number; name: string; name_kh: string | null; code: string | null }
interface Session { id: number; date: string; period: number; topic: string | null; summary: Summary; records: { student_id: number; status: Status; note: string | null; settled: boolean; request: { wanted: Status; reason: string } | null }[] }
const props = defineProps<{ courses: { id: number; title: string; title_kh: string | null }[]; courseId: number | null; today: string; students: Student[]; sessions: Session[] }>()

// The teaching calendar links to a class on its own date.
const wantedDate = new URLSearchParams(window.location.search).get('date') ?? ''
const startDate = /^\d{4}-\d{2}-\d{2}$/.test(wantedDate) && wantedDate <= props.today ? wantedDate : props.today
const form = useForm({ course_id: props.courseId, date: startDate, period: 1, topic: '', records: [] as { student_id: number; status: Status | ''; note: string }[] })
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

const keptOf = (student: number) => existing.value?.records.find(record => record.student_id === student)
const count = (status: Status) => form.records.filter(record => record.status === status).length
const missing = computed(() => form.records.filter(record => !record.status).length)
const markRest = () => form.records.forEach(record => { record.status ||= 'present' })
const save = () => form.post('/teacher/attendance', { preserveScroll: true, preserveState: true, onSuccess: () => { saved.value = t('បានរក្សាទុកវត្តមាន។', 'Attendance saved.'); fill() } })
const choose = (event: Event) => router.get('/teacher/attendance', { course: (event.target as HTMLSelectElement).value }, { preserveState: true })
const openClass = (item: Session) => { form.date = item.date; form.period = item.period; window.scrollTo({ top: 0 }) }
const remove = (item: Session) => {
  if (!confirm(t(`លុបវត្តមានថ្ងៃ ${day(item.date)} វេនទី ${item.period}?`, `Delete the attendance of ${day(item.date)}, period ${item.period}?`))) return
  router.delete(`/teacher/attendance/${item.id}`, { preserveScroll: true, preserveState: true, onSuccess: page => { fill(); const refused = (page.props as any).flash?.error; if (refused) window.alert(refused); else saved.value = t('បានលុប។', 'Deleted.') } })
}
const errors = computed(() => [...new Set(Object.values(form.errors))])
</script>

<template>
  <TeacherLayout :title="t('វត្តមាន', 'Attendance')">
    <div class="calendar-shell mx-auto w-full max-w-[1440px] min-w-0 space-y-5 pb-8 text-(color:--d-ink) notranslate" translate="no">
      <header class="flex items-center gap-4 pb-2">
        <img :src="'/images/glyphs/attendance.svg'" alt="" width="52" height="52" class="size-11 shrink-0 sm:size-[52px]" />
        <div class="min-w-0"><h1 class="text-2xl font-semibold leading-[1.5] sm:text-[28px]">{{ t('ស្រង់វត្តមាន', 'Take attendance') }}</h1><p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('និស្សិតឃើញភ្លាម ពេលអ្នករក្សាទុក', 'Students see it as soon as you save') }}</p></div>
      </header>
      <p v-if="!courses.length" class="panel p-8 text-center text-[15px] text-(color:--d-muted)">{{ t('អ្នកមិនទាន់មានវគ្គសិក្សាទេ។', 'You have no courses yet.') }}</p>
      <template v-else>
        <form class="panel p-4 sm:p-6" @submit.prevent="save">
          <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_2fr]">
            <div class="min-w-0"><label for="at-course" class="name">{{ t('វគ្គសិក្សា', 'Course') }}</label><select id="at-course" :value="courseId ?? ''" :class="[field, 'h-11!']" @change="choose"><option v-for="item in courses" :key="item.id" :value="item.id">{{ titleOf(item) }}</option></select></div>
            <div><label for="at-date" class="name">{{ t('ថ្ងៃ', 'Date') }}</label><input id="at-date" v-model="form.date" type="date" required :max="today" :class="[field, 'h-11!']" /></div>
            <div><label for="at-period" class="name">{{ t('វេន', 'Period') }}</label><select id="at-period" v-model.number="form.period" :class="[field, 'h-11!']"><option v-for="n in 6" :key="n" :value="n">{{ n }}</option></select></div>
            <div class="min-w-0"><label for="at-topic" class="name">{{ t('មេរៀន (មិនចាំបាច់)', 'Topic (optional)') }}</label><input id="at-topic" v-model="form.topic" maxlength="150" :class="[field, 'h-11!']" /></div>
          </div>

          <p v-if="!students.length" class="mt-6 text-[15px] leading-relaxed text-(color:--d-muted)">{{ t('វគ្គនេះមិនទាន់មាននិស្សិតចុះឈ្មោះទេ។', 'No students are enrolled in this course yet.') }}</p>
          <template v-else>
            <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-(--d-line) pt-5">
              <ul class="flex flex-wrap gap-x-5 gap-y-2" data-counts><li v-for="status in STATUSES" :key="status" class="flex items-center gap-2 text-[15px]"><img :src="statusGlyph[status]" alt="" width="22" height="22" class="size-[22px]" />{{ statusName(status) }} <b class="font-semibold tabular-nums">{{ count(status) }}</b></li></ul>
              <button v-if="missing" type="button" class="dash-outline h-10 cursor-pointer px-4 text-sm" data-rest @click="markRest"><Check class="size-4" aria-hidden="true" />{{ t('គូសអ្នកនៅសល់ថាមានវត្តមាន', 'Mark the rest present') }}</button>
            </div>
            <ul role="list" class="mt-3 divide-y divide-(--d-line)">
              <li v-for="record in form.records" :key="record.student_id" class="grid gap-3 py-4 lg:grid-cols-[minmax(0,1fr)_auto_15rem] lg:items-center" :data-student="record.student_id">
                <div class="min-w-0"><p class="text-[15px] font-medium leading-relaxed [overflow-wrap:anywhere]">{{ nameOf(byId.get(record.student_id)!) }}</p><p v-if="byId.get(record.student_id)?.code" class="text-[13px] leading-relaxed tabular-nums text-(color:--d-muted)">{{ byId.get(record.student_id)?.code }}</p></div>
                <StatusChoice v-model="record.status" small :name="`s-${record.student_id}`" :legend="`${t('ស្ថានភាព', 'Status')} ${nameOf(byId.get(record.student_id)!)}`" :disabled="keptOf(record.student_id)?.settled" />
                <input v-model="record.note" maxlength="150" :aria-label="`${t('កំណត់ចំណាំ', 'Note')} ${nameOf(byId.get(record.student_id)!)}`" :placeholder="t('កំណត់ចំណាំ', 'Note')" :class="field" />
                <p v-if="keptOf(record.student_id)?.settled" class="text-[13px] leading-relaxed text-(color:--d-muted) lg:col-span-3">{{ t('រដ្ឋបាលបានសម្រេចស្ថានភាពនេះ តាមសំណើរបស់និស្សិត។', 'The administration decided this status after the student asked.') }}</p>
                <p v-else-if="keptOf(record.student_id)?.request" class="flex items-start gap-2.5 rounded-xl bg-(--d-raised)/60 px-4 py-3 text-[14px] leading-relaxed lg:col-span-3" data-asked><img :src="'/images/glyphs/correction.svg'" alt="" width="20" height="20" class="mt-0.5 size-5 shrink-0" /><span class="min-w-0 [overflow-wrap:anywhere]">{{ t('និស្សិតស្នើប្តូរទៅ', 'The student asks for') }} <b class="font-semibold">{{ statusName(keptOf(record.student_id)!.request!.wanted) }}</b>{{ t('៖', ':') }} {{ keptOf(record.student_id)!.request!.reason }} <span class="block text-(color:--d-muted)">{{ t('រដ្ឋបាលនឹងសម្រេច។ បើអ្នកកែតាមសំណើ សំណើនេះក៏ចប់ដែរ។', 'The administration decides. If you make the change yourself, the request is settled too.') }}</span></span></p>
              </li>
            </ul>
            <div class="save-bar sticky bottom-0 -mx-4 -mb-4 flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-(--d-line) bg-(--d-panel) px-4 py-4 sm:-mx-6 sm:-mb-6 sm:px-6">
              <button type="submit" :disabled="form.processing || !!missing" class="dash-solid h-11 cursor-pointer px-6 text-sm max-sm:w-full" data-save><LoaderCircle v-if="form.processing" class="size-4 animate-spin" aria-hidden="true" /><Save v-else class="size-4" aria-hidden="true" />{{ existing ? t('រក្សាទុកការកែ', 'Save the changes') : t('រក្សាទុកវត្តមាន', 'Save attendance') }}</button>
              <p v-if="saved" role="status" class="text-sm text-(color:--d-done)">{{ saved }}</p>
              <p v-else class="text-sm text-(color:--d-muted)" aria-live="polite">{{ missing ? t(`នៅសល់ ${missing} នាក់មិនទាន់គូស`, `${missing} not marked yet`) : t('បានគូសគ្រប់គ្នា', 'Everyone is marked') }}</p>
              <p v-for="error in errors" :key="error" role="alert" class="text-sm text-[#c22744] dark:text-[#ff8b9c]">{{ error }}</p>
            </div>
          </template>
        </form>

        <section v-if="sessions.length" class="panel p-3 sm:p-4" data-sessions>
          <h2 class="px-3 py-2 text-lg font-medium leading-relaxed">{{ t('ថ្នាក់ដែលបានស្រង់', 'Recorded classes') }} <span class="tabular-nums text-(color:--d-muted)">{{ sessions.length }}</span></h2>
          <ul class="divide-y divide-(--d-line)">
            <li v-for="item in sessions" :key="item.id" class="flex items-center gap-2">
              <button type="button" class="nav-motion grid min-w-0 flex-1 cursor-pointer gap-x-6 gap-y-1.5 rounded-xl px-3 py-3 text-left transition-colors hover:bg-(--d-raised)/60 md:grid-cols-[minmax(0,1fr)_auto_4rem] md:items-center" :data-session="item.id" @click="openClass(item)">
                <span class="min-w-0"><span class="block text-[15px] leading-relaxed">{{ day(item.date) }} · {{ t('វេនទី', 'Period') }} {{ item.period }}</span><span v-if="item.topic" class="block truncate text-[13px] leading-relaxed text-(color:--d-muted)">{{ item.topic }}</span></span>
                <span class="flex gap-4 text-sm tabular-nums"><span v-for="status in STATUSES" :key="status" class="flex items-center gap-1.5" :class="!item.summary[status] && 'opacity-45'"><img :src="statusGlyph[status]" :alt="statusName(status)" width="18" height="18" class="size-[18px]" />{{ item.summary[status] }}</span></span>
                <span class="text-lg tabular-nums md:text-right">{{ rate(item.summary.rate) }}</span>
              </button>
              <button type="button" class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-lg text-(color:--d-muted) hover:text-[#c22744] dark:hover:text-[#ff8b9c]" :aria-label="`${t('លុប', 'Delete')} ${day(item.date)}`" @click="remove(item)"><Trash2 class="size-4" aria-hidden="true" /></button>
            </li>
          </ul>
        </section>
      </template>
    </div>
  </TeacherLayout>
</template>

<style scoped>
.panel { border: 1px solid var(--d-line); border-radius: 18px; background: var(--d-panel); }
.name { display: block; margin-bottom: 6px; font-size: 14px; line-height: 1.7; color: var(--d-muted); }
.save-bar { border-radius: 0 0 17px 17px; }
</style>
