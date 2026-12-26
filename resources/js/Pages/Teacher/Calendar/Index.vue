<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { Link, router, useForm, usePage } from '@inertiajs/vue3'
import { ArrowRight, BellRing, CalendarCheck2, Download, Pencil, Plus } from 'lucide-vue-next'
import TeacherLayout from '@/Layouts/TeacherLayout.vue'
import ClassForm from '@/Components/Calendar/ClassForm.vue'
import { field } from '@/Components/Attendance/attendance'
import { longDate, nowParts, t } from '@/Components/Calendar/dates'
import type { Course } from '@/Components/Calendar/klass'
import CalendarView from '@/Components/Student/Calendar/CalendarView.vue'
import EntryDetail from '@/Components/Student/Calendar/EntryDetail.vue'
import type { CalendarItem, Entry } from '@/Components/Student/Calendar/types'
import { formatMoment } from '@/composables/cambodiaTime'
import { i18n } from '@/Services/i18n'

interface Missing { students: number; missing: { id: number; name: string; name_kh: string | null; code: string | null }[]; reminded_at: string | null; may_remind: boolean }
const props = defineProps<{ items: CalendarItem[]; courses: Course[]; termEnd: string | null }>()
const page = usePage()

const today = nowParts().date
const opened = ref<Entry | null>(null)
const editor = ref<InstanceType<typeof ClassForm> | null>(null)
const rooms = computed(() => [...new Set(props.items.map(item => item.room ?? '').filter(Boolean))].sort())
const exportAll = computed(() => `/teacher/calendar/export?lang=${i18n.locale.value}`)
onMounted(() => { if (new URLSearchParams(page.url.split('?')[1] ?? '').has('add') && props.courses.length) editor.value?.add(today) })
const edit = (entry: Entry) => { const klass = entry.item.edit; opened.value = null; if (klass) editor.value?.change(klass) }

