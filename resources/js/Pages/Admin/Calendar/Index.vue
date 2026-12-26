<script setup lang="ts">
import { computed, ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { ChevronLeft, ChevronRight, MapPin, Plus, Search, Trash2, Video, X } from 'lucide-vue-next'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { card, day, field, t, td, th, titleOf } from '@/Components/Attendance/attendance'
import { addDays, addMinutes, dayName, dayOf, nowParts, shortDate, week, weekTitle, weekday } from '@/Components/Calendar/dates'
import { useDialog } from '@/composables/useDialog'

interface Klass { id: number; type: string; title: string; course_id: number; course: string | null; course_kh: string | null; major_id: number | null; teacher: string | null; date: string; start: string; end: string; until: string | null; place: 'room' | 'online'; room: string | null; link: string | null; note: string | null; published: boolean; by_teacher: boolean }
interface Course { id: number; title: string; title_kh: string | null; major_id: number | null; major: string | null; teacher: string | null }
const props = defineProps<{ classes: Klass[]; courses: Course[]; termEnd: string | null }>()

const TYPES = ['live_class', 'exam', 'qa_session', 'office_hour'] as const
const typeName = (type: string) => ({ live_class: t('ម៉ោងរៀន', 'Class'), exam: t('ប្រឡង', 'Exam'), qa_session: t('សំណួរ និងចម្លើយ', 'Questions & answers'), office_hour: t('ម៉ោងជួបសាស្ត្រាចារ្យ', 'Office hour') })[type] ?? type
const bar: Record<string, string> = { live_class: '#3b82f6', exam: '#f43f5e', qa_session: '#14b8a6', office_hour: '#f59e0b' }
const courseName = (c: Klass) => titleOf({ title: c.course ?? c.title, title_kh: c.course_kh })
const placeName = (c: Klass) => (c.place === 'room' ? t(`បន្ទប់ ${c.room}`, `Room ${c.room}`) : t('អនឡាញ', 'Online'))
const solid = 'inline-flex h-10 cursor-pointer items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 text-sm font-medium text-white hover:bg-slate-700 disabled:opacity-50 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-200'
const outline = 'inline-flex h-10 cursor-pointer items-center justify-center gap-2 rounded-lg border border-slate-300 px-4 text-sm font-medium text-slate-800 hover:bg-slate-50 disabled:opacity-50 dark:border-slate-600 dark:text-slate-100 dark:hover:bg-slate-800'

// ---- What is shown
const today = nowParts().date
const at = ref(today)
const view = ref<'week' | 'list'>('week')
const find = ref('')
const major = ref(0)
const status = ref<'all' | 'draft' | 'published'>('all')
const majors = computed(() => [...new Map(props.courses.filter(c => c.major_id).map(c => [c.major_id, c.major])).entries()])
const shown = computed(() => {
  const words = find.value.trim().toLowerCase()
  return props.classes.filter(c => (!major.value || c.major_id === major.value) && (status.value === 'all' || c.published === (status.value === 'published'))
    && (!words || [c.title, c.course, c.course_kh, c.teacher, c.room].some(v => v?.toLowerCase().includes(words))))
})
const drafts = computed(() => shown.value.filter(c => !c.published))
const days = computed(() => week(at.value))
const onDay = (date: string) => shown.value.filter(c => (c.until ? c.date <= date && date <= c.until && weekday(c.date) === weekday(date) : c.date === date)).sort((a, b) => a.start.localeCompare(b.start))
const rooms = computed(() => [...new Set(props.classes.map(c => c.room).filter(Boolean))].sort())

// ---- Adding and changing
const isOpen = ref(false)
const editing = ref<Klass | null>(null)
const panel = ref<HTMLElement | null>(null)
const blank = { course_id: '' as number | '', type: 'live_class', title: '', date: today, start: '08:00', end: '09:30', weekly: true, until: '', place: 'room' as 'room' | 'online', room: '', link: '', note: '', publish: false }
const form = useForm({ ...blank })
const errors = computed(() => form.errors as Record<string, string>)
const close = () => { isOpen.value = false }
useDialog(isOpen, panel, close)
const lastDay = (date: string) => (props.termEnd && props.termEnd >= date ? props.termEnd : addDays(date, 7 * 15))
function open(value: typeof blank, klass: Klass | null) {
  form.clearErrors()
  Object.assign(form, value)
  editing.value = klass
  isOpen.value = true
}
const add = (date = days.value.includes(today) ? today : days.value[0]) => open({ ...blank, date, until: lastDay(date) }, null)
const change = (c: Klass) => open({ course_id: c.course_id, type: c.type, title: c.title === c.course || c.title === c.course_kh ? '' : c.title, date: c.date, start: c.start, end: c.end, weekly: !!c.until, until: c.until ?? lastDay(c.date), place: c.place, room: c.room ?? '', link: c.link ?? '', note: c.note ?? '', publish: false }, c)
const pickType = () => { if (!editing.value) form.weekly = form.type !== 'exam' }
const shiftEnd = () => { if (form.start && form.end <= form.start && form.start < '22:30') form.end = addMinutes(form.start, 90) }
const picked = computed(() => props.courses.find(c => c.id === form.course_id))
const save = (publish: boolean) => {
  const options = { preserveScroll: true, onSuccess: close }
  const ready = form.transform(({ weekly, ...data }) => ({ ...data, until: weekly ? data.until : null, publish }))
  if (editing.value) ready.put(`/admin/calendar/${editing.value.id}`, options)
  else ready.post('/admin/calendar', options)
}

const busy = ref(false)
const send = (ids: number[], publish: boolean) => router.post('/admin/calendar/publish', { ids, publish }, { preserveScroll: true, onStart: () => { busy.value = true }, onFinish: () => { busy.value = false }, onSuccess: close })
const remove = (c: Klass) => { if (window.confirm(t(`លុប «${courseName(c)}» ចេញពីកាលវិភាគ?${c.until ? ' គ្រប់សប្តាហ៍នឹងបាត់ទាំងអស់។' : ''}`, `Delete "${courseName(c)}" from the timetable?${c.until ? ' Every week of it goes.' : ''}`))) router.delete(`/admin/calendar/${c.id}`, { preserveScroll: true, onSuccess: close }) }
</script>

<template>
  <AdminLayout plain :title="t('កាលវិភាគ', 'Timetable')">
    <div class="space-y-5 pb-8 notranslate" translate="no">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-bold text-slate-900 md:text-2xl dark:text-white">{{ t('កាលវិភាគ', 'Timetable') }}</h1>
        <div class="flex flex-wrap gap-2">
          <button v-if="drafts.length" type="button" :class="outline" :disabled="busy" data-publish @click="send(drafts.map(c => c.id), true)">{{ t(`ផ្សាយព្រាង ${drafts.length} ទៅនិស្សិត`, `Publish ${drafts.length} ${drafts.length === 1 ? 'draft' : 'drafts'}`) }}</button>
          <button type="button" :class="solid" data-add @click="add()"><Plus class="size-4" aria-hidden="true" />{{ t('បន្ថែមម៉ោងរៀន', 'Add a class') }}</button>
        </div>
      </div>

      <div :class="[card, 'flex flex-wrap items-center gap-2.5 p-3']">
        <label class="relative min-w-[200px] flex-1"><span class="sr-only">{{ t('ស្វែងរក', 'Search') }}</span><Search class="absolute left-3 top-3 size-4 text-slate-500" aria-hidden="true" /><input v-model="find" type="search" :placeholder="t('វគ្គ សាស្ត្រាចារ្យ ឬបន្ទប់', 'Course, teacher or room')" :class="[field, '!pl-9']" /></label>
        <select v-model="major" :class="[field, '!w-auto max-w-full']" :aria-label="t('ជំនាញ', 'Major')"><option :value="0">{{ t('គ្រប់ជំនាញ', 'All majors') }}</option><option v-for="[id, name] in majors" :key="id!" :value="id">{{ name }}</option></select>
        <select v-model="status" :class="[field, '!w-auto']" :aria-label="t('ស្ថានភាព', 'Status')"><option value="all">{{ t('ទាំងអស់', 'All') }}</option><option value="draft">{{ t('ព្រាង', 'Drafts') }}</option><option value="published">{{ t('បានផ្សាយ', 'Published') }}</option></select>
        <div class="flex rounded-lg border border-slate-300 p-1 dark:border-slate-600" role="group" :aria-label="t('របៀបមើល', 'View')">
          <button v-for="v in (['week', 'list'] as const)" :key="v" type="button" :aria-pressed="view === v" class="h-8 cursor-pointer rounded-md px-3 text-sm" :class="view === v ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900' : 'text-slate-600 dark:text-slate-300'" @click="view = v">{{ v === 'week' ? t('សប្តាហ៍', 'Week') : t('បញ្ជី', 'List') }}</button>
        </div>
      </div>

      <!-- WEEK -->
      <section v-if="view === 'week'" :class="[card, 'overflow-hidden']">
        <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
          <h2 class="text-base font-semibold text-slate-900 dark:text-white" aria-live="polite">{{ weekTitle(at) }}</h2>
          <div class="flex items-center gap-2">
            <button type="button" :class="[outline, '!px-2.5']" :aria-label="t('សប្តាហ៍មុន', 'Previous week')" @click="at = addDays(at, -7)"><ChevronLeft class="size-5" aria-hidden="true" /></button>
            <button type="button" :class="outline" @click="at = today">{{ t('សប្តាហ៍នេះ', 'This week') }}</button>
            <button type="button" :class="[outline, '!px-2.5']" :aria-label="t('សប្តាហ៍បន្ទាប់', 'Next week')" @click="at = addDays(at, 7)"><ChevronRight class="size-5" aria-hidden="true" /></button>
          </div>
        </div>
        <div class="grid border-t border-slate-200 lg:grid-cols-7 lg:divide-x lg:divide-slate-200 dark:border-slate-700 dark:lg:divide-slate-700">
          <div v-for="date in days" :key="date" class="min-w-0 border-b border-slate-200 p-2 lg:min-h-[340px] lg:border-b-0 dark:border-slate-700" :data-day="date">
            <div class="flex items-center justify-between px-1 pb-2">
              <span class="flex min-w-0 items-center gap-2 text-sm text-slate-600 dark:text-slate-300"><span class="grid size-7 shrink-0 place-items-center rounded-full tabular-nums" :class="date === today ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900' : 'text-slate-900 dark:text-white'">{{ dayOf(date) }}</span><span class="truncate">{{ dayName(weekday(date), true) }}</span></span>
              <button type="button" class="grid size-8 shrink-0 cursor-pointer place-items-center rounded-md text-slate-500 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white" :aria-label="t(`បន្ថែមនៅ ${shortDate(date)}`, `Add on ${shortDate(date)}`)" @click="add(date)"><Plus class="size-4" aria-hidden="true" /></button>
            </div>
            <div class="space-y-2">
              <button v-for="c in onDay(date)" :key="c.id" type="button" class="block w-full cursor-pointer rounded-lg border border-l-4 border-slate-200 bg-slate-50 px-2.5 py-2 text-left hover:border-slate-400 dark:border-slate-700 dark:bg-slate-800/60" :class="!c.published && 'border-dashed !bg-transparent'" :style="{ borderLeftColor: bar[c.type] }" @click="change(c)">
                <span class="block text-xs tabular-nums text-slate-600 dark:text-slate-300">{{ c.start }} – {{ c.end }}</span>
                <span class="mt-0.5 text-sm font-medium leading-relaxed text-slate-900 line-clamp-2 dark:text-white">{{ courseName(c) }}</span>
                <span class="mt-0.5 flex items-center gap-1 text-xs leading-relaxed text-slate-600 dark:text-slate-300"><component :is="c.place === 'room' ? MapPin : Video" class="size-3 shrink-0" aria-hidden="true" /><span class="truncate">{{ placeName(c) }}</span></span>
                <span v-if="!c.published" class="mt-1 block text-xs font-medium text-amber-700 dark:text-amber-400">{{ t('ព្រាង', 'Draft') }}</span>
              </button>
            </div>
          </div>
        </div>
      </section>

      <!-- LIST -->
      <section v-else :class="[card, 'overflow-hidden']">
        <p v-if="!shown.length" class="p-8 text-center text-sm text-slate-600 dark:text-slate-300">{{ classes.length ? t('គ្មានអ្វីត្រូវនឹងការស្វែងរកទេ។', 'Nothing matches.') : t('មិនទាន់មានម៉ោងរៀនទេ។', 'No classes yet.') }}</p>
        <div v-else class="overflow-x-auto"><table class="w-full">
          <thead class="border-b border-slate-200 dark:border-slate-700"><tr><th v-for="h in [t('វគ្គសិក្សា', 'Course'), t('ថ្ងៃ', 'Day'), t('ម៉ោង', 'Time'), t('កន្លែង', 'Place'), t('សាស្ត្រាចារ្យ', 'Teacher'), t('ស្ថានភាព', 'Status')]" :key="h" scope="col" :class="th">{{ h }}</th></tr></thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
            <tr v-for="c in shown" :key="c.id">
              <td :class="td"><button type="button" class="cursor-pointer text-left font-medium hover:underline" @click="change(c)">{{ courseName(c) }}</button><span class="block text-xs text-slate-600 dark:text-slate-300">{{ typeName(c.type) }}</span></td>
              <td :class="[td, 'whitespace-nowrap']">{{ c.until ? t(`រៀងរាល់ថ្ងៃ${dayName(weekday(c.date))}`, `Every ${dayName(weekday(c.date))}`) : day(c.date) }}<span v-if="c.until" class="block text-xs text-slate-600 dark:text-slate-300">{{ day(c.date) }} – {{ day(c.until) }}</span></td>
              <td :class="[td, 'whitespace-nowrap tabular-nums']">{{ c.start }} – {{ c.end }}</td>
              <td :class="[td, 'whitespace-nowrap']">{{ placeName(c) }}</td>
              <td :class="td">{{ c.teacher || '—' }}</td>
              <td :class="[td, 'whitespace-nowrap font-medium', c.published ? 'text-emerald-700 dark:text-emerald-400' : 'text-amber-700 dark:text-amber-400']">{{ c.published ? t('បានផ្សាយ', 'Published') : t('ព្រាង', 'Draft') }}</td>
            </tr>
          </tbody>
        </table></div>
      </section>
    </div>

    <!-- One class -->
    <div v-if="isOpen" class="fixed inset-0 z-[80] flex items-end justify-center bg-black/50 sm:items-center sm:p-6 notranslate" translate="no" @mousedown.self="close">
      <form ref="panel" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="class-form" class="max-h-[92dvh] w-full space-y-4 overflow-y-auto rounded-t-2xl bg-white p-5 text-slate-900 outline-none sm:max-w-[600px] sm:rounded-2xl sm:p-6 dark:bg-slate-900 dark:text-slate-100" @submit.prevent="save(true)">
        <div class="flex items-center justify-between gap-3">
          <h2 id="class-form" class="text-lg font-semibold">{{ editing ? t('កែម៉ោងរៀន', 'Change this class') : t('បន្ថែមម៉ោងរៀន', 'Add a class') }}</h2>
          <button type="button" class="grid size-10 cursor-pointer place-items-center rounded-full hover:bg-slate-100 dark:hover:bg-slate-800" :aria-label="t('បិទ', 'Close')" @click="close"><X class="size-5" aria-hidden="true" /></button>
        </div>
        <p v-if="errors.clash" role="alert" class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm leading-relaxed text-rose-800 dark:border-rose-800 dark:bg-rose-950/50 dark:text-rose-200">{{ errors.clash }}</p>

        <div>
          <label for="f-course" class="lab">{{ t('វគ្គសិក្សា', 'Course') }}</label>
          <select id="f-course" v-model="form.course_id" required :class="field"><option value="" disabled>{{ t('ជ្រើសរើសវគ្គ', 'Choose a course') }}</option><option v-for="c in courses" :key="c.id" :value="c.id">{{ titleOf(c) }}</option></select>
          <p v-if="picked" class="mt-1 text-xs leading-relaxed text-slate-600 dark:text-slate-300">{{ picked.teacher ? t(`សាស្ត្រាចារ្យ៖ ${picked.teacher}`, `Teacher: ${picked.teacher}`) : t('វគ្គនេះមិនទាន់មានសាស្ត្រាចារ្យទេ', 'This course has no teacher yet') }}</p>
          <p v-if="errors.course_id" class="err">{{ errors.course_id }}</p>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
          <div><label for="f-type" class="lab">{{ t('ប្រភេទ', 'Type') }}</label><select id="f-type" v-model="form.type" :class="field" @change="pickType"><option v-for="x in TYPES" :key="x" :value="x">{{ typeName(x) }}</option></select></div>
          <div><label for="f-title" class="lab">{{ t('ចំណងជើង (មិនបាច់ក៏បាន)', 'Title (optional)') }}</label><input id="f-title" v-model="form.title" maxlength="150" :placeholder="t('ប្រើឈ្មោះវគ្គ', 'The course name is used')" :class="field" /><p v-if="errors.title" class="err">{{ errors.title }}</p></div>
        </div>
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
          <div class="col-span-2 sm:col-span-1"><label for="f-date" class="lab">{{ form.weekly ? t('ថ្ងៃដំបូង', 'First day') : t('ថ្ងៃ', 'Date') }}</label><input id="f-date" v-model="form.date" type="date" required :class="field" /><p v-if="errors.date" class="err">{{ errors.date }}</p></div>
          <div><label for="f-start" class="lab">{{ t('ចាប់ផ្តើម', 'Starts') }}</label><input id="f-start" v-model="form.start" type="time" required :class="field" @change="shiftEnd" /><p v-if="errors.start" class="err">{{ errors.start }}</p></div>
          <div><label for="f-end" class="lab">{{ t('បញ្ចប់', 'Ends') }}</label><input id="f-end" v-model="form.end" type="time" required :class="field" /><p v-if="errors.end" class="err">{{ errors.end }}</p></div>
        </div>
        <div class="flex flex-wrap items-end gap-4">
          <label class="flex h-10 cursor-pointer items-center gap-2.5 text-sm"><input v-model="form.weekly" type="checkbox" class="size-4 accent-slate-900 dark:accent-white" />{{ form.date ? t(`រៀងរាល់ថ្ងៃ${dayName(weekday(form.date))}`, `Every ${dayName(weekday(form.date))}`) : t('រៀងរាល់សប្តាហ៍', 'Every week') }}</label>
          <div v-if="form.weekly" class="min-w-[180px] flex-1"><label for="f-until" class="lab">{{ t('រហូតដល់', 'Until') }}</label><input id="f-until" v-model="form.until" type="date" required :min="form.date" :class="field" /></div>
        </div>
        <p v-if="errors.until" class="err !mt-1">{{ errors.until }}</p>
        <div class="grid gap-4 sm:grid-cols-2">
          <div><label for="f-place" class="lab">{{ t('កន្លែង', 'Place') }}</label><select id="f-place" v-model="form.place" :class="field"><option value="room">{{ t('ក្នុងបន្ទប់', 'In a room') }}</option><option value="online">{{ t('អនឡាញ', 'Online') }}</option></select></div>
          <div v-if="form.place === 'room'"><label for="f-room" class="lab">{{ t('បន្ទប់', 'Room') }}</label><input id="f-room" v-model="form.room" list="rooms" required maxlength="60" placeholder="A-203" autocomplete="off" :class="field" /><datalist id="rooms"><option v-for="r in rooms" :key="r!" :value="r!" /></datalist><p v-if="errors.room" class="err">{{ errors.room }}</p></div>
          <div v-else><label for="f-link" class="lab">{{ t('តំណចូលរៀន', 'Meeting link') }}</label><input id="f-link" v-model="form.link" type="url" placeholder="https://" :class="field" /><p v-if="errors.link" class="err">{{ errors.link }}</p></div>
        </div>
        <div><label for="f-note" class="lab">{{ t('កំណត់ចំណាំសម្រាប់និស្សិត (មិនបាច់ក៏បាន)', 'Note for students (optional)') }}</label><textarea id="f-note" v-model="form.note" rows="2" maxlength="1000" :class="[field, '!h-auto py-2 leading-relaxed']"></textarea></div>

        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 pt-4 dark:border-slate-700">
          <button v-if="editing" type="button" class="mr-auto inline-flex h-10 cursor-pointer items-center gap-2 rounded-lg px-2 text-sm font-medium text-rose-700 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/50" @click="remove(editing)"><Trash2 class="size-4" aria-hidden="true" />{{ t('លុប', 'Delete') }}</button>
          <button v-if="editing?.published" type="button" :class="outline" :disabled="busy || form.processing" @click="send([editing.id], false)">{{ t('ដកការផ្សាយ', 'Unpublish') }}</button>
          <button v-else type="button" :class="outline" :disabled="form.processing" data-draft @click="save(false)">{{ t('រក្សាទុកជាព្រាង', 'Save draft') }}</button>
          <button type="submit" :class="solid" :disabled="form.processing" data-save>{{ editing?.published ? t('រក្សាទុក', 'Save') : t('រក្សាទុក និងផ្សាយ', 'Save and publish') }}</button>
        </div>
      </form>
    </div>
  </AdminLayout>
</template>

<style scoped>
@reference "../../../../css/app.css";
.lab { @apply mb-1.5 block text-sm font-medium leading-relaxed text-slate-700 dark:text-slate-200; }
.err { @apply mt-1 text-sm leading-relaxed text-rose-700 dark:text-rose-400; }
</style>
