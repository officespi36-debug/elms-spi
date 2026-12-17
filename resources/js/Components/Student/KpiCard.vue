<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { TrendingDown, TrendingUp } from 'lucide-vue-next'
import KpiIcon, { type KpiIconName } from '@/Components/Student/KpiIcon.vue'

const props = defineProps<{
  name: KpiIconName
  label: string
  value: string | number
  caption: string
  href: string
  // Signed change such as "+51%" or "-4%"
  trend?: string | null
  // Short alert next to the number, e.g. "1 urgent"
  alert?: string | null
  prefetch?: boolean
}>()

// Flat paint, one colour per card. All eight sit at a similar depth so white text reads the same on each.
const COLORS: Record<KpiIconName, string> = {
  enrolled: '#0b7a4f',
  in_progress: '#2459d8',
  completed: '#0b7480',
  study_time: '#c4460c',
  quiz: '#6b3fd9',
  certificates: '#a65c00',
  streak: '#0a6cad',
  upcoming: '#c9264f',
}

const trendDown = computed(() => /^[-\u2212]/.test(props.trend || ''))
const trendText = computed(() => (props.trend || '').replace(/^[+\-\u2212]/, ''))

// "47h 37m" -> [{ n: '47', u: 'h' }, { n: '37', u: 'm' }] so units can be drawn smaller than the numbers.
const parts = computed(() => {
  const raw = String(props.value ?? '')
  const found = [...raw.matchAll(/(\d+(?:[.,]\d+)?)\s*([^\d\s]*)/g)]
  return found.length ? found.map((m) => ({ n: m[1], u: m[2] })) : [{ n: raw, u: '' }]
})
</script>

<template>
  <Link
    :href="href"
    :prefetch="prefetch"
    cache-for="3m"
    :style="{ '--kpi': COLORS[name] }"
    class="nav-motion relative flex flex-col min-h-[116px] sm:min-h-[124px] rounded-2xl p-3.5 sm:px-[18px] sm:py-4 text-white bg-[var(--kpi)] hover:bg-[color-mix(in_oklab,var(--kpi),black_14%)] active:bg-[color-mix(in_oklab,var(--kpi),black_22%)] shadow-[0_1px_2px_rgba(15,23,42,0.12)] dark:shadow-none transition-[background-color] duration-200 ease-out focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#7045F5]"
  >
    <div class="flex items-start justify-between gap-2">
      <p class="min-w-0 text-[13px] sm:text-sm font-medium leading-[1.55] text-white line-clamp-2">{{ label }}</p>
      <KpiIcon :name="name" class="shrink-0 w-8 h-8 sm:w-10 sm:h-10" />
    </div>

    <div class="mt-auto pt-1 flex items-center flex-wrap gap-x-2 sm:gap-x-3 gap-y-1">
      <!-- Fixed height: units never push a number off the line its neighbours sit on. -->
      <p class="flex items-baseline h-[25px] sm:h-8 gap-1.5 sm:gap-2 leading-none tabular-nums whitespace-nowrap">
        <span v-for="(part, i) in parts" :key="i" class="inline-flex items-baseline gap-0.5 sm:gap-[3px]">
          <span class="font-inter text-[25px] sm:text-[32px] font-semibold tracking-[-0.02em]">{{ part.n }}</span>
          <span v-if="part.u" class="text-[13px] sm:text-base font-medium">{{ part.u }}</span>
        </span>
      </p>
      <span v-if="trend" class="inline-flex items-center gap-0.5 sm:gap-1 text-xs sm:text-[13px] font-semibold font-inter tabular-nums">
        <component :is="trendDown ? TrendingDown : TrendingUp" class="w-3.5 h-3.5 sm:w-4 sm:h-4" :stroke-width="2.5" aria-hidden="true" />
        <span class="sr-only">{{ trendDown ? '−' : '+' }}</span>{{ trendText }}
      </span>
      <span v-if="alert" class="inline-flex items-center h-[22px] px-2 rounded-md bg-white text-[var(--kpi)] text-[11.5px] font-semibold whitespace-nowrap">{{ alert }}</span>
    </div>

    <p class="mt-1.5 text-[11.5px] sm:text-[12.5px] leading-[1.55] text-white/95 line-clamp-2 sm:line-clamp-1">{{ caption }}</p>
  </Link>
</template>
