<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { Check, ChevronDown, ChevronRight, Clock3, Lock, RotateCcw, Search } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import CourseMark from '@/Components/Student/CourseMark.vue'
import LineTabs from '@/Components/Student/LineTabs.vue'
import PageEmpty from '@/Components/Student/PageEmpty.vue'
import PersonAvatar from '@/Components/Common/PersonAvatar.vue'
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
  { key: 'todo' as Tab, label: t('ត្រូវធ្វើ', 'To do'), count: byTab.value.todo.length },
  { key: 'submitted' as Tab, label: t('បានប្រគល់', 'Submitted'), count: byTab.value.submitted.length },
  { key: 'returned' as Tab, label: t('ត្រូវកែ', 'Returned'), count: byTab.value.returned.length, alert: byTab.value.returned.length > 0 },
  { key: 'graded' as Tab, label: t('មានពិន្ទុ', 'Graded'), count: byTab.value.graded.length },
])

const asked = typeof window === 'undefined' ? null : new URLSearchParams(window.location.search).get('tab') as Tab | null
const tab = ref<Tab>(asked && asked in byTab.value ? asked : (['todo', 'returned', 'submitted', 'graded'] as Tab[]).find(key => byTab.value[key].length) ?? 'todo')
const choose = (key: Tab) => {
  tab.value = key
  router.replace({ url: `/student/assignments?tab=${key}`, preserveState: true, preserveScroll: true })
}
const search = ref('')
const course = ref<number | ''>('')
const courses = computed(() => [...new Map(props.assignments.map(row => [row.course_id, row])).values()])
const shown = computed(() => {
  const words = search.value.trim().toLowerCase()
  return byTab.value[tab.value].filter(row => (course.value === '' || row.course_id === course.value)
    && (!words || `${row.title} ${row.course} ${row.course_km}`.toLowerCase().includes(words)))
})
// What is still to do, by how pressing it is. The other tabs are one list.
const groups = computed(() => {
  if (tab.value !== 'todo') return [{ key: 'all', title: '', rows: shown.value }]
  const late = shown.value.filter(row => !row.closed && isPast(row.due_at))
  return [
    { key: 'late', title: t('ហួសកំណត់ តែនៅប្រគល់បាន', 'Past due, can still be handed in'), rows: late },
    // The one due first already stands above the list.
    { key: 'open', title: t('ត្រូវធ្វើបន្ទាប់', 'Coming up'), rows: shown.value.filter(row => !row.closed && !late.includes(row) && (filtering.value || row.id !== next.value?.id)) },
    { key: 'closed', title: t('បិទទទួលហើយ', 'Closed'), rows: shown.value.filter(row => row.closed) },
  ].filter(group => group.rows.length)
})
const filtering = computed(() => search.value.trim() !== '' || course.value !== '')
const clear = () => { search.value = ''; course.value = '' }

const next = computed(() => byTab.value.todo.find(row => row.due_at && !row.closed && !isPast(row.due_at)) ?? null)
const open = computed(() => byTab.value.todo.filter(row => !row.closed).length + byTab.value.returned.length)
const summary = computed(() => {
  if (open.value) return t(`អ្នកមាន ${open.value} កិច្ចការត្រូវប្រគល់`, `You have ${open.value} to hand in`)
  if (!props.assignments.length) return t('មិនទាន់មានកិច្ចការក្នុងវគ្គរបស់អ្នកទេ', 'Your courses have no assignments yet')
  // Closed work that was never handed in is not "everything handed in".
  return byTab.value.todo.length ? t('គ្មានកិច្ចការដែលអាចប្រគល់បានឥឡូវនេះទេ', 'Nothing can be handed in right now') : t('អ្នកបានប្រគល់កិច្ចការទាំងអស់ហើយ', 'Everything is handed in')
})
// How an assignment goes, open until the student has handed in something.
const isNew = !props.assignments.some(row => ['submitted', 'returned', 'graded'].includes(row.state))
const steps = computed(() => [
  [t('បើកកិច្ចការ', 'Open it'), t('ចុច «ចាប់ផ្ដើម» រួចអានអ្វីដែលគ្រូឱ្យធ្វើ។', 'Press “Start” and read what your teacher asks for.'), 'document'],
  [t('ធ្វើ និងប្រគល់', 'Do it and hand it in'), t('ដាក់ឯកសារ ចម្លើយ ឬតំណ រួចចុច «ប្រគល់កិច្ចការ»។', 'Add a file, an answer or a link, then press “Hand in”.'), 'hand-in'],
  [t('គ្រូពិនិត្យ', 'Your teacher reviews'), t('រង់ចាំក្នុង «បានប្រគល់»។ បើត្រូវកែ វានឹងទៅ «ត្រូវកែ»។', 'It waits under “Submitted”. If it needs changes, it moves to “Returned”.'), 'review'],
  [t('ទទួលពិន្ទុ', 'Get your score'), t('មើលពិន្ទុ និងមតិយោបល់ក្នុង «មានពិន្ទុ»។', 'See the score and comment under “Graded”.'), 'score'],
])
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
// One filled button a screen: the card above the list, or else the first row that can be worked on.
const lead = computed(() => (tab.value === 'todo' && next.value ? null : shown.value.find(row => row.can_submit && row.state !== 'submitted')?.id))
const empty = computed(() => ({
  todo: [t('គ្មានកិច្ចការត្រូវធ្វើទេ', 'Nothing to do'), t('កិច្ចការថ្មីពីគ្រូនឹងបង្ហាញនៅទីនេះ។', 'New work from your teachers appears here.')],
  submitted: [t('គ្មានកិច្ចការកំពុងរង់ចាំគ្រូទេ', 'Nothing is waiting for a teacher'), t('កិច្ចការដែលអ្នកប្រគល់ នឹងនៅទីនេះរហូតដល់គ្រូពិនិត្យ។', 'Work you hand in stays here until your teacher reviews it.')],
  returned: [t('គ្មានកិច្ចការត្រូវកែទេ', 'Nothing to revise'), t('បើគ្រូសុំឲ្យកែ កិច្ចការនោះនឹងមកទីនេះ។', 'Work your teacher sends back appears here.')],
  graded: [t('មិនទាន់មានពិន្ទុទេ', 'No grades yet'), t('ពិន្ទុ និងមតិយោបល់របស់គ្រូនឹងបង្ហាញនៅទីនេះ។', 'Scores and comments from your teachers appear here.')],
}[tab.value]))
</script>

