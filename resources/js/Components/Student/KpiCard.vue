<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { TrendingDown, TrendingUp } from 'lucide-vue-next'
import DashIcon from '@/Components/Student/DashIcon.vue'
import { DASH_HUES, type DashIconName } from '@/Components/Student/dashIcons'

const props = defineProps<{
  name: DashIconName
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
    :style="{ '--kpi-light': DASH_HUES[name].light, '--kpi-dark': DASH_HUES[name].surface, '--kpi-ink': DASH_HUES[name].dark }"
    class="group nav-motion relative isolate overflow-hidden flex flex-col min-h-[116px] sm:min-h-[124px] rounded-2xl p-3.5 sm:px-[18px] sm:py-4 text-white [--kpi:var(--kpi-light)] dark:[--kpi:var(--kpi-dark)] bg-[var(--kpi)] hover:bg-[color-mix(in_oklab,var(--kpi),black_12%)] active:bg-[color-mix(in_oklab,var(--kpi),black_20%)] dark:hover:bg-[color-mix(in_oklab,var(--kpi),white_7%)] dark:active:bg-[color-mix(in_oklab,var(--kpi),white_3%)] shadow-[0_1px_2px_rgba(15,23,42,0.12)] dark:shadow-none transition-[background-color] duration-200 ease-out focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#7045F5]"
  >
    <!-- Decoration, under the text: rings spreading out from the icon and a hairline frame just inside the edge.
         White on the light cards, the topic's bright tint on the deep dark-mode cards. -->
    <span aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 text-white dark:text-[var(--kpi-ink)]">
      <!-- Ring centre = icon centre: mobile (W-30, 30) in a 200px box, sm+ (W-38, 36) in a 240px box. -->
      <svg
        viewBox="0 0 240 240"
        fill="none"
        class="nav-motion absolute -top-[70px] -right-[70px] w-[200px] h-[200px] sm:-top-[84px] sm:-right-[82px] sm:w-[240px] sm:h-[240px] transition-transform duration-500 ease-out group-hover:scale-[1.08]"
      >
        <circle cx="120" cy="120" r="34" fill="currentColor" fill-opacity=".1" />
        <circle cx="120" cy="120" r="54" stroke="currentColor" stroke-opacity=".2" stroke-width="1.5" />
        <circle cx="120" cy="120" r="78" stroke="currentColor" stroke-opacity=".13" stroke-width="1.5" />
        <circle cx="120" cy="120" r="104" stroke="currentColor" stroke-opacity=".07" stroke-width="1.5" />
      </svg>
      <span class="nav-motion absolute inset-[5px] rounded-[12px] border border-current opacity-[.14] dark:opacity-[.16] group-hover:opacity-25 transition-opacity duration-300"></span>
      <!-- Brighter corner on the frame, bottom left, where the eye ends after reading the card. -->
      <span class="absolute left-[5px] bottom-[5px] w-4 h-4 rounded-bl-[12px] border-l-2 border-b-2 border-current opacity-40"></span>
    </span>

    <div class="flex items-start justify-between gap-2">
      <p class="min-w-0 text-[13px] sm:text-sm font-medium leading-[1.55] text-white dark:text-white/90 line-clamp-2">{{ label }}</p>
      <DashIcon :name="name" surface="solid" class="shrink-0 w-8 h-8 sm:w-10 sm:h-10" />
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
      <span v-if="alert" class="inline-flex items-center h-[22px] px-2 rounded-md bg-white text-[var(--kpi)] dark:bg-[var(--kpi-ink)] text-[11.5px] font-semibold whitespace-nowrap">{{ alert }}</span>
    </div>

    <p class="mt-1.5 text-[11.5px] sm:text-[12.5px] leading-[1.55] text-white/95 dark:text-white/80 line-clamp-2 sm:line-clamp-1">{{ caption }}</p>
  </Link>
</template>
