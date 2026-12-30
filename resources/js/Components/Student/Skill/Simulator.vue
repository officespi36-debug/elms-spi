<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { ChevronLeft, ChevronRight, Pause, Play, RotateCcw, X } from 'lucide-vue-next'
import type { Trace } from '@/lab/trace'
import ResultTable from './ResultTable.vue'
import { t } from './skill'

// Shows a program line by line with its variables, or a query part by part with its rows.
export interface QueryStep { part: 'from' | 'where' | 'group' | 'having' | 'select' | 'order' | 'limit' | 'all'; text: string; columns: string[]; rows: unknown[][] }
const props = defineProps<{ code: string; input?: string; trace?: Trace; query?: QueryStep[] }>()
defineEmits<{ close: [] }>()

const at = ref(0)
const playing = ref(false)
const count = computed(() => props.trace?.steps.length ?? props.query?.length ?? 0)
const last = computed(() => at.value >= count.value - 1)

let timer = 0
const stop = () => { playing.value = false; window.clearInterval(timer) }
const go = (to: number) => { stop(); at.value = Math.min(count.value - 1, Math.max(0, to)) }
const play = () => {
  if (playing.value) return stop()
  if (count.value < 2) return
  if (last.value) at.value = 0
  playing.value = true
  timer = window.setInterval(() => { at.value++; if (last.value) stop() }, props.query ? 1800 : 900)
}
onBeforeUnmount(stop)
const box = ref<HTMLElement | null>(null)
onMounted(() => box.value?.scrollIntoView({ block: 'nearest' }))

// ---- A program
const lines = computed(() => props.code.replace(/\s+$/, '').split('\n'))
const step = computed(() => props.trace?.steps[at.value])
const before = computed(() => new Map(props.trace?.steps[at.value - 1]?.names ?? []))
const names = computed(() => (step.value?.names ?? []).map(([name, value]) => ({ name, value, changed: at.value > 0 && before.value.get(name) !== value })))
const printed = computed(() => props.trace?.output.slice(0, step.value?.printed ?? 0) ?? '')
const sentence = computed(() => {
  if (!step.value) return ''
  if (!step.value.line) return t('កម្មវិធីបានចប់', 'The program has ended')
  const place = step.value.place ? t(` ក្នុង ${step.value.place}()`, ` in ${step.value.place}()`) : ''
  return t(`បន្ទាប់ត្រូវដំណើរការបន្ទាត់ ${step.value.line}${place}`, `Line ${step.value.line}${place} runs next`)
})
const finish = computed(() => {
  if (!props.trace || !last.value) return ''
  if (props.trace.end === 'error') return props.trace.error
  return props.trace.end === 'limit' ? t(`បង្ហាញតែ ${count.value} ជំហានដំបូង។ ប្រសិនបើ loop មិនចេះចប់ សូមពិនិត្យលក្ខខណ្ឌរបស់វា។`, `Only the first ${count.value} steps are shown. If the loop never ends, check its condition.`) : ''
})
const listing = ref<HTMLElement | null>(null)
watch(at, async () => {
  await nextTick()
  const list = listing.value
  const row = list?.querySelector<HTMLElement>('.is-now')
  if (list && row) list.scrollTop = row.offsetTop - list.clientHeight / 2 + row.clientHeight / 2
})

// ---- A query
const part = computed(() => props.query?.[at.value])
const story = computed(() => (part.value ? {
  from: t('យកជួរដេកទាំងអស់ពីតារាង និងភ្ជាប់តារាង', 'Take the rows of the tables and connect them'),
  where: t('ទុកតែជួរដេកដែលត្រូវនឹងលក្ខខណ្ឌ', 'Keep only the rows that meet the condition'),
  group: t('ប្រមូលជួរដេកដូចគ្នាជាក្រុម', 'Gather equal rows into groups'),
  having: t('ទុកតែក្រុមដែលត្រូវនឹងលក្ខខណ្ឌ', 'Keep only the groups that meet the condition'),
  select: t('ជ្រើសជួរឈរ និងគណនា', 'Pick the columns and calculate'),
  order: t('តម្រៀបជួរដេក', 'Sort the rows'),
  limit: t('យកតែជួរដេកដំបូងៗ', 'Keep only the first rows'),
  all: t('ដំណើរការ query ទាំងមូល', 'Run the whole query'),
}[part.value.part] : ''))
const rowsText = (n: number) => t(`${n} ជួរដេក`, `${n} ${n === 1 ? 'row' : 'rows'}`)
</script>

