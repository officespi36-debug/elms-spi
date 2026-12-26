<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { Check, ChevronDown, ChevronRight, ClipboardList, Lock, RotateCcw, Search } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import DotNumber from '@/Components/Student/DotNumber.vue'
import { toInputParts } from '@/composables/cambodiaTime'
import { useAssignmentWords, type AssignmentBase } from '@/Components/Student/Assignments/assignment'

interface Row extends AssignmentBase { score: number | null; feedback: string | null }
type Tab = 'todo' | 'submitted' | 'returned' | 'graded'

const props = defineProps<{ assignments: Row[] }>()
const { km, t, when, isPast, left, isPressing, courseName, teacherName, score } = useAssignmentWords()

const tabOf = (row: Row): Tab => (row.state === 'draft' ? 'todo' : row.state)
const time = (iso: string | null) => (iso ? new Date(iso).getTime() : Infinity)
const byTab = computed(() => {
  const groups: Record<Tab, Row[]> = { todo: [], submitted: [], returned: [], graded: [] }
  props.assignments.forEach(row => groups[tabOf(row)].push(row))
  // Still to do: what can be handed in soonest first; closed work goes to the end. The rest: newest first.
  groups.todo.sort((a, b) => Number(a.closed) - Number(b.closed) || time(a.due_at) - time(b.due_at))
  groups.returned.sort((a, b) => time(a.due_at) - time(b.due_at))
  groups.submitted.sort((a, b) => time(b.submitted_at) - time(a.submitted_at))
  groups.graded.sort((a, b) => time(b.submitted_at) - time(a.submitted_at))
  return groups
})
const tabs = computed(() => [
  { key: 'todo' as Tab, label: t('ត្រូវធ្វើ', 'To do') },
  { key: 'submitted' as Tab, label: t('បានប្រគល់', 'Submitted') },
  { key: 'returned' as Tab, label: t('ត្រូវកែ', 'Returned') },
  { key: 'graded' as Tab, label: t('មានពិន្ទុ', 'Graded') },
])

const asked = typeof window === 'undefined' ? null : new URLSearchParams(window.location.search).get('tab') as Tab | null
const tab = ref<Tab>(asked && asked in byTab.value ? asked : (['todo', 'returned', 'submitted', 'graded'] as Tab[]).find(key => byTab.value[key].length) ?? 'todo')
const choose = (key: Tab) => {
  tab.value = key
  router.replace({ url: `/student/assignments?tab=${key}`, preserveState: true, preserveScroll: true })
}
const moveTab = (event: KeyboardEvent, step: number) => {
  const next = tabs.value[(tabs.value.findIndex(row => row.key === tab.value) + step + tabs.value.length) % tabs.value.length]
  choose(next.key)
  ;(event.currentTarget as HTMLElement).querySelector<HTMLElement>(`[data-tab="${next.key}"]`)?.focus()
}

const search = ref('')
const course = ref<number | ''>('')
const courses = computed(() => [...new Map(props.assignments.map(row => [row.course_id, row])).values()])
const shown = computed(() => {
  const words = search.value.trim().toLowerCase()
  return byTab.value[tab.value].filter(row => (course.value === '' || row.course_id === course.value)
    && (!words || `${row.title} ${row.course} ${row.course_km}`.toLowerCase().includes(words)))
})
const clear = () => { search.value = ''; course.value = '' }

const next = computed(() => byTab.value.todo.find(row => row.due_at && !row.closed && !isPast(row.due_at)) ?? null)
const open = computed(() => byTab.value.todo.filter(row => !row.closed).length + byTab.value.returned.length)
const day = (iso: string) => Number(toInputParts(iso).date.slice(8))
const month = (iso: string) => when(iso, false).split(' ')[1]

const note = (row: Row) => {
  if (row.state === 'submitted') return t(`ប្រគល់នៅ ${when(row.submitted_at)}`, `Handed in ${when(row.submitted_at)}`)
  if (row.state === 'graded') return t(`ប្រគល់នៅ ${when(row.submitted_at, false)}`, `Handed in ${when(row.submitted_at, false)}`)
  if (row.state === 'returned') return t('គ្រូសុំឲ្យកែ ហើយផ្ញើម្ដងទៀត', 'Your teacher asked for changes')
  if (row.closed) return t(`បិទទទួលនៅ ${when(row.due_at)}`, `Closed ${when(row.due_at)}`)
  return row.due_at ? t(`ផុតកំណត់ ${when(row.due_at)}`, `Due ${when(row.due_at)}`) : when(null)
}
const action = (row: Row) => ({
  todo: row.closed ? t('មើល', 'View') : t('ចាប់ផ្ដើម', 'Start'),
  draft: row.closed ? t('មើល', 'View') : t('បន្តធ្វើ', 'Continue'),
  submitted: t('មើល', 'View'),
  returned: t('កែ', 'Revise'),
  graded: t('មើលពិន្ទុ', 'See result'),
}[row.state])
const strong = (row: Row) => row.can_submit && row.state !== 'submitted'
const empty = computed(() => ({
  todo: [t('គ្មានកិច្ចការត្រូវធ្វើទេ', 'Nothing to do'), t('កិច្ចការថ្មីពីគ្រូនឹងបង្ហាញនៅទីនេះ។', 'New work from your teachers appears here.')],
  submitted: [t('គ្មានកិច្ចការកំពុងរង់ចាំគ្រូទេ', 'Nothing is waiting for a teacher'), t('កិច្ចការដែលអ្នកប្រគល់ នឹងនៅទីនេះរហូតដល់គ្រូពិនិត្យ។', 'Work you hand in stays here until your teacher reviews it.')],
  returned: [t('គ្មានកិច្ចការត្រូវកែទេ', 'Nothing to revise'), t('បើគ្រូសុំឲ្យកែ កិច្ចការនោះនឹងមកទីនេះ។', 'Work your teacher sends back appears here.')],
  graded: [t('មិនទាន់មានពិន្ទុទេ', 'No grades yet'), t('ពិន្ទុ និងមតិយោបល់របស់គ្រូនឹងបង្ហាញនៅទីនេះ។', 'Scores and comments from your teachers appear here.')],
}[tab.value]))
</script>

