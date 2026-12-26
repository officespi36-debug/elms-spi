<script setup lang="ts">
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { ChevronLeft, ChevronRight, MapPin, Plus, Search, Video } from 'lucide-vue-next'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { card, day, field, t, td, th, titleOf } from '@/Components/Attendance/attendance'
import { addDays, dayName, dayOf, nowParts, shortDate, week, weekTitle, weekday } from '@/Components/Calendar/dates'
import ClassForm from '@/Components/Calendar/ClassForm.vue'
import { outline, solid, typeName, type Course, type Klass } from '@/Components/Calendar/klass'

const props = defineProps<{ classes: Klass[]; courses: Course[]; termEnd: string | null }>()

const bar: Record<string, string> = { live_class: '#3b82f6', exam: '#f43f5e', qa_session: '#14b8a6', office_hour: '#f59e0b' }
const courseName = (c: Klass) => titleOf({ title: c.course ?? c.title, title_kh: c.course_kh })
const placeName = (c: Klass) => (c.place === 'room' ? t(`បន្ទប់ ${c.room}`, `Room ${c.room}`) : t('អនឡាញ', 'Online'))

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
const rooms = computed(() => [...new Set(props.classes.map(c => c.room ?? '').filter(Boolean))].sort())

// ---- Adding and changing
const editor = ref<InstanceType<typeof ClassForm> | null>(null)
const add = (date = days.value.includes(today) ? today : days.value[0]) => editor.value?.add(date)
const change = (c: Klass) => editor.value?.change(c)

const busy = ref(false)
const send = (ids: number[], publish: boolean) => router.post('/admin/calendar/publish', { ids, publish }, { preserveScroll: true, onStart: () => { busy.value = true }, onFinish: () => { busy.value = false }, onSuccess: () => editor.value?.close() })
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

    <ClassForm ref="editor" base="/admin/calendar" :courses="courses" :rooms="rooms" :term-end="termEnd" drafts @unpublish="send([$event], false)" />
  </AdminLayout>
</template>
