<script setup lang="ts">
// One figure in a quiet stats strip: small neutral icon, label, value, and a trend that
// names what it is compared with ("+51% vs previous 7 days"). Up/down is shown with an
// arrow and a sign as well as colour.
import { computed, type Component } from 'vue'
import { Link } from '@inertiajs/vue3'
import { TrendingDown, TrendingUp } from 'lucide-vue-next'
import { parseTrend } from '@/utils/format'

const props = defineProps<{
  icon: Component
  label: string
  value: string
  /** Small unit after the value, e.g. "days" */
  unit?: string
  /** Raw trend text from the server, e.g. "+51% vs last period" */
  trend?: string | null
  /** What the trend compares with, in the current language */
  comparison?: string
  /** Shown when there is no trend */
  note?: string
  href?: string
  /** Read by screen readers for the trend, e.g. "up 51% from the previous 7 days" */
  trendLabel?: (up: boolean, text: string) => string
}>()

const t = computed(() => parseTrend(props.trend))
</script>

<template>
  <component
    :is="href ? Link : 'div'"
    v-bind="href ? { href, prefetch: 'hover', cacheFor: '30s' } : {}"
    :class="[
      'group flex items-start gap-3 min-w-0 p-3 sm:p-4 rounded-card',
      href ? 'hover:bg-hover focus-visible:outline-2 focus-visible:outline-primary focus-visible:-outline-offset-2' : '',
    ]"
  >
    <span class="flex items-center justify-center w-9 h-9 rounded-control bg-surface-2 text-fg-secondary shrink-0" aria-hidden="true">
      <component :is="icon" class="w-[18px] h-[18px]" :stroke-width="2" />
    </span>
    <span class="min-w-0 flex-1">
      <span class="block text-caption text-fg-muted truncate">{{ label }}</span>
      <span class="flex items-baseline gap-1 mt-0.5 text-title leading-[1.4] font-semibold text-fg tabular-nums whitespace-nowrap">
        {{ value }}<span v-if="unit" class="text-label font-medium text-fg-secondary">{{ unit }}</span>
      </span>
      <span v-if="t" class="flex flex-wrap items-center gap-x-1.5 mt-0.5 text-caption">
        <span :class="['inline-flex items-center gap-0.5 font-semibold tabular-nums', t.up ? 'text-success' : 'text-danger']">
          <component :is="t.up ? TrendingUp : TrendingDown" class="w-3.5 h-3.5" :stroke-width="2.4" aria-hidden="true" />
          <span :aria-hidden="trendLabel ? 'true' : undefined">{{ t.text }}</span>
          <span v-if="trendLabel" class="sr-only">{{ trendLabel(t.up, t.text) }}</span>
        </span>
        <span v-if="comparison" class="text-fg-muted">{{ comparison }}</span>
      </span>
      <span v-else-if="note" class="block mt-0.5 text-caption text-fg-muted line-clamp-2">{{ note }}</span>
    </span>
  </component>
</template>