<template>
  <section ref="box" class="scroll-mb-4 scroll-mt-20 rounded-xl border border-(--d-line-strong) bg-(--d-panel)" :aria-label="t('ស៊ីមុយឡាទ័រ', 'Simulator')" data-simulator @keydown.left.prevent="go(at - 1)" @keydown.right.prevent="go(at + 1)">
    <header class="flex min-h-14 items-center justify-between gap-3 border-b border-(--d-line) pl-4 pr-2">
      <h3 class="truncate text-[15px] font-medium">{{ t('ស៊ីមុយឡាទ័រ', 'Simulator') }}<span v-if="input?.trim()" class="ml-3 font-mono text-[13px] font-normal text-(color:--d-muted)">{{ t('ទិន្នន័យចូល', 'input') }} {{ input.trim().split('\n').join(', ') }}</span></h3>
      <button type="button" class="control" :aria-label="t('បិទស៊ីមុយឡាទ័រ', 'Close the simulator')" data-sim-close @click="$emit('close')"><X class="size-[18px]" aria-hidden="true" /></button>
    </header>

    <template v-if="count">
      <div v-if="trace" class="grid lg:grid-cols-[minmax(0,1fr)_minmax(0,300px)]">
        <ol ref="listing" class="relative max-h-72 overflow-auto py-3 font-mono text-sm leading-[1.75]">
          <li v-for="(line, i) in lines" :key="i" class="line" :class="step?.line === i + 1 && 'is-now'" :aria-current="step?.line === i + 1 ? 'step' : undefined"><span class="w-10 shrink-0 select-none pr-3 text-right text-(color:--d-muted)">{{ i + 1 }}</span><span class="whitespace-pre pr-4">{{ line || ' ' }}</span></li>
        </ol>
        <div class="space-y-4 border-t border-(--d-line) p-4 lg:border-l lg:border-t-0">
          <div>
            <p class="text-[13px] text-(color:--d-muted)">{{ t('អថេរ', 'Variables') }}</p>
            <dl v-if="names.length" class="mt-1.5 space-y-1.5" data-names>
              <div v-for="row in names" :key="row.name" class="flex min-w-0 items-baseline gap-2 rounded-lg px-2.5 py-1 font-mono text-sm" :class="row.changed ? 'changed' : 'bg-(--d-raised)'"><dt class="shrink-0">{{ row.name }}</dt><dd class="min-w-0 break-all">= {{ row.value }}</dd></div>
            </dl>
            <p v-else class="text-sm text-(color:--d-muted)">{{ t('មិនទាន់មាន', 'None yet') }}</p>
          </div>
          <div><p class="text-[13px] text-(color:--d-muted)">{{ t('បានបង្ហាញ', 'Printed') }}</p><pre class="max-h-32 min-h-6 overflow-auto whitespace-pre-wrap break-words font-mono text-sm leading-relaxed" data-sim-output>{{ printed || '—' }}</pre></div>
        </div>
      </div>

      <div v-else-if="part && query" class="space-y-4 p-4">
        <ol class="flex flex-wrap items-center gap-2">
          <li v-for="(row, i) in query" :key="i"><button type="button" class="stage" :class="i === at ? 'is-on' : i < at && 'is-past'" :aria-current="i === at ? 'step' : undefined" :data-stage="row.part" @click="go(i)">{{ row.part === 'group' ? 'GROUP BY' : row.part === 'order' ? 'ORDER BY' : row.part === 'all' ? 'SQL' : row.part.toUpperCase() }}<span class="tabular-nums opacity-70">{{ row.rows.length }}</span></button></li>
        </ol>
        <p class="overflow-x-auto whitespace-pre-wrap break-words font-mono text-sm leading-relaxed" data-sim-text>{{ part.text }}</p>
        <div class="max-h-72 overflow-auto"><ResultTable :caption="at ? `${rowsText(query[at - 1].rows.length)} → ${rowsText(part.rows.length)}` : rowsText(part.rows.length)" :columns="part.columns" :rows="part.rows" /></div>
      </div>

      <footer class="flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-(--d-line) px-3 py-3">
        <div class="flex items-center">
          <button type="button" class="control" :disabled="at === 0" :aria-label="t('ចាប់ពីដើម', 'Back to the start')" @click="go(0)"><RotateCcw class="size-[17px]" aria-hidden="true" /></button>
          <button type="button" class="control" :disabled="at === 0" :aria-label="t('ជំហានមុន', 'Previous step')" data-sim-prev @click="go(at - 1)"><ChevronLeft class="size-5" aria-hidden="true" /></button>
          <button type="button" class="control is-main" :aria-label="playing ? t('ផ្អាក', 'Pause') : t('លេងដោយស្វ័យប្រវត្តិ', 'Play')" data-sim-play @click="play"><component :is="playing ? Pause : Play" class="size-[17px]" fill="currentColor" aria-hidden="true" /></button>
          <button type="button" class="control" :disabled="last" :aria-label="t('ជំហានបន្ទាប់', 'Next step')" data-sim-next @click="go(at + 1)"><ChevronRight class="size-5" aria-hidden="true" /></button>
        </div>
        <input type="range" min="0" :max="count - 1" :value="at" class="h-11 min-w-28 flex-1 cursor-pointer accent-(--d-accent)" :aria-label="t('ជំហាន', 'Step')" @input="go(Number(($event.target as HTMLInputElement).value))" />
        <span class="text-sm tabular-nums text-(color:--d-muted)" data-sim-at>{{ at + 1 }} / {{ count }}</span>
        <p class="w-full px-2 text-[15px] leading-relaxed" :aria-live="playing ? 'off' : 'polite'" data-sim-say>{{ trace ? sentence : story }}</p>
        <p v-if="finish" class="w-full break-words px-2 text-[15px] leading-relaxed text-[#c22744] dark:text-[#ff8b9c]" data-sim-end>{{ finish }}</p>
      </footer>
    </template>
    <p v-else class="break-words p-4 text-[15px] leading-relaxed text-[#c22744] dark:text-[#ff8b9c]" data-sim-end>{{ trace?.error || t('គ្មានកូដសម្រាប់ដំណើរការទេ។', 'There is no code to run.') }}</p>
  </section>
