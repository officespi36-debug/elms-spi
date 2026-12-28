<script setup lang="ts">
import { computed } from 'vue'
import { BADGES } from './badges'

// A medal with two ribbon ends. Not earned yet: only its outline.
const props = defineProps<{ name: string; earned: boolean }>()
const look = computed(() => BADGES[props.name])
const id = computed(() => `badge-${props.name}`)
// A circle with twelve soft waves.
const EDGE = (() => {
  const points = Array.from({ length: 24 }, (_, i) => {
    const angle = (i / 24) * Math.PI * 2 - Math.PI / 2
    const r = i % 2 ? 25.4 : 29
    return [40 + Math.cos(angle) * r, 34 + Math.sin(angle) * r]
  })
  const middle = (a: number[], b: number[]) => `${((a[0] + b[0]) / 2).toFixed(2)} ${((a[1] + b[1]) / 2).toFixed(2)}`
  return `M${middle(points[23], points[0])}${points.map((p, i) => `Q${p[0].toFixed(2)} ${p[1].toFixed(2)} ${middle(p, points[(i + 1) % 24])}`).join('')}Z`
})()
</script>

<template>
  <span class="relative inline-block aspect-[80/88]" aria-hidden="true">
    <svg viewBox="0 0 80 88" class="size-full" fill="none">
      <defs><linearGradient :id="id" x1="16" y1="8" x2="62" y2="62" gradientUnits="userSpaceOnUse"><stop :stop-color="look.from" /><stop offset="1" :stop-color="look.to" /></linearGradient></defs>
      <template v-if="earned">
        <path d="M24 52 16 83 28.500 79 36 87 41 58Z" :fill="look.to" /><path d="M56 52 64 83 51.500 79 44 87 39 58Z" :fill="look.to" />
        <path :d="EDGE" :fill="`url(#${id})`" /><circle cx="40" cy="34" r="20.5" stroke="#fff" stroke-opacity=".55" stroke-width="1.4" />
      </template>
      <template v-else>
        <path d="M25 58 18.500 83 28.500 79 36 87 39.500 65M55 58 61.500 83 51.500 79 44 87 40.500 65" stroke="var(--d-line-strong)" stroke-width="1.4" stroke-linejoin="round" />
        <path :d="EDGE" fill="var(--d-raised)" stroke="var(--d-line-strong)" stroke-width="1.4" />
      </template>
    </svg>
    <component :is="look.icon" class="absolute left-1/2 top-[38.6%] size-[33%] -translate-x-1/2 -translate-y-1/2" :class="earned ? 'text-white' : 'text-(color:--d-muted)'" :stroke-width="1.8" />
  </span>
</template>
