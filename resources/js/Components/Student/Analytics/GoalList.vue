<script setup lang="ts">
// Personal goals: the student sets the number, the records say how far it is, week by week.
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { Check, LoaderCircle, Pencil, Trash2 } from 'lucide-vue-next'
import { request } from '@/lab/api'
import { bad } from '@/Components/Student/Lab/Tools/ui'
import { glyph, t } from '@/Components/Student/Lab/work'
import { dayLabel, monday, shift, spent } from './periods'

export type GoalKind = 'minutes' | 'lessons' | 'tasks' | 'score'
const props = defineProps<{ goals: Partial<Record<GoalKind, number>>; limits: Record<GoalKind, [number, number]>; today: string; count: (kind: GoalKind, from: string, to: string) => number; average: number | null }>()
const emit = defineEmits<{ change: [goals: Partial<Record<GoalKind, number>>] }>()

const week = computed(() => monday(props.today))
const KINDS = computed(() => [
  { key: 'minutes' as const, image: 'progress', name: t('ម៉ោងរៀនក្នុងមួយសប្តាហ៍', 'Study time a week'), unit: t('ម៉ោង', 'hours'), step: .5, usual: 300 },
  { key: 'lessons' as const, image: 'lesson', name: t('មេរៀនក្នុងមួយសប្តាហ៍', 'Lessons a week'), unit: t('មេរៀន', 'lessons'), step: 1, usual: 3 },
  { key: 'tasks' as const, image: 'practice', name: t('លំហាត់ និងតេស្តក្នុងមួយសប្តាហ៍', 'Exercises and tests a week'), unit: t('ដង', 'times'), step: 1, usual: 3 },
  { key: 'score' as const, image: 'target', name: t('ពិន្ទុមធ្យម', 'Average score'), unit: '%', step: 1, usual: 80 },
])
const text = (kind: GoalKind, value: number) => (kind === 'minutes' ? spent(value * 60) : kind === 'score' ? `${Math.round(value)}%` : String(value))
const rows = computed(() => KINDS.value.map(kind => {
  const target = props.goals[kind.key] ?? null
  const value = kind.key === 'score' ? props.average ?? 0 : props.count(kind.key, week.value, props.today)
  const weeks = target === null || kind.key === 'score' ? [] : [4, 3, 2, 1].map(back => {
    const from = shift(week.value, -7 * back)
    const reached = props.count(kind.key, from, shift(from, 6))
    return { from, met: reached >= target, title: `${dayLabel(from)} – ${dayLabel(shift(from, 6))}: ${text(kind.key, reached)}` }
  })
  return { ...kind, target, value, weeks, met: target !== null && value >= target, percent: target ? Math.min(100, Math.round(value / target * 100)) : 0 }
}))

const editing = ref<GoalKind | null>(null)
const amount = ref<number | ''>('')
const busy = ref(false)
const problem = ref('')
const inForm = (kind: GoalKind, value: number) => (kind === 'minutes' ? value / 60 : value)
const edit = (row: typeof rows.value[number]) => { editing.value = row.key; amount.value = inForm(row.key, row.target ?? row.usual); problem.value = '' }
const send = async (kind: GoalKind, target: number | null) => {
  if (busy.value) return
  busy.value = true
  problem.value = ''
  try {
    const { goals } = await request<{ goals: Partial<Record<GoalKind, number>> }>(`/student/progress/goals/${kind}`, target === null ? 'DELETE' : 'PUT', target === null ? undefined : { target })
    emit('change', goals)
    editing.value = null
    router.flushAll()
  } catch (error) { problem.value = (error as Error).message } finally { busy.value = false }
}
const save = (kind: GoalKind) => { if (amount.value !== '') void send(kind, kind === 'minutes' ? Math.round(amount.value * 60) : Math.round(amount.value)) }
const vFocus = { mounted: (el: HTMLInputElement) => el.select() }
</script>

