<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Award, Play } from 'lucide-vue-next'

// The lesson ring: one arc per lesson around the course picture. Finished lessons light up
// clockwise and the last one reaches the certificate seal at the top.
const props = defineProps<{
  title: string
  image?: string | null
  href?: string | null
  progress: number
  done: number
  total: number
  lang: 'km' | 'en'
}>()

const FALLBACK = '/images/courses/default-study-book.png'
const km = computed(() => props.lang === 'km')
const onImgError = (e: Event) => {
  const img = e.target as HTMLImageElement
  if (!img.src.endsWith(FALLBACK)) img.src = FALLBACK
}

const complete = computed(() => props.progress >= 100)
const R = 274
const START = 21 // degrees kept free on each side of the seal
const point = (deg: number) => {
  const a = ((deg - 90) * Math.PI) / 180
  return `${(300 + R * Math.cos(a)).toFixed(2)} ${(300 + R * Math.sin(a)).toFixed(2)}`
}
const arc = (from: number, to: number) => `M${point(from)}A${R} ${R} 0 ${to - from > 180 ? 1 : 0} 1 ${point(to)}`

// Beyond 30 lessons the arcs would be too thin to tell apart, so the ring is one line.
const arcs = computed(() => {
  const span = 360 - 2 * START
  if (props.total < 1 || props.total > 30) {
    const to = START + (span * Math.min(100, Math.max(0, props.progress))) / 100
    return [{ d: arc(START, 360 - START), state: 'left' }, ...(to > START ? [{ d: arc(START, to), state: 'done' }] : [])]
  }
  const gap = props.total > 1 ? 4.5 : 0
  const size = (span - gap * (props.total - 1)) / props.total
  return Array.from({ length: props.total }, (_, i) => {
    const from = START + i * (size + gap)
    return { d: arc(from, from + size), state: i < props.done ? 'done' : i === props.done && props.href ? 'next' : 'left' }
  })
})

const action = computed(() => {
  if (complete.value) return km.value ? 'ពិនិត្យឡើងវិញ' : 'Review'
  return props.progress > 0 ? (km.value ? 'រៀនបន្ត' : 'Continue') : km.value ? 'ចាប់ផ្តើមរៀន' : 'Start learning'
})
const summary = computed(() => (km.value ? `រៀនបាន ${props.done} នៃ ${props.total} មេរៀន` : `${props.done} of ${props.total} lessons done`))
</script>

<template>
  <div class="relative mx-auto aspect-square w-full max-w-[520px]">
    <svg viewBox="0 0 600 600" class="absolute inset-0 size-full" role="img" :aria-label="summary">
      <path v-for="(a, i) in arcs" :key="i" :d="a.d" fill="none" stroke-width="16" stroke-linecap="round" :class="`arc-${a.state}`" />
    </svg>

    <component
      :is="href ? Link : 'div'"
      v-bind="href ? { href, 'aria-label': `${action}: ${title}` } : {}"
      class="group absolute inset-[10%] block rounded-full"
    >
      <span class="absolute inset-0 overflow-hidden rounded-full bg-(--d-raised)">
        <img :src="image || FALLBACK" alt="" fetchpriority="high" decoding="async" class="nav-motion size-full object-cover transition-transform duration-500 ease-out group-hover:scale-105" @error="onImgError" />
      </span>
      <span v-if="href" class="absolute bottom-[7%] left-1/2 inline-flex h-12 -translate-x-1/2 items-center gap-2.5 whitespace-nowrap rounded-full bg-(--d-accent-fill) px-6 text-[15px] font-medium text-(color:--d-on-accent) transition-colors group-hover:bg-(--d-accent-hover) sm:h-14 sm:px-8 sm:text-base">
        <Play class="size-4 fill-current sm:size-5" aria-hidden="true" />{{ action }}
      </span>
    </component>

    <span
      class="absolute left-1/2 top-[4.3%] grid size-[15%] -translate-x-1/2 -translate-y-1/2 place-items-center rounded-full border-2"
      :class="complete ? 'border-(color:--d-done) bg-(--d-done) text-(color:--d-canvas)' : 'border-(color:--d-line-strong) bg-(--d-panel) text-(color:--d-muted)'"
      role="img"
      :aria-label="complete ? (km ? 'បានវិញ្ញាបនបត្រ' : 'Certificate earned') : (km ? 'វិញ្ញាបនបត្រនៅចុងវគ្គ' : 'Certificate at the end')"
      :title="km ? 'វិញ្ញាបនបត្របញ្ចប់វគ្គសិក្សា' : 'Certificate of completion'"
    ><Award class="size-1/2" :stroke-width="1.5" aria-hidden="true" /></span>
  </div>
</template>

<style scoped>
.arc-left { stroke: var(--d-line-strong); opacity: .55; }
.arc-next { stroke: var(--d-accent); }
.arc-done { stroke: var(--d-done); }
</style>
