<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, useTemplateRef } from 'vue'
import { t } from '@/Components/Student/Lab/work'
import { clock, dayName, dayStart, withUnit, type Measure, type Point } from './sensors'

const props = defineProps<{ measure: Measure; name: string; unit: string; points: Point[]; days: number; slot: number; minutes: number; low?: number | null }>()
// The moment under the pointer is shared, so the three charts show the same time.
const at = defineModel<number | null>('at', { default: null })

const box = useTemplateRef<HTMLElement>('box')
const width = ref(600)
let watcher: ResizeObserver | undefined
onMounted(() => { watcher = new ResizeObserver(([entry]) => { width.value = Math.max(240, entry.contentRect.width) }); watcher.observe(box.value!) })
onBeforeUnmount(() => watcher?.disconnect())

const HEIGHT = 168, LEFT = 38, RIGHT = 12, TOP = 10, BOTTOM = 26
const end = computed(() => Math.max(props.points[props.points.length - 1]?.at ?? 0, Math.floor(Date.now() / 1000)))
const start = computed(() => end.value - props.days * 86400)
const rows = computed(() => props.points.filter(row => row[props.measure] !== null))
const range = computed(() => {
  if (props.measure !== 'temperature') return { min: 0, max: 100, step: 50 }
  const values = rows.value.map(row => row.temperature!)
  const low = Math.min(...values), high = Math.max(...values)
  const step = [1, 2, 5, 10, 20].find(size => (Math.ceil(high / size) - Math.floor(low / size)) <= 3) ?? 40
  const min = Math.floor(low / step) * step
  return { min, max: Math.max(Math.ceil(high / step) * step, min + step), step }
})
const x = (moment: number) => LEFT + Math.max(0, moment - start.value) / (props.days * 86400) * (width.value - LEFT - RIGHT)
const y = (value: number) => TOP + (range.value.max - value) / (range.value.max - range.value.min) * (HEIGHT - TOP - BOTTOM)
const levels = computed(() => { const list = []; for (let value = range.value.min; value <= range.value.max + 1e-9; value += range.value.step) list.push(value); return list })

// A stretch without readings stays empty: a line across it would show values nobody measured.
const pieces = computed(() => {
  const gap = Math.max(props.slot, props.minutes * 60) * 2.5
  const list: Point[][] = []
  rows.value.forEach((row, i) => { if (i && row.at - rows.value[i - 1].at <= gap) list[list.length - 1].push(row); else list.push([row]) })
  return list
})
const line = (piece: Point[]) => piece.map((row, i) => `${i ? 'L' : 'M'}${x(row.at).toFixed(1)} ${y(row[props.measure]!).toFixed(1)}`).join('')

const ticks = computed(() => {
  const narrow = width.value < 460
  const list: { at: number; text: string }[] = []
  if (props.days === 1) {
    const step = narrow ? 21600 : 10800
    for (let moment = Math.ceil((start.value + 25200) / step) * step - 25200; moment <= end.value; moment += step) list.push({ at: moment, text: clock(moment) })
  } else {
    const step = (props.days === 7 ? (narrow ? 2 : 1) : narrow ? 10 : 5) * 86400
    for (let moment = dayStart(end.value); moment >= start.value; moment -= step) list.push({ at: moment, text: dayName(moment) })
  }
  return list.filter(tick => x(tick.at) > LEFT + 14 && x(tick.at) < width.value - 18)
})

const shown = computed(() => (at.value === null ? undefined : rows.value.find(row => row.at === at.value)))
const pick = (event: PointerEvent) => {
  const moment = start.value + (event.clientX - box.value!.getBoundingClientRect().left - LEFT) / (width.value - LEFT - RIGHT) * props.days * 86400
  at.value = props.points.reduce<Point | null>((best, row) => (!best || Math.abs(row.at - moment) < Math.abs(best.at - moment) ? row : best), null)?.at ?? null
}
const move = (event: KeyboardEvent) => {
  const step = { ArrowLeft: -1, ArrowRight: 1 }[event.key]
  if (event.key === 'Escape') at.value = null
  if (!step || !rows.value.length) return
  event.preventDefault()
  const now = rows.value.findIndex(row => row.at === at.value)
  at.value = rows.value[now < 0 ? rows.value.length - 1 : Math.min(rows.value.length - 1, Math.max(0, now + step))].at
}
const label = computed(() => {
  const last = rows.value[rows.value.length - 1]
  return last ? `${props.name}: ${withUnit(last[props.measure], props.unit)}, ${dayName(last.at)} ${clock(last.at)}` : props.name
})
</script>