// ---- Work that is due: who has not handed in, another date, a reminder
const missing = ref<Missing | null>(null)
const failed = ref(false)
const allNames = ref(false)
const due = useForm({ due_date: '', due_time: '' })
const moving = ref(false)
async function readMissing(id: number) {
  missing.value = null
  failed.value = false
  try {
    const answer = await fetch(`/teacher/calendar/deadline/${id}/students`, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
    if (!answer.ok) throw new Error(String(answer.status))
    const data = await answer.json()
    // Another date may have been opened in the meantime.
    if (opened.value?.item.deadline_id === id) missing.value = data
  } catch {
    if (opened.value?.item.deadline_id === id) failed.value = true
  }
}
watch(opened, entry => {
  moving.value = false
  allNames.value = false
  due.clearErrors()
  if (!entry?.item.deadline_id) return
  due.due_date = entry.date
  due.due_time = entry.time
  if (!entry.item.loose) readMissing(entry.item.deadline_id)
})
const move = () => { const id = opened.value?.item.deadline_id; if (id) due.put(`/teacher/calendar/deadline/${id}`, { preserveScroll: true, onSuccess: () => { opened.value = null } }) }
const reminding = ref(false)
const remind = () => {
  const id = opened.value?.item.deadline_id
  if (id) router.post(`/teacher/calendar/deadline/${id}/remind`, {}, { preserveScroll: true, onStart: () => { reminding.value = true }, onFinish: () => { reminding.value = false }, onSuccess: () => readMissing(id) })
}
const removeDate = (entry: Entry) => { if (window.confirm(t(`លុប «${entry.item.title}»?`, `Delete "${entry.item.title}"?`))) router.delete(`/teacher/calendar/deadline/${entry.item.deadline_id}`, { preserveScroll: true, onSuccess: () => { opened.value = null } }) }
const names = computed(() => (allNames.value ? missing.value?.missing : missing.value?.missing.slice(0, 6)) ?? [])
const nameOf = (s: Missing['missing'][number]) => t(s.name_kh || s.name, s.name)
</script>

<template>
  <TeacherLayout :title="t('ប្រតិទិនបង្រៀន', 'Teaching calendar')">
    <div class="calendar-shell mx-auto w-full max-w-[1440px] min-w-0 pb-8 notranslate" translate="no">
      <header class="flex flex-wrap items-center justify-between gap-5 pb-7">
        <div class="flex min-w-0 items-center gap-4">
          <img :src="'/images/glyphs/calendar.svg'" alt="" width="52" height="52" class="size-11 shrink-0 sm:size-[52px]" />
          <div class="min-w-0">
            <h1 class="text-2xl font-semibold leading-[1.5] text-(color:--d-ink) sm:text-[28px]">{{ t('ប្រតិទិនបង្រៀន', 'Teaching calendar') }}</h1>
            <p class="text-[15px] leading-relaxed text-(color:--d-muted)">{{ longDate(today) }}</p>
          </div>
        </div>
        <div class="flex flex-wrap gap-2.5">
          <a v-if="items.length" :href="exportAll" download class="dash-outline h-11 px-5 text-sm"><Download class="size-4" aria-hidden="true" />{{ t('ទាញយក', 'Export') }}</a>
          <button v-if="courses.length" type="button" class="dash-solid h-11 cursor-pointer px-5 text-sm" data-add @click="editor?.add(today)"><Plus class="size-4" aria-hidden="true" />{{ t('បន្ថែមម៉ោងបង្រៀន', 'Add a class') }}</button>
        </div>
      </header>

      <CalendarView
        :items="items"
        :empty-note="t('ម៉ោងពីកាលវិភាគសាលា និងម៉ោងដែលអ្នកបន្ថែម នឹងបង្ហាញនៅទីនេះ។', 'Classes from the school timetable, and those you add, appear here.')"
        :ahead-note="t('មិនទាន់មានអ្វីខាងមុខទេ។', 'Nothing coming up.')"
        @open="opened = $event"
      />

      <EntryDetail :entry="opened" export-url="/teacher/calendar/export" @close="opened = null">
        <template #default="{ entry }">
          <p v-if="entry.item.key.startsWith('class-') && !entry.item.edit" class="mt-5 text-sm leading-relaxed text-(color:--d-muted)">{{ t('ម៉ោងនេះមកពីកាលវិភាគសាលា។ រដ្ឋបាលជាអ្នកកែ។', 'From the school timetable. The administration changes it.') }}</p>

          <section v-if="entry.item.deadline_id && !entry.item.loose" class="mt-6 border-t border-(--d-line) pt-5" aria-live="polite" data-missing>
            <p v-if="failed" class="text-[15px] leading-relaxed">{{ t('អានបញ្ជីមិនបាន។', 'The list could not be read.') }} <button type="button" class="cursor-pointer underline" @click="readMissing(entry.item.deadline_id!)">{{ t('ព្យាយាមម្តងទៀត', 'Try again') }}</button></p>
            <div v-else-if="!missing" class="space-y-2.5" aria-hidden="true"><span class="block h-4 w-1/2 rounded bg-(--d-raised)"></span><span class="block h-2 rounded-full bg-(--d-raised)"></span></div>
            <template v-else>
              <p class="flex items-baseline justify-between gap-3 text-[15px] leading-relaxed"><span>{{ t('បានប្រគល់', 'Handed in') }}</span><span class="tabular-nums"><b class="text-lg font-semibold">{{ missing.students - missing.missing.length }}</b> / {{ missing.students }}</span></p>
              <span class="mt-1.5 block h-2 overflow-hidden rounded-full bg-(--d-raised)" aria-hidden="true"><span class="block h-full rounded-full bg-(--d-done)" :style="{ width: `${missing.students ? ((missing.students - missing.missing.length) / missing.students) * 100 : 0}%` }"></span></span>
              <p v-if="!missing.students" class="mt-3 text-sm leading-relaxed text-(color:--d-muted)">{{ t('វគ្គនេះមិនទាន់មាននិស្សិតទេ។', 'This course has no students yet.') }}</p>
              <template v-else-if="missing.missing.length">
                <h3 class="mt-5 text-sm leading-relaxed text-(color:--d-muted)">{{ t(`មិនទាន់ប្រគល់ ${missing.missing.length} នាក់`, `${missing.missing.length} not handed in`) }}</h3>
                <ul class="mt-1 divide-y divide-(--d-line)">
                  <li v-for="s in names" :key="s.id" class="flex items-center justify-between gap-3 py-2 text-[15px] leading-relaxed"><span class="min-w-0 truncate">{{ nameOf(s) }}</span><span class="shrink-0 text-[13px] tabular-nums text-(color:--d-muted)">{{ s.code }}</span></li>
                </ul>
                <button v-if="names.length < missing.missing.length" type="button" class="mt-1 cursor-pointer text-sm leading-loose text-(color:--d-accent) hover:underline" @click="allNames = true">{{ t(`មើលទាំងអស់ ${missing.missing.length} នាក់`, `Show all ${missing.missing.length}`) }}</button>
                <button type="button" class="dash-outline mt-3 h-11 w-full cursor-pointer text-sm" :disabled="!missing.may_remind || reminding" data-remind @click="remind"><BellRing class="size-4" aria-hidden="true" />{{ t('រំលឹកអ្នកមិនទាន់ប្រគល់', 'Remind them') }}</button>
                <p v-if="missing.reminded_at" class="mt-2 text-[13px] leading-relaxed text-(color:--d-muted)">{{ t('បានរំលឹកចុងក្រោយ៖', 'Last reminded:') }} {{ formatMoment(missing.reminded_at, i18n.locale.value === 'km') }}{{ missing.may_remind ? '' : t('។ អាចរំលឹកម្តងទៀតក្រោយ 12 ម៉ោង។', '. You can remind again after 12 hours.') }}</p>
              </template>
            </template>
          </section>

          <form v-if="moving" class="mt-6 border-t border-(--d-line) pt-5" @submit.prevent="move">
            <div class="grid grid-cols-2 gap-3">
              <div><label for="due-date" class="mb-1.5 block text-sm leading-relaxed">{{ t('ថ្ងៃផុតកំណត់ថ្មី', 'New due date') }}</label><input id="due-date" v-model="due.due_date" type="date" required :class="field" /></div>
              <div><label for="due-time" class="mb-1.5 block text-sm leading-relaxed">{{ t('ម៉ោង', 'Time') }}</label><input id="due-time" v-model="due.due_time" type="time" required :class="field" /></div>
            </div>
            <p v-if="due.errors.due_date || due.errors.due_time" class="mt-2 text-sm leading-relaxed text-[#c22744] dark:text-[#ff8b9c]" role="alert">{{ due.errors.due_date || due.errors.due_time }}</p>
            <div class="mt-3 flex gap-2.5"><button type="submit" class="dash-solid h-11 flex-1 cursor-pointer text-sm" :disabled="due.processing">{{ t('រក្សាទុកថ្ងៃថ្មី', 'Save the date') }}</button><button type="button" class="dash-outline h-11 cursor-pointer px-5 text-sm" @click="moving = false">{{ t('បោះបង់', 'Cancel') }}</button></div>
          </form>
          <button v-if="entry.item.loose" type="button" class="mt-5 cursor-pointer text-sm leading-loose text-[#c22744] hover:underline dark:text-[#ff8b9c]" @click="removeDate(entry)">{{ t('លុបថ្ងៃនេះ', 'Delete this date') }}</button>
        </template>
        <template #actions="{ entry }">
          <button v-if="entry.item.edit" type="button" class="dash-solid h-12 shrink-0 cursor-pointer px-4 text-sm sm:flex-1" data-edit @click="edit(entry)"><Pencil class="size-4" aria-hidden="true" />{{ t('កែម៉ោងនេះ', 'Change it') }}</button>
          <Link v-else-if="entry.item.key.startsWith('class-') && entry.item.course_id" :href="`/teacher/attendance?course=${entry.item.course_id}&date=${entry.date}`" class="dash-solid h-12 shrink-0 px-4 text-sm sm:flex-1"><CalendarCheck2 class="size-4" aria-hidden="true" />{{ t('កត់វត្តមាន', 'Attendance') }}</Link>
          <Link v-if="entry.item.href" :href="entry.item.href" class="dash-solid h-12 shrink-0 px-4 text-sm sm:flex-1">{{ entry.item.kind === 'quiz' ? t('មើលកម្រងសំណួរ', 'Open quizzes') : t('ពិនិត្យកិច្ចការ', 'Mark the work') }}<ArrowRight class="size-4" aria-hidden="true" /></Link>
          <button v-if="entry.item.deadline_id && !moving" type="button" class="dash-outline h-12 shrink-0 cursor-pointer px-4 text-sm sm:flex-1" data-move @click="moving = true"><Pencil class="size-4" aria-hidden="true" />{{ t('ប្តូរថ្ងៃ', 'Change date') }}</button>
        </template>
      </EntryDetail>
    </div>
    <ClassForm ref="editor" base="/teacher/calendar/schedule" :courses="courses" :rooms="rooms" :term-end="termEnd" />
  </TeacherLayout>
</template>
