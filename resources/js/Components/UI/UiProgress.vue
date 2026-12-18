<script setup lang="ts">
// A progress bar with an accessible name. The fill grows with transform (scaleX),
// never width, so it stays smooth and cheap.
import { computed } from 'vue'
import { clampPercent } from '@/utils/format'

const props = withDefaults(defineProps<{
  value: number | string | null | undefined
  /** Accessible name, e.g. "Course progress" */
  label: string
  /** Read out instead of "48%" when the number needs words, e.g. "48 percent watched" */
  valueText?: string
  tone?: 'primary' | 'success'
  size?: 'sm' | 'md'
}>(), { tone: 'primary', size: 'md' })

const pct = computed(() => clampPercent(props.value))
</script>

<template>
  <div
    role="progressbar"
    :aria-label="label"
    aria-valuemin="0"
    aria-valuemax="100"
    :aria-valuenow="pct"
    :aria-valuetext="valueText"
    :class="['w-full overflow-hidden rounded-full bg-surface-2', size === 'sm' ? 'h-1.5' : 'h-2']"
  >
    <div
      class="h-full w-full origin-left rounded-full transition-transform duration-200 ease-ds motion-reduce:transition-none"
      :class="tone === 'success' ? 'bg-success' : 'bg-primary'"
      :style="{ transform: `scaleX(${pct / 100})` }"
    ></div>
  </div>
</template>
