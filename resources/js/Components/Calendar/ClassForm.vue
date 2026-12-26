<script setup lang="ts">
import { computed, ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { Trash2, X } from 'lucide-vue-next'
import { field, titleOf } from '@/Components/Attendance/attendance'
import { addDays, addMinutes, dayName, nowParts, t, weekday } from '@/Components/Calendar/dates'
import { outline, solid, typeName, TYPES, type Course, type Klass } from '@/Components/Calendar/klass'
import { useDialog } from '@/composables/useDialog'

// Adding or changing a class, for administrators (with drafts) and for teachers.
const props = defineProps<{ base: string; courses: Course[]; rooms: string[]; termEnd: string | null; drafts?: boolean }>()
const emit = defineEmits<{ unpublish: [id: number] }>()
const today = nowParts().date
const courseName = (c: Klass) => titleOf({ title: c.course ?? c.title, title_kh: c.course_kh })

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
const add = (date: string) => open({ ...blank, date, until: lastDay(date) }, null)
const change = (c: Klass) => open({ course_id: c.course_id, type: c.type, title: c.title === c.course || c.title === c.course_kh ? '' : c.title, date: c.date, start: c.start, end: c.end, weekly: !!c.until, until: c.until ?? lastDay(c.date), place: c.place, room: c.room ?? '', link: c.link ?? '', note: c.note ?? '', publish: false }, c)
const pickType = () => { if (!editing.value) form.weekly = form.type !== 'exam' }
const shiftEnd = () => { if (form.start && form.end <= form.start && form.start < '22:30') form.end = addMinutes(form.start, 90) }
const picked = computed(() => props.courses.find(c => c.id === form.course_id))
const save = (publish: boolean) => {
  const options = { preserveScroll: true, onSuccess: close }
  const ready = form.transform(({ weekly, ...data }) => ({ ...data, until: weekly ? data.until : null, publish }))
  if (editing.value) ready.put(`${props.base}/${editing.value.id}`, options)
  else ready.post(props.base, options)
}
const remove = (c: Klass) => { if (window.confirm(t(`លុប «${courseName(c)}» ចេញពីកាលវិភាគ?${c.until ? ' គ្រប់សប្តាហ៍នឹងបាត់ទាំងអស់។' : ''}`, `Delete "${courseName(c)}" from the timetable?${c.until ? ' Every week of it goes.' : ''}`))) router.delete(`${props.base}/${c.id}`, { preserveScroll: true, onSuccess: close }) }
defineExpose({ add, change, close })
</script>

<template>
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
        <button v-if="drafts && editing?.published" type="button" :class="outline" :disabled="form.processing" @click="emit('unpublish', editing.id)">{{ t('ដកការផ្សាយ', 'Unpublish') }}</button>
        <button v-else-if="drafts" type="button" :class="outline" :disabled="form.processing" data-draft @click="save(false)">{{ t('រក្សាទុកជាព្រាង', 'Save draft') }}</button>
        <button type="submit" :class="solid" :disabled="form.processing" data-save>{{ editing?.published || !drafts ? t('រក្សាទុក', 'Save') : t('រក្សាទុក និងផ្សាយ', 'Save and publish') }}</button>
      </div>
    </form>
  </div>
</template>

<style scoped>
@reference "../../../css/app.css";
.lab { @apply mb-1.5 block text-sm font-medium leading-relaxed text-slate-700 dark:text-slate-200; }
.err { @apply mt-1 text-sm leading-relaxed text-rose-700 dark:text-rose-400; }
</style>
