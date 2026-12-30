<script setup lang="ts">
import { computed, defineAsyncComponent, onBeforeUnmount, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { isDark } from '@/composables/useTheme'

// One bar per course, 0-100 %. Bars are clickable; the hidden list says the same to screen readers.
const props = defineProps<{
  courses: Array<{ id: number; name: string; progress: number; done: number; total: number; href: string }>
  lang: 'km' | 'en'
}>()

const ApexChart = defineAsyncComponent(() => import('vue3-apexcharts'))

// A phone has no room for the names beside the bars, so there each name sits above its own bar.
const phone = window.matchMedia('(max-width: 639px)')
const isPhone = ref(phone.matches)
const onSize = () => { isPhone.value = phone.matches }
phone.addEventListener('change', onSize)
onBeforeUnmount(() => phone.removeEventListener('change', onSize))

const km = computed(() => props.lang === 'km')
// Cut long names between letters, never inside a Khmer cluster.
const shorten = (name: string, max: number) => {
  const Segmenter = (Intl as any).Segmenter
  const parts: string[] = Segmenter ? [...new Segmenter('km').segment(name)].map((s: any) => s.segment) : [...name]
  return parts.length > max ? parts.slice(0, max).join('').trim() + '…' : name
}
const height = computed(() => props.courses.length * 46 + 44)
const series = computed(() => [{ name: km.value ? 'រៀនបាន' : 'Done', data: props.courses.map((c) => c.progress) }])
const options = computed<any>(() => {
  const ink = isDark.value ? '#f4f3f1' : '#17181b'
  const muted = isDark.value ? '#a4a7ae' : '#5d5f66'
  const line = isDark.value ? '#2a2e37' : '#e3e0d9'
  const font = "'Work Sans', 'Kantumruy Pro', 'Noto Sans Khmer', sans-serif"
  const axis = (max: number, width: number) => ({
    labels: { maxWidth: width, offsetY: 3, style: { colors: ink, fontSize: '13px', fontFamily: font }, formatter: (v: any) => (typeof v === 'string' ? shorten(v, max) : v) },
  })
  return {
    chart: {
      type: 'bar', toolbar: { show: false }, background: 'transparent', fontFamily: font,
      animations: { enabled: !window.matchMedia('(prefers-reduced-motion: reduce)').matches, speed: 400 },
      events: {
        dataPointSelection: (_e: unknown, _c: unknown, cfg: any) => {
          const course = props.courses[cfg?.dataPointIndex]
          if (course) router.visit(course.href)
        },
        dataPointMouseEnter: (e: any) => { if (e?.target?.style) e.target.style.cursor = 'pointer' },
      },
    },
    theme: { mode: isDark.value ? 'dark' : 'light' },
    colors: [isDark.value ? '#ff5c38' : '#c8431a'],
    plotOptions: { bar: { horizontal: true, barHeight: '30%', borderRadius: 7, borderRadiusApplication: 'around', dataLabels: { position: 'top' }, colors: { backgroundBarColors: [isDark.value ? '#252932' : '#efede8'], backgroundBarRadius: 7 } } },
    dataLabels: { enabled: false },
    grid: { borderColor: line, xaxis: { lines: { show: false } }, yaxis: { lines: { show: false } }, padding: { left: 12, right: 18 } },
    xaxis: {
      categories: props.courses.map((c) => c.name), min: 0, max: 100, tickAmount: 4,
      labels: { formatter: (v: any) => `${Math.round(Number(v))}%`, style: { colors: muted, fontSize: '12px', fontFamily: font } },
      axisBorder: { show: false }, axisTicks: { show: false },
    },
    yaxis: axis(21, 240),
    tooltip: {
      theme: isDark.value ? 'dark' : 'light',
      x: { formatter: (_v: any, o: any) => props.courses[o?.dataPointIndex]?.name ?? '' },
      y: { formatter: (v: number, o: any) => {
        const c = props.courses[o?.dataPointIndex]
        return c ? `${v}% · ${c.done}/${c.total} ${km.value ? 'មេរៀន' : 'lessons'}` : `${v}%`
      } },
    },
    states: { hover: { filter: { type: 'none' } }, active: { filter: { type: 'none' } } },
  }
})
</script>

<template>
  <ul v-if="isPhone" class="space-y-5" data-course-bars>
    <li v-for="c in courses" :key="c.id">
      <Link :href="c.href" class="block rounded-2xl">
        <span class="flex items-start justify-between gap-4 text-[14px] leading-relaxed text-(color:--d-ink)"><span class="min-w-0 line-clamp-2">{{ c.name }}</span><span class="shrink-0 tabular-nums">{{ c.progress }}%</span></span>
        <span class="mt-2 block h-2 overflow-hidden rounded-full bg-(--d-raised)" aria-hidden="true"><span class="block h-full rounded-full" :class="c.progress === 100 ? 'bg-(--d-done)' : 'bg-(--d-accent)'" :style="{ width: c.progress + '%' }"></span></span>
      </Link>
    </li>
  </ul>
  <div v-else>
    <div :style="{ minHeight: height + 'px' }" aria-hidden="true">
      <ApexChart :key="`${lang}-${isDark}`" type="bar" :height="height" :options="options" :series="series" />
    </div>
    <ul class="sr-only">
      <li v-for="c in courses" :key="c.id">{{ c.name }}: {{ c.progress }}%, {{ c.done }}/{{ c.total }} {{ km ? 'មេរៀន' : 'lessons' }}</li>
    </ul>
  </div>
</template>
