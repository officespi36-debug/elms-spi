<script setup lang="ts">
// One series over time, drawn with ApexCharts. The hidden table says the same to screen readers.
import { computed, defineAsyncComponent } from 'vue'
import { isDark } from '@/composables/useTheme'
import { isKm } from '@/Components/Student/Lab/work'

const props = defineProps<{ kind: 'bar' | 'line' | 'area'; name: string; points: { name: string; value: number; tip: string; title?: string }[]; unit?: string; max?: number; color?: 'accent' | 'blue' | 'green'; target?: number; targetName?: string; whole?: boolean }>()
const ApexChart = defineAsyncComponent(() => import('vue3-apexcharts'))
const COLORS = { accent: ['#c8431a', '#ff5c38'], blue: ['#2a63c9', '#5b9bff'], green: ['#1c7a4d', '#4cc38a'] }
const series = computed(() => [{ name: props.name, data: props.points.map(point => point.value) }])
const options = computed<any>(() => {
  const ink = isDark.value ? '#a4a7ae' : '#5d5f66'
  const line = isDark.value ? '#2a2e37' : '#e3e0d9'
  const font = "'Work Sans', 'Kantumruy Pro', 'Noto Sans Khmer', sans-serif"
  const color = COLORS[props.color ?? 'accent'][isDark.value ? 1 : 0]
  const text = { colors: ink, fontSize: '12px', fontFamily: font }
  const many = props.points.length
  // Whole things need whole steps: 15 lessons are drawn on 0, 4, 8, 12, 16.
  const top = props.whole && props.max ? Math.ceil(props.max / 4) * 4 : props.max
  return {
    chart: { type: props.kind, toolbar: { show: false }, zoom: { enabled: false }, background: 'transparent', fontFamily: font, animations: { enabled: !window.matchMedia('(prefers-reduced-motion: reduce)').matches, speed: 350 } },
    theme: { mode: isDark.value ? 'dark' : 'light' },
    colors: [color],
    stroke: { width: props.kind === 'bar' ? 0 : 2, curve: props.kind === 'area' ? 'stepline' : 'straight' },
    fill: { type: 'solid', opacity: props.kind === 'area' ? .14 : 1 },
    markers: { size: props.kind === 'line' ? 4 : 0, strokeWidth: 2, strokeColors: isDark.value ? '#181b21' : '#fff', hover: { size: 6 } },
    plotOptions: { bar: { columnWidth: many > 20 ? '62%' : many > 8 ? '46%' : '34%', borderRadius: 4, borderRadiusApplication: 'end' } },
    dataLabels: { enabled: false },
    grid: { borderColor: line, xaxis: { lines: { show: false } }, padding: { left: 6, right: 14 } },
    xaxis: { categories: props.points.map(point => point.name), tickAmount: many > 14 ? 7 : undefined, labels: { style: text, rotate: 0, hideOverlappingLabels: true, trim: false }, axisBorder: { show: false }, axisTicks: { show: false }, tooltip: { enabled: false }, crosshairs: { show: props.kind !== 'bar' } },
    yaxis: { min: 0, max: top, forceNiceScale: !top, tickAmount: 4, labels: { style: text, formatter: (v: number) => (props.whole && !Number.isInteger(v) ? '' : `${Math.round(v * 10) / 10}${props.unit ?? ''}`) } },
    annotations: props.target ? { yaxis: [{ y: props.target, borderColor: ink, strokeDashArray: 4, label: { text: props.targetName, position: 'right', textAnchor: 'end', borderWidth: 0, offsetY: 16, style: { background: 'transparent', color: ink, fontSize: '12px', fontFamily: font } } }] } : {},
    tooltip: { theme: isDark.value ? 'dark' : 'light', x: { formatter: (_: any, o: any) => props.points[o?.dataPointIndex]?.title ?? props.points[o?.dataPointIndex]?.name ?? '' }, y: { title: { formatter: () => '' }, formatter: (_: number, o: any) => props.points[o?.dataPointIndex]?.tip ?? '' } },
    responsive: [{ breakpoint: 640, options: { xaxis: { tickAmount: many > 4 ? 3 : undefined } } }],
    states: { hover: { filter: { type: 'none' } }, active: { filter: { type: 'none' } } },
  }
})
const key = computed(() => `${props.kind}-${isKm()}-${isDark.value}-${props.points.length}-${props.points[0]?.name}`)
</script>

<template>
  <div>
    <div class="min-h-[255px]" aria-hidden="true"><ApexChart :key="key" :type="kind" height="240" :options="options" :series="series" /></div>
    <table class="sr-only"><caption>{{ name }}</caption><tbody><tr v-for="(point, i) in points" :key="i"><th scope="row">{{ point.title ?? point.name }}</th><td>{{ point.tip }}</td></tr></tbody></table>
  </div>
</template>