<template>
  <ul class="divide-y divide-(--d-line)" data-goals>
    <li v-for="row in rows" :key="row.key" class="py-4 first:pt-1 last:pb-0" :data-goal="row.key">
      <div class="flex min-w-0 items-center gap-3.5">
        <img :src="glyph(row.image)" alt="" width="32" height="32" class="size-8 shrink-0" />
        <div class="min-w-0 flex-1"><h3 class="truncate text-[15px] leading-relaxed">{{ row.name }}</h3><p v-if="row.target !== null" class="text-[13px] leading-relaxed tabular-nums" :class="row.met ? 'text-(color:--d-done)' : 'text-(color:--d-muted)'" data-reached><Check v-if="row.met" class="mr-1 inline size-3.5" aria-hidden="true" />{{ text(row.key, row.value) }} / {{ text(row.key, row.target) }}</p></div>
        <template v-if="editing !== row.key"><button v-if="row.target === null" type="button" class="dash-outline h-10 shrink-0 cursor-pointer px-4 text-sm" data-set @click="edit(row)">{{ t('កំណត់', 'Set') }}</button><button v-else type="button" class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-xl text-(color:--d-muted) hover:text-(color:--d-ink)" :aria-label="t('កែគោលដៅ', 'Change goal')" :title="t('កែគោលដៅ', 'Change goal')" data-edit @click="edit(row)"><Pencil class="size-4" aria-hidden="true" /></button></template>
      </div>
      <form v-if="editing === row.key" class="mt-3 flex flex-wrap items-center gap-2.5" @submit.prevent="save(row.key)">
        <label class="flex items-center gap-2.5 text-sm"><span class="sr-only">{{ row.name }}</span><input v-model.number="amount" v-focus type="number" required :min="inForm(row.key, limits[row.key][0])" :max="inForm(row.key, limits[row.key][1])" :step="row.step" class="h-11 w-24 rounded-xl border border-(--d-line-strong) bg-(--d-panel) px-3.5 text-[15px] tabular-nums outline-none focus:border-(--d-accent) dark:[color-scheme:dark]" data-amount />{{ row.unit }}</label>
        <button type="submit" class="dash-solid h-11 cursor-pointer px-5 text-sm" :disabled="busy" data-save-goal><LoaderCircle v-if="busy" class="size-4 animate-spin" aria-hidden="true" />{{ t('រក្សាទុក', 'Save') }}</button><button type="button" class="h-11 cursor-pointer px-3 text-sm text-(color:--d-muted) hover:text-(color:--d-ink)" @click="editing = null">{{ t('បោះបង់', 'Cancel') }}</button>
        <button v-if="row.target !== null" type="button" class="ml-auto grid size-11 cursor-pointer place-items-center rounded-xl text-(color:--d-muted) hover:text-(color:--d-ink)" :aria-label="t('លុបគោលដៅ', 'Remove goal')" :title="t('លុបគោលដៅ', 'Remove goal')" :disabled="busy" data-remove-goal @click="send(row.key, null)"><Trash2 class="size-4" aria-hidden="true" /></button>
        <p v-if="problem" role="alert" :class="['w-full text-sm leading-relaxed', bad]">{{ problem }}</p>
      </form>
      <template v-else-if="row.target !== null">
        <div class="mt-2.5 h-2 overflow-hidden rounded-full bg-(--d-raised)" role="progressbar" :aria-valuenow="row.percent" aria-valuemin="0" aria-valuemax="100" :aria-label="row.name"><div class="h-full rounded-full" :class="row.met ? 'bg-(--d-done)' : 'bg-(--d-accent-fill)'" :style="{ width: `${row.percent}%` }"></div></div>
        <p v-if="row.weeks.length" class="mt-2.5 flex items-center justify-between gap-3 text-[13px] text-(color:--d-muted)" data-weeks><span>{{ t(`4 សប្តាហ៍មុន សម្រេច ${row.weeks.filter(week => week.met).length}`, `Reached in ${row.weeks.filter(week => week.met).length} of the last 4 weeks`) }}</span><span class="flex gap-1.5"><span v-for="past in row.weeks" :key="past.from" class="grid size-5 place-items-center rounded-md" :class="past.met ? 'bg-(--d-done) text-(color:--d-panel)' : 'border border-(--d-line-strong)'" :title="past.title"><Check v-if="past.met" class="size-3" aria-hidden="true" /><span class="sr-only">{{ past.title }}</span></span></span></p>
      </template>
    </li>
  </ul>
</template>