<template>
  <figure class="m-0 min-w-0" :data-chart="measure">
    <figcaption class="text-[15px] leading-relaxed text-(color:--d-ink)">{{ name }} <span class="text-(color:--d-muted)">({{ unit }})</span></figcaption>
    <div ref="box" class="sensor-chart relative mt-1" :class="`is-${measure}`">
      <p v-if="!rows.length" class="grid h-[120px] place-items-center text-center text-[14px] leading-relaxed text-(color:--d-muted)">{{ t('មិនមានទិន្នន័យក្នុងរយៈពេលនេះ', 'No readings in this period') }}</p>
      <svg v-else :width="width" :height="HEIGHT" role="img" tabindex="0" :aria-label="label" class="block touch-pan-y outline-offset-2" @pointermove="pick" @pointerdown="pick" @pointerleave="at = null" @keydown="move" @blur="at = null">
        <g v-for="value in levels" :key="value"><line :x1="LEFT" :x2="width - RIGHT" :y1="y(value)" :y2="y(value)" class="grid-line" /><text :x="LEFT - 8" :y="y(value) + 4" text-anchor="end">{{ value }}</text></g>
        <text v-for="tick in ticks" :key="tick.at" :x="x(tick.at)" :y="HEIGHT - 6" text-anchor="middle">{{ tick.text }}</text>
        <g v-if="measure === 'soil' && low"><line :x1="LEFT" :x2="width - RIGHT" :y1="y(low)" :y2="y(low)" class="low-line" /><text :x="LEFT + 6" :y="y(low) + 15" class="halo">{{ t('ត្រូវស្រោចពេលក្រោម', 'Water below') }} {{ low }}%</text></g>
        <template v-for="piece in pieces" :key="piece[0].at"><circle v-if="piece.length === 1" :cx="x(piece[0].at)" :cy="y(piece[0][measure]!)" r="2.5" class="mark" /><path v-else :d="line(piece)" class="series" /></template>
        <g v-if="shown"><line :x1="x(shown.at)" :x2="x(shown.at)" :y1="TOP" :y2="HEIGHT - BOTTOM" class="cross" /><circle :cx="x(shown.at)" :cy="y(shown[measure]!)" r="5" class="mark ring" /></g>
      </svg>
      <p v-if="shown" class="pointer-events-none absolute -top-7 z-10 whitespace-nowrap rounded-lg border border-(--d-line-strong) bg-(--d-panel) px-2.5 py-1 text-[13px] leading-relaxed shadow-sm" :style="x(shown.at) > width / 2 ? { right: `${width - x(shown.at) + 10}px` } : { left: `${x(shown.at) + 10}px` }" data-tip><b class="font-semibold tabular-nums">{{ withUnit(shown[measure], unit) }}</b> <span class="text-(color:--d-muted)">{{ dayName(shown.at) }} {{ clock(shown.at) }}</span></p>
    </div>
  </figure>
</template>

<style scoped>
/* Checked for colour blindness and contrast on the light and the dark panel. */
.is-soil { --mark: #2a78d6; }
.is-temperature { --mark: #eb6834; }
.is-humidity { --mark: #1baf7a; }
html.dark .is-soil { --mark: #3987e5; }
html.dark .is-temperature { --mark: #d95926; }
html.dark .is-humidity { --mark: #199e70; }
svg text { fill: var(--d-muted); font-size: 12px; font-variant-numeric: tabular-nums; }
.halo { stroke: var(--d-panel); stroke-width: 4px; paint-order: stroke; }
.grid-line { stroke: var(--d-line); }
.low-line, .cross { stroke: var(--d-muted); stroke-opacity: .7; }
.series { fill: none; stroke: var(--mark); stroke-width: 2; stroke-linejoin: round; stroke-linecap: round; }
.mark { fill: var(--mark); }
.ring { stroke: var(--d-panel); stroke-width: 2; }
</style>
