<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Check, ClipboardList, ListChecks, Lock, RotateCcw } from 'lucide-vue-next'
import { useAssignmentWords } from '@/Components/Student/Assignments/assignment'

// The quizzes and assignments of the course, each with what this student has done and what to do next.
export interface WorkRow {
  id: number
  title: string
  here: boolean
  kind: 'assignment' | 'quiz' | 'pre_test' | 'post_test'
  href: string
  state: 'todo' | 'draft' | 'submitted' | 'returned' | 'graded' | 'closed' | 'open' | 'resume' | 'soon' | 'used_up' | 'empty'
  due_at: string | null
  opens_at?: string | null
  score: number | null
  passed?: boolean
  waiting?: boolean
  questions?: number
  minutes?: number
  used?: number
  limit?: number | null
}
const props = defineProps<{ items: WorkRow[] }>()
const { t, when, left, isPressing, score } = useAssignmentWords()

const groups = computed(() => {
  const here = props.items.filter(row => row.here)
  const rest = props.items.filter(row => !row.here)
  return [
    { key: 'here', title: t('សម្រាប់មេរៀននេះ', 'For this lesson'), rows: here },
    { key: 'course', title: here.length ? t('ផ្សេងទៀតក្នុងវគ្គ', 'Others in this course') : t('កិច្ចការក្នុងវគ្គនេះ', 'Work in this course'), rows: rest },
  ].filter(group => group.rows.length)
})
const isAssignment = (row: WorkRow) => row.kind === 'assignment'
const kind = (row: WorkRow) => ({ assignment: t('កិច្ចការ', 'Assignment'), quiz: t('កម្រងសំណួរ', 'Quiz'), pre_test: t('តេស្តមុនរៀន', 'Pre-test'), post_test: t('តេស្តក្រោយរៀន', 'Post-test') }[row.kind])
const facts = (row: WorkRow) => [
  kind(row),
  row.questions ? t(`${row.questions} សំណួរ`, `${row.questions} question${row.questions === 1 ? '' : 's'}`) : '',
  row.minutes ? t(`${row.minutes} នាទី`, `${row.minutes} min`) : '',
  row.limit ? t(`ធ្វើបាន ${row.used}/${row.limit} ដង`, `${row.used} of ${row.limit} tries used`) : '',
].filter(Boolean).join(' · ')
const canDo = (row: WorkRow) => ['todo', 'draft', 'returned', 'open', 'resume'].includes(row.state)
const note = (row: WorkRow) => {
  if (row.state === 'submitted') return t('ប្រគល់ហើយ រង់ចាំគ្រូដាក់ពិន្ទុ', 'Handed in, waiting for your teacher')
  if (row.state === 'returned') return t('គ្រូសុំឲ្យកែ ហើយផ្ញើម្ដងទៀត', 'Your teacher asked for changes')
  if (row.waiting) return t('រង់ចាំគ្រូដាក់ពិន្ទុ', 'Waiting for your teacher to mark it')
  if (row.state === 'soon') return t(`បើកនៅ ${when(row.opens_at ?? null)}`, `Opens ${when(row.opens_at ?? null)}`)
  if (row.state === 'closed') return t(`បិទទទួលនៅ ${when(row.due_at)}`, `Closed ${when(row.due_at)}`)
  if (row.state === 'used_up' && row.score === null) return t('ប្រើចំនួនដងអស់ហើយ', 'No tries left')
  if (canDo(row) && row.due_at && !row.passed) return t(`ផុតកំណត់ ${when(row.due_at)} · ${left(row.due_at)}`, `Due ${when(row.due_at)} · ${left(row.due_at)}`)
  return ''
}
const action = (row: WorkRow) => {
  if (row.state === 'draft' || row.state === 'resume') return t('បន្តធ្វើ', 'Continue')
  if (row.state === 'returned') return t('កែ', 'Revise')
  if (row.state === 'todo') return t('ចាប់ផ្ដើម', 'Start')
  if (row.state === 'open') return row.used ? t('ធ្វើម្ដងទៀត', 'Try again') : t('ចាប់ផ្ដើម', 'Start')
  return row.state === 'graded' ? t('មើលពិន្ទុ', 'See result') : t('មើល', 'View')
}
const strong = (row: WorkRow) => canDo(row) && !(row.state === 'open' && (row.used ?? 0) > 0)
const good = (row: WorkRow) => (isAssignment(row) ? (row.score ?? 0) >= 50 : !!row.passed)
</script>

<template>
  <div class="space-y-6">
    <section v-for="group in groups" :key="group.key">
      <h3 class="text-[15px] font-medium leading-relaxed text-(color:--d-ink)">{{ group.title }}</h3>
      <ul class="mt-1 divide-y divide-(--d-line)">
        <li v-for="row in group.rows" :key="row.id" class="flex flex-wrap items-center gap-x-4 gap-y-3 py-4 sm:flex-nowrap" :data-work="row.id" :data-state="row.state">
          <span class="grid size-12 shrink-0 place-items-center rounded-xl border border-(--d-line-strong) text-(color:--d-muted)">
            <span v-if="row.score !== null" class="text-base tabular-nums" :class="good(row) ? 'text-(color:--d-done)' : 'text-(color:--d-accent)'">{{ score(Math.round(row.score)) }}<template v-if="!isAssignment(row)">%</template></span>
            <Check v-else-if="row.state === 'submitted' || row.waiting" class="size-5 text-(color:--d-done)" aria-hidden="true" />
            <RotateCcw v-else-if="row.state === 'returned'" class="size-5 text-(color:--d-accent)" aria-hidden="true" />
            <Lock v-else-if="['closed', 'soon', 'used_up'].includes(row.state)" class="size-5" aria-hidden="true" />
            <ClipboardList v-else-if="isAssignment(row)" class="size-5" aria-hidden="true" />
            <ListChecks v-else class="size-5" aria-hidden="true" />
          </span>
          <span class="min-w-0 flex-1 basis-40">
            <span class="block text-base leading-relaxed text-(color:--d-ink)">{{ row.title }}</span>
            <span class="block text-sm leading-relaxed text-(color:--d-muted)">{{ facts(row) }}</span>
            <span v-if="note(row)" class="block text-sm leading-relaxed" :class="row.state === 'returned' || (canDo(row) && isPressing(row.due_at)) ? 'text-(color:--d-accent)' : 'text-(color:--d-muted)'">{{ note(row) }}</span>
          </span>
          <Link :href="row.href" class="h-11 shrink-0 px-5 text-sm max-sm:w-full" :class="strong(row) ? 'dash-solid' : 'dash-outline'" :aria-label="`${action(row)}: ${row.title}`">{{ action(row) }}</Link>
        </li>
      </ul>
    </section>
  </div>
</template>
