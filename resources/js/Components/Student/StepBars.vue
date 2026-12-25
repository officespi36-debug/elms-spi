<script setup lang="ts">
import { computed } from 'vue'

// Three rising steps to the certificate; each one fills with its third of the course.
const props = defineProps<{ progress: number; lang: 'km' | 'en' }>()

const BARS = [
  { x: 0, path: 'M0 60 70 41Q70 41 70 46V123Q70 134 59 134H11Q0 134 0 123V64Q0 60 4 59Z' },
  { x: 78, path: 'M78 40 148 20Q148 20 148 26V123Q148 134 137 134H89Q78 134 78 123V43Q78 40 82 39Z' },
  { x: 156, path: 'M156 19 221 1Q226 0 226 6V123Q226 134 215 134H167Q156 134 156 123V22Q156 19 160 18Z' },
]
const steps = computed(() => {
  const names = props.lang === 'km' ? ['ចាប់ផ្តើម', 'ពាក់កណ្តាល', 'វិញ្ញាបនបត្រ'] : ['Start', 'Halfway', 'Certificate']
  const p = Math.min(100, Math.max(0, Number(props.progress) || 0))
  return BARS.map((b, i) => ({ ...b, name: names[i], fill: Math.min(1, Math.max(0, (p - i * (100 / 3)) / (100 / 3))) }))
})
</script>

<template>
  <div class="w-full max-w-[226px]" role="img" :aria-label="lang === 'km' ? `រៀនបាន ${progress}%` : `${progress}% done`">
    <svg viewBox="0 0 226 134" class="block w-full" aria-hidden="true">
      <defs>
        <linearGradient id="step-fill" x1="0" x2="0" y1="0" y2="1">
          <stop offset="0" stop-color="var(--d-accent)" />
          <stop offset="1" stop-color="var(--d-accent-fill)" />
        </linearGradient>
        <clipPath v-for="(s, i) in steps" :id="`step-${i}`" :key="i"><path :d="s.path" /></clipPath>
      </defs>
      <g v-for="(s, i) in steps" :key="i" :clip-path="`url(#step-${i})`">
        <rect :x="s.x" y="0" width="70" height="134" fill="var(--d-accent-soft)" :opacity="0.55 + i * 0.2" />
        <rect :x="s.x" :y="134 * (1 - s.fill)" width="70" :height="134 * s.fill" fill="url(#step-fill)" />
        <text :x="s.x + 35" y="116" text-anchor="middle" class="step-n" :class="{ lit: s.fill > 0.3 }">{{ i + 1 }}</text>
      </g>
    </svg>
    <div class="mt-2 grid grid-cols-3 gap-2 text-center text-xs leading-relaxed text-(color:--d-muted)" aria-hidden="true">
      <span v-for="s in steps" :key="s.name" :class="{ 'text-(color:--d-ink)': s.fill > 0 }">{{ s.name }}</span>
    </div>
  </div>
</template>

<style scoped>
.step-n { font-size: 40px; font-weight: 300; fill: var(--d-ink); }
.step-n.lit { fill: #fff; }
</style>
