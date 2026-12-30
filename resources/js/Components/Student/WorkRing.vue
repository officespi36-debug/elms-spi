<script setup lang="ts">
import { computed, ref } from 'vue'

// All assignments of the student as one ring; the parts add up to the number in the middle.
const props = defineProps<{ parts: Array<{ key: string; name: string; count: number; colour: string }>; centre: string; empty: string }>()
const total = computed(() => props.parts.reduce((sum, p) => sum + p.count, 0))
const R = 42
const ROUND = 2 * Math.PI * R
const arcs = computed(() => {
  const shown = props.parts.filter((p) => p.count)
  const gap = shown.length > 1 ? 2.5 : 0
  let from = 0
  return shown.map((p) => {
    const size = (p.count / total.value) * ROUND
    const arc = { ...p, dash: `${Math.max(size - gap, 1)} ${ROUND}`, offset: -from }
    from += size
    return arc
  })
})
// Rounded shares that still add up to 100.
const shares = computed(() => {
  const raw = props.parts.map((p) => (total.value ? (p.count / total.value) * 100 : 0))
  const out = raw.map(Math.floor)
  let left = total.value ? 100 - out.reduce((a, b) => a + b, 0) : 0
  for (const { i } of raw.map((v, i) => ({ i, rest: v - Math.floor(v) })).sort((a, b) => b.rest - a.rest)) if (left-- > 0) out[i]++
  return out
})
const at = ref<string | null>(null)
const middle = computed(() => props.parts.find((p) => p.key === at.value && p.count))
</script>

<template>
  <div class="flex min-w-0 flex-1 flex-col items-center justify-center gap-4 sm:flex-row sm:gap-5 md:flex-col md:gap-4 2xl:flex-row" data-work-ring>
    <div class="relative size-40 shrink-0" aria-hidden="true">
      <svg viewBox="0 0 100 100" class="size-full -rotate-90">
        <circle cx="50" cy="50" :r="R" fill="none" stroke="var(--d-raised)" stroke-width="12" />
        <circle v-for="a in arcs" :key="a.key" cx="50" cy="50" :r="R" fill="none" :style="{ stroke: a.colour }" stroke-width="12" :stroke-dasharray="a.dash" :stroke-dashoffset="a.offset" :opacity="middle && middle.key !== a.key ? .35 : 1" @pointerenter="at = a.key" @pointerleave="at = null" />
      </svg>
      <p class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
        <span class="text-[32px] font-light leading-none tabular-nums text-(color:--d-ink)">{{ middle ? middle.count : total }}</span>
        <span class="mt-1.5 max-w-24 text-xs leading-normal text-(color:--d-muted)">{{ middle ? middle.name : centre }}</span>
      </p>
    </div>
    <p v-if="!total" class="text-center text-sm leading-relaxed text-(color:--d-muted)">{{ empty }}</p>
    <ul v-else class="grid w-full min-w-0 gap-1 text-sm leading-relaxed">
      <li v-for="(p, i) in parts" :key="p.key" class="flex items-center gap-2" @pointerenter="at = p.key" @pointerleave="at = null">
        <span class="size-2.5 shrink-0 rounded-full" :style="{ background: p.colour }" aria-hidden="true"></span>
        <span class="min-w-0 flex-1 text-(color:--d-muted)">{{ p.name }}</span>
        <span class="tabular-nums text-(color:--d-ink)">{{ p.count }}</span>
        <span class="w-11 text-right tabular-nums text-(color:--d-muted)">{{ shares[i] }}%</span>
      </li>
    </ul>
  </div>
</template>