<template>
  <StudentLayout :title="t('កិច្ចការសិក្សា', 'Assignments')">
    <div class="mx-auto max-w-6xl space-y-6 pb-10 text-(color:--d-ink)" data-assignment-list>
      <header>
        <h1 class="text-2xl font-normal leading-normal sm:text-3xl">{{ t('កិច្ចការសិក្សា', 'Assignments') }}</h1>
        <p class="mt-1 text-sm text-(color:--d-muted)">{{ open ? t(`អ្នកមាន ${open} កិច្ចការត្រូវប្រគល់`, `You have ${open} to hand in`) : t('អ្នកបានប្រគល់កិច្ចការទាំងអស់ហើយ', 'Everything is handed in') }}</p>
      </header>

      <Link v-if="next" :href="`/student/assignments/${next.id}`" data-next class="dash-glow group grid overflow-hidden rounded-[18px] sm:grid-cols-[13rem_minmax(0,1fr)_auto] sm:items-center">
        <span class="hidden h-full place-items-center border-r border-(--d-line) p-4 sm:grid">
          <DotNumber :value="day(next.due_at!)" class="w-40" />
          <span class="text-[13px] text-(color:--d-muted)">{{ month(next.due_at!) }}</span>
        </span>
        <span class="block min-w-0 p-5 sm:p-6">
          <span class="block text-sm" :class="isPressing(next.due_at) ? 'text-(color:--d-accent)' : 'text-(color:--d-muted)'">{{ t('ត្រូវប្រគល់មុនគេ', 'Due first') }} · {{ left(next.due_at) }}</span>
          <span class="mt-1.5 block text-xl font-normal leading-relaxed">{{ next.title }}</span>
          <span class="mt-1 block text-sm leading-relaxed text-(color:--d-muted)">{{ courseName(next) }} · {{ when(next.due_at) }}</span>
        </span>
        <span class="px-5 pb-5 sm:p-6"><span class="dash-solid h-11 px-6 text-sm">{{ action(next) }}<ChevronRight class="h-4 w-4" aria-hidden="true" /></span></span>
      </Link>

      <section class="rounded-[18px] border border-(--d-line) bg-(--d-panel)">
        <div role="tablist" :aria-label="t('ស្ថានភាពកិច្ចការ', 'Assignment status')" class="grid grid-cols-4 border-b border-(--d-line) sm:flex sm:px-3" @keydown.right.prevent="moveTab($event, 1)" @keydown.left.prevent="moveTab($event, -1)">
          <button
            v-for="row in tabs" :id="`tab-${row.key}`" :key="row.key" type="button" role="tab" :data-tab="row.key" :aria-selected="tab === row.key" aria-controls="assignment-panel" :tabindex="tab === row.key ? 0 : -1"
            class="-mb-px flex min-h-14 flex-col items-center justify-center gap-0.5 border-b-2 px-1 py-2 text-[13px] transition-colors sm:flex-row sm:gap-2 sm:px-4 sm:text-sm"
            :class="tab === row.key ? 'border-(--d-accent) text-(color:--d-ink)' : 'border-transparent text-(color:--d-muted) hover:text-(color:--d-ink)'"
            @click="choose(row.key)"
          ><span>{{ row.label }}</span><span class="tabular-nums" :class="row.key === 'returned' && byTab.returned.length ? 'text-(color:--d-accent)' : ''">{{ byTab[row.key].length }}</span></button>
        </div>

        <div v-if="assignments.length" class="flex flex-wrap gap-2 px-4 pt-4 sm:px-6" role="search">
          <label class="relative min-w-48 flex-1">
            <span class="sr-only">{{ t('ស្វែងរកកិច្ចការ', 'Search assignments') }}</span>
            <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" />
            <input v-model="search" type="search" :placeholder="t('ស្វែងរកកិច្ចការ ឬវគ្គ', 'Search an assignment or course')" class="h-11 w-full rounded-[10px] border border-(--d-line-strong) bg-transparent pl-9 pr-3 text-sm placeholder:text-(color:--d-muted)" />
          </label>
          <label v-if="courses.length > 1" class="relative max-sm:w-full">
            <span class="sr-only">{{ t('វគ្គសិក្សា', 'Course') }}</span>
            <select v-model="course" class="h-11 w-full appearance-none truncate rounded-[10px] border border-(--d-line-strong) bg-(--d-panel) pl-3 pr-9 text-sm sm:max-w-64">
              <option value="">{{ t('វគ្គទាំងអស់', 'All courses') }}</option>
              <option v-for="row in courses" :key="row.course_id" :value="row.course_id">{{ courseName(row) }}</option>
            </select>
            <ChevronDown class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" />
          </label>
        </div>

        <div id="assignment-panel" role="tabpanel" :aria-labelledby="`tab-${tab}`" class="px-4 py-2 sm:px-6">
          <ul v-if="shown.length" class="divide-y divide-(--d-line)">
            <li v-for="row in shown" :key="row.id">
              <Link :href="`/student/assignments/${row.id}`" :data-assignment="row.id" class="group flex items-start gap-4 py-5 sm:items-center">
                <span class="dash-tile h-14 w-14 rounded-xl text-center">
                  <span v-if="row.state === 'graded'" class="text-lg font-light tabular-nums" :class="(row.score ?? 0) >= 50 ? 'text-(color:--d-done)' : 'text-(color:--d-accent)'">{{ score(row.score) }}</span>
                  <Check v-else-if="row.state === 'submitted'" class="h-5 w-5 text-(color:--d-done)" aria-hidden="true" />
                  <RotateCcw v-else-if="row.state === 'returned'" class="h-5 w-5 text-(color:--d-accent)" aria-hidden="true" />
                  <Lock v-else-if="row.closed" class="h-5 w-5 text-(color:--d-muted)" aria-hidden="true" />
                  <span v-else-if="row.due_at" class="leading-tight"><span class="block text-lg font-light tabular-nums">{{ day(row.due_at) }}</span><span class="block text-[11px] text-(color:--d-muted)">{{ month(row.due_at) }}</span></span>
                  <ClipboardList v-else class="h-5 w-5 text-(color:--d-muted)" aria-hidden="true" />
                </span>
                <span class="min-w-0 flex-1">
                  <span class="block text-base leading-relaxed group-hover:text-(color:--d-accent)">{{ row.title }}</span>
                  <span class="block text-[13px] leading-relaxed text-(color:--d-muted)">{{ courseName(row) }}<template v-if="teacherName(row)"> · {{ teacherName(row) }}</template></span>
                  <span class="block text-[13px] leading-relaxed text-(color:--d-muted)">
                    {{ note(row) }}
                    <span v-if="(row.state === 'todo' || row.state === 'draft') && row.due_at && !row.closed" :class="isPressing(row.due_at) && 'text-(color:--d-accent)'"> · {{ left(row.due_at) }}</span>
                    <span v-if="row.state === 'draft'"> · {{ t('មានសេចក្ដីព្រាង', 'Draft saved') }}</span>
                    <span v-if="row.late && row.state !== 'returned'"> · {{ t('យឺត', 'Late') }}</span>
                  </span>
                  <span v-if="row.feedback" class="mt-2 block border-l-2 border-(--d-line-strong) pl-3 text-sm leading-relaxed line-clamp-2">{{ row.feedback }}</span>
                  <span class="mt-3 h-10 px-4 text-[13px] sm:hidden!" :class="strong(row) ? 'dash-solid' : 'dash-outline'">{{ action(row) }}</span>
                </span>
                <span class="hidden! h-10 shrink-0 px-4 text-[13px] sm:inline-flex!" :class="strong(row) ? 'dash-solid' : 'dash-outline'">{{ action(row) }}</span>
              </Link>
            </li>
          </ul>
          <div v-else class="flex flex-col items-center gap-2 px-4 py-14 text-center">
            <template v-if="byTab[tab].length">
              <p class="text-sm text-(color:--d-muted)">{{ t('គ្មានកិច្ចការត្រូវនឹងការស្វែងរកនេះទេ', 'No assignment matches this search') }}</p>
              <button type="button" class="dash-outline mt-2 h-10 px-4 text-[13px]" @click="clear">{{ t('សម្អាតតម្រង', 'Clear filters') }}</button>
            </template>
            <template v-else>
              <span class="dash-tile mb-2 h-14 w-14 rounded-2xl"><ClipboardList class="h-6 w-6 text-(color:--d-muted)" aria-hidden="true" /></span>
              <h2 class="text-lg">{{ empty[0] }}</h2>
              <p class="max-w-md text-sm leading-relaxed text-(color:--d-muted)">{{ empty[1] }}</p>
              <Link v-if="!assignments.length" href="/student/my-courses/enrolled" class="dash-outline mt-3 h-10 px-5 text-sm">{{ t('ទៅវគ្គរបស់ខ្ញុំ', 'Go to my courses') }}</Link>
            </template>
          </div>
        </div>
      </section>
    </div>
  </StudentLayout>
</template>