<template>
  <StudentLayout :title="t('កិច្ចការសិក្សា', 'Assignments')">
    <div class="mx-auto max-w-[1440px] space-y-5 pb-10 text-(color:--d-ink)" data-assignment-list>
      <header>
        <h1 class="text-[24px] font-semibold leading-[1.5] text-(color:--d-ink) sm:text-[28px]">{{ t('កិច្ចការសិក្សា', 'Assignments') }}</h1>
        <p class="mt-1 text-sm text-(color:--d-muted)">{{ summary }}</p>
      </header>

      <Link v-if="next" :href="`/student/assignments/${next.id}`" data-next class="dash-glow group grid overflow-hidden rounded-[28px] sm:grid-cols-[13rem_minmax(0,1fr)_auto] sm:items-center">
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

      <details v-if="assignments.length" :open="isNew" class="group/how rounded-[22px] border border-(--d-line) bg-(--d-panel)" data-how>
        <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 px-5 text-[15px] font-medium [&::-webkit-details-marker]:hidden">{{ t('កិច្ចការដំណើរការដូចម្ដេច?', 'How do assignments work?') }}<ChevronDown class="size-4 shrink-0 text-(color:--d-muted) group-open/how:rotate-180" aria-hidden="true" /></summary>
        <ol class="grid gap-x-8 gap-y-5 px-5 pb-6 pt-2 sm:grid-cols-2 xl:grid-cols-4">
          <li v-for="(step, i) in steps" :key="i" class="flex gap-3.5">
            <img :src="`/images/duo/${step[2]}.svg`" alt="" width="40" height="40" class="size-10 shrink-0" />
            <span class="min-w-0"><span class="block text-[15px] font-medium leading-relaxed">{{ i + 1 }}. {{ step[0] }}</span><span class="block text-sm leading-relaxed text-(color:--d-muted)">{{ step[1] }}</span></span>
          </li>
        </ol>
      </details>

      <LineTabs :tabs="tabs" :active="tab" :label="t('ស្ថានភាពកិច្ចការ', 'Assignment status')" panel="assignment-panel" @choose="choose" />

      <div v-if="byTab[tab].length > 6 || search || course !== ''" class="flex flex-wrap gap-3" role="search">
        <label class="relative min-w-48 flex-1 lg:max-w-md">
          <span class="sr-only">{{ t('ស្វែងរកកិច្ចការ', 'Search assignments') }}</span>
          <Search class="pointer-events-none absolute left-4 top-1/2 size-[18px] -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" />
          <input v-model="search" type="search" :placeholder="t('ស្វែងរកកិច្ចការ ឬវគ្គ', 'Search an assignment or course')" class="h-11 w-full rounded-full border border-(--d-line-strong) bg-(--d-panel) pl-11 pr-4 text-[15px] placeholder:text-(color:--d-muted)" />
        </label>
        <label v-if="courses.length > 1" class="relative max-sm:w-full">
          <span class="sr-only">{{ t('វគ្គសិក្សា', 'Course') }}</span>
          <select v-model="course" class="h-11 w-full cursor-pointer appearance-none truncate rounded-full border border-(--d-line-strong) bg-(--d-panel) pl-4 pr-10 text-[15px] sm:max-w-72">
            <option value="">{{ t('វគ្គទាំងអស់', 'All courses') }}</option>
            <option v-for="row in courses" :key="row.course_id" :value="row.course_id">{{ courseName(row) }}</option>
          </select>
          <ChevronDown class="pointer-events-none absolute right-3.5 top-1/2 size-4 -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" />
        </label>
      </div>

      <div id="assignment-panel" role="tabpanel" :aria-labelledby="`tab-${tab}`">
        <template v-if="shown.length">
          <section v-for="group in groups" :key="group.key" class="mb-6 last:mb-0" :data-group="group.key">
            <h2 v-if="group.title" class="mb-2.5 text-base font-medium leading-relaxed">{{ group.title }} <span class="ml-1 font-normal tabular-nums text-(color:--d-muted)">{{ group.rows.length }}</span></h2>
            <ul class="divide-y divide-(--d-line) overflow-hidden rounded-[24px] border border-(--d-line) bg-(--d-panel)">
              <li v-for="row in group.rows" :key="row.id">
                <Link :href="`/student/assignments/${row.id}`" :data-assignment="row.id" class="nav-motion group flex flex-wrap items-center gap-x-4 gap-y-3.5 p-4 -outline-offset-2 transition-colors hover:bg-(--d-raised) sm:flex-nowrap sm:px-6 sm:py-5">
                  <span class="relative grid size-12 shrink-0 self-start place-items-center rounded-full border border-(--d-line-strong) sm:self-center">
                    <span v-if="row.state === 'graded'" class="text-lg tabular-nums" :class="(row.score ?? 0) >= 50 ? 'text-(color:--d-done)' : 'text-(color:--d-accent)'">{{ score(row.score) }}</span>
                    <CourseMark v-else :title="row.course || row.title" class="size-6" :class="row.closed && 'opacity-50 grayscale'" />
                    <span v-if="row.state === 'submitted' || row.state === 'returned' || (row.closed && row.state !== 'graded')" class="absolute -bottom-1 -right-1 grid size-5 place-items-center rounded-full ring-2 ring-(--d-panel)" :class="row.state === 'submitted' ? 'bg-(--d-done) text-white dark:text-black' : row.state === 'returned' ? 'bg-(--d-accent-fill) text-white' : 'bg-(--d-raised) text-(color:--d-ink)'">
                      <component :is="row.state === 'submitted' ? Check : row.state === 'returned' ? RotateCcw : Lock" class="size-3" :stroke-width="2.8" aria-hidden="true" />
                    </span>
                  </span>
                  <span class="min-w-0 flex-1">
                    <span class="block text-base font-medium leading-relaxed">{{ row.title }}</span>
                    <span class="block text-sm leading-relaxed text-(color:--d-muted)">{{ courseName(row) }}</span>
                    <span v-if="teacherName(row)" class="mt-1 flex items-center gap-2 text-sm leading-relaxed text-(color:--d-muted)"><PersonAvatar :name="row.teacher" :src="row.teacher_avatar" class="size-6 !text-[10px]" />{{ teacherName(row) }}</span>
                    <span v-if="row.feedback" class="mt-1.5 line-clamp-2 border-l-2 border-(--d-line-strong) pl-3 text-sm leading-relaxed">{{ row.feedback }}</span>
                  </span>
                  <span class="min-w-0 text-sm leading-relaxed text-(color:--d-muted) max-sm:w-full max-sm:pl-16 sm:w-56 sm:shrink-0">
                    <span v-if="(row.state === 'todo' || row.state === 'draft') && row.due_at && !row.closed" class="flex items-center gap-1.5 text-[15px] font-medium" :class="isPressing(row.due_at) ? 'text-(color:--d-accent)' : 'text-(color:--d-ink)'"><Clock3 class="size-4 shrink-0" aria-hidden="true" />{{ left(row.due_at) }}</span>
                    <span class="block">{{ note(row) }}</span>
                    <span v-if="row.state === 'draft'" class="block">{{ t('មានសេចក្ដីព្រាង', 'Draft saved') }}</span>
                    <span v-if="row.late && row.state !== 'returned'" class="block">{{ t('ប្រគល់យឺត', 'Handed in late') }}</span>
                  </span>
                  <span class="h-11 shrink-0 px-5 text-sm max-sm:w-full sm:min-w-36" :class="row.id === lead ? 'dash-solid' : 'dash-outline'">{{ action(row) }}<ChevronRight class="size-4" aria-hidden="true" /></span>
                </Link>
              </li>
            </ul>
          </section>
        </template>
        <PageEmpty v-else-if="byTab[tab].length" icon="search" :title="t('រកមិនឃើញកិច្ចការ', 'No assignment found')">
          <button type="button" class="dash-outline h-11 cursor-pointer px-6 text-sm" @click="clear">{{ t('សម្អាតតម្រង', 'Clear filters') }}</button>
        </PageEmpty>
        <PageEmpty v-else icon="assignments" :title="empty[0]" :text="empty[1]">
          <Link v-if="!assignments.length" href="/student/my-courses/enrolled" class="dash-solid h-11 px-6 text-sm">{{ t('ទៅវគ្គរបស់ខ្ញុំ', 'Go to my courses') }}</Link>
        </PageEmpty>
      </div>
    </div>
  </StudentLayout>
</template>
