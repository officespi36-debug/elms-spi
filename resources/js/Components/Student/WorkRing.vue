<script setup lang="ts">
import { computed, ref } from 'vue'
import { Check, Clock3, Pencil, TriangleAlert } from 'lucide-vue-next'

// All assignments of the student as one ring; the middle says how many are handed in.
const props = defineProps<{ parts: Array<{ key: string; name: string; count: number; colour: string }>; done: number | null; centre: string; empty: string }>()
const total = computed(() => props.parts.reduce((sum, p) => sum + p.count, 0))
// Each part is a real slice with softly rounded corners, so one single task still looks like a slice.
const OUT = 46
const IN = 36
const point = (r: number, turn: number) => `${(50 + r * Math.sin(turn)).toFixed(2)} ${(50 - r * Math.cos(turn)).toFixed(2)}`
const arcs = computed(() => {
  const shown = props.parts.filter((p) => p.count)
  let from = 0
  return shown.map((p) => {
    const size = (p.count / total.value) * 2 * Math.PI
    const gap = Math.min(0.11, size * 0.4)
    const a = from + gap / 2
    const b = from + size - gap / 2
    const big = b - a > Math.PI ? 1 : 0
    from += size
    return { ...p, d: `M${point(OUT, a)}A${OUT} ${OUT} 0 ${big} 1 ${point(OUT, b)}L${point(IN, b)}A${IN} ${IN} 0 ${big} 0 ${point(IN, a)}Z` }
  })
})
// Every state has its own sign, so the colours are never the only difference.
const SIGNS: Record<string, any> = { graded: Check, submitted: Clock3, open: Pencil, overdue: TriangleAlert }
const at = ref<string | null>(null)
const middle = computed(() => props.parts.find((p) => p.key === at.value && p.count))
</script>

<template>
  <div class="flex min-w-0 flex-1 flex-col items-center justify-center gap-4 sm:flex-row sm:gap-5 md:flex-col md:gap-4 2xl:flex-row" data-work-ring>
    <div class="relative size-40 shrink-0" aria-hidden="true">
      <svg viewBox="0 0 100 100" class="size-full">
        <circle cx="50" cy="50" r="41" fill="none" stroke="var(--d-raised)" stroke-width="12" />
        <circle v-if="arcs.length === 1" cx="50" cy="50" r="41" fill="none" stroke-width="12" :style="{ stroke: arcs[0].colour }" />
        <template v-else>
          <path v-for="a in arcs" :key="a.key" :d="a.d" :style="{ fill: a.colour, stroke: a.colour }" stroke-width="2" stroke-linejoin="round" :opacity="middle && middle.key !== a.key ? .35 : 1" @pointerenter="at = a.key" @pointerleave="at = null" />
        </template>
      </svg>
      <p class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
        <span class="text-[32px] font-light leading-none tabular-nums text-(color:--d-ink)"><template v-if="done === null">–</template><template v-else>{{ middle ? middle.count : done }}<span class="text-lg text-(color:--d-muted)">/{{ total }}</span></template></span>
        <span class="mt-1.5 max-w-24 text-xs leading-normal text-(color:--d-muted)">{{ middle ? middle.name : centre }}</span>
      </p>
    </div>
    <p v-if="!total" class="text-center text-sm leading-relaxed text-(color:--d-muted)">{{ empty }}</p>
    <ul v-else class="grid w-full min-w-0 gap-1.5 text-sm leading-relaxed">
      <li v-for="p in parts" :key="p.key" class="flex items-center gap-2.5" @pointerenter="at = p.key" @pointerleave="at = null">
        <span class="grid size-7 shrink-0 place-items-center rounded-full" :style="{ color: p.colour, background: `color-mix(in srgb, ${p.colour} 18%, transparent)` }" aria-hidden="true"><component :is="SIGNS[p.key]" class="size-4" :stroke-width="2.4" /></span>
        <span class="min-w-0 flex-1" :class="p.count ? 'text-(color:--d-ink)' : 'text-(color:--d-muted)'">{{ p.name }}</span>
        <span class="text-lg leading-normal tabular-nums" :class="p.count ? 'text-(color:--d-ink)' : 'text-(color:--d-muted)'">{{ p.count }}</span>
      </li>
    </ul>
  </div>
</template>