</template>

<style scoped>
.line { display: flex; min-width: max-content; border-left: 3px solid transparent; }
.line.is-now { border-left-color: var(--d-accent); background: color-mix(in srgb, var(--d-accent) 14%, transparent); }
.changed { background: color-mix(in srgb, #3d8bff 20%, transparent); }
.control { display: grid; width: 44px; height: 44px; flex-shrink: 0; place-items: center; border-radius: 999px; color: var(--d-ink); cursor: pointer; }
.control:hover:not(:disabled) { background: var(--d-raised); }
.control:disabled { opacity: .3; cursor: default; }
.control.is-main { margin: 0 4px; background: var(--d-ink); color: var(--d-canvas); }
.control.is-main:hover { background: var(--d-ink); opacity: .88; }
.stage { display: inline-flex; min-height: 36px; align-items: center; gap: 8px; border: 1px solid var(--d-line-strong); border-radius: 20px; padding: 0 12px; font: 13px ui-monospace, Consolas, monospace; color: var(--d-muted); cursor: pointer; }
.stage.is-past { border-color: var(--d-done); color: var(--d-ink); }
.stage.is-on { border-color: var(--d-accent); background: color-mix(in srgb, var(--d-accent) 10%, var(--d-panel)); color: var(--d-ink); }
</style>
