<script setup lang="ts">
import { computed } from 'vue'
import { say, type Result } from '@/lab/tools/types'
import { bad, good, text } from './ui'

// The figures of a tool, and a line chart when it has one. The chart's numbers are also in its text version.
const props = defineProps<{ result: Result }>()

const COLORS = ['#2563eb', '#d97706', '#059669']
const W = 560, H = 220, LEFT = 44, BOTTOM = 26, TOP = 10
const plot = computed(() => {
  const chart = props.result.chart
  if (!chart?.x.length) return null
  const all = chart.lines.flatMap(line => line.y)
  const low = Math.min(0, ...all), high = Math.max(...all, low + 1)
  const x = (i: number) => LEFT + (chart.x.length === 1 ? 0.5 : i / (chart.x.length - 1)) * (W - LEFT - 10)
  const y = (value: number) => TOP + (1 - (value - low) / (high - low)) * (H - TOP - BOTTOM)
  const every = Math.ceil(chart.x.length / 10)
  return {
    lines: chart.lines.map((line, n) => ({ name: say(line.l), color: COLORS[n % COLORS.length], dash: n % 2 ? '6 4' : undefined, points: line.y.map((value, i) => `${x(i).toFixed(1)},${y(value).toFixed(1)}`).join(' ') })),
    xs: chart.x.map((value, i) => ({ value, at: x(i) })).filter((_, i) => i % every === 0),
    ys: [0, 0.25, 0.5, 0.75, 1].map(part => low + part * (high - low)).map(value => ({ value: high - low < 10 ? value.toFixed(1) : Math.round(value).toLocaleString('en-US'), at: y(value) })),
    spoken: chart.lines.map(line => `${say(line.l)}: ${line.y.map((value, i) => `${chart.x[i]} = ${Number(value.toFixed(1))}`).join(', ')}`).join('. '),
  }
})
</script>

<template>
  <div class="space-y-4">
    <dl class="divide-y divide-slate-100 dark:divide-student-line">
      <div v-for="(row, i) in result.rows" :key="i" class="flex items-baseline justify-between gap-4 py-2">
        <dt class="text-sm text-slate-600 dark:text-slate-300">{{ say(row.l) }}</dt>
        <dd class="text-right text-sm font-semibold" :class="row.tone === 'ok' ? good : row.tone === 'bad' ? bad : 'text-slate-900 dark:text-white'">{{ row.v }}</dd>
      </div>
    </dl>
    <figure v-if="plot && result.chart">
      <figcaption class="mb-1 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-600 dark:text-slate-300">
        <span v-for="line in plot.lines" :key="line.name" class="inline-flex items-center gap-1.5"><svg width="22" height="6" aria-hidden="true"><line x1="0" x2="22" y1="3" y2="3" :stroke="line.color" stroke-width="3" :stroke-dasharray="line.dash" /></svg>{{ line.name }}</span>
      </figcaption>
      <svg :viewBox="`0 0 ${W} ${H}`" class="w-full h-auto text-slate-500 dark:text-slate-400" role="img" :aria-label="plot.spoken">
        <g v-for="tick in plot.ys" :key="tick.at"><line :x1="LEFT" :x2="W - 10" :y1="tick.at" :y2="tick.at" stroke="currentColor" stroke-opacity=".2" /><text :x="LEFT - 6" :y="tick.at + 4" text-anchor="end" font-size="11" fill="currentColor">{{ tick.value }}</text></g>
        <text v-for="tick in plot.xs" :key="tick.at" :x="tick.at" :y="H - 8" text-anchor="middle" font-size="11" fill="currentColor">{{ tick.value }}</text>
        <polyline v-for="line in plot.lines" :key="line.name" :points="line.points" fill="none" :stroke="line.color" stroke-width="2.5" stroke-linejoin="round" :stroke-dasharray="line.dash" />
      </svg>
      <p class="text-xs text-slate-500 dark:text-slate-400">{{ say(result.chart.xl) }} → · {{ say(result.chart.yl) }} ↑</p>
    </figure>
    <p v-if="result.note" :class="text">{{ say(result.note) }}</p>
  </div>
</template>
