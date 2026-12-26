<script setup lang="ts">
import { computed } from 'vue'

// Course progress as one piece per lesson; beyond 24 lessons, one continuous bar.
const props = defineProps<{ done: number; total: number; percent: number; label: string }>()
const pieces = computed(() => (props.total > 0 && props.total <= 24 ? props.total : 0))
</script>

<template>
  <div role="progressbar" :aria-valuenow="percent" aria-valuemin="0" aria-valuemax="100" :aria-label="label" class="flex h-1.5 gap-1">
    <template v-if="pieces"><span v-for="n in pieces" :key="n" class="flex-1 rounded-full" :class="n <= done ? 'bg-(--d-done)' : n === done + 1 ? 'bg-(--d-accent)' : 'bg-(--d-line-strong)/60'"></span></template>
    <span v-else class="flex-1 overflow-hidden rounded-full bg-(--d-line-strong)/60"><span class="block h-full rounded-full" :class="percent >= 100 ? 'bg-(--d-done)' : 'bg-(--d-accent)'" :style="{ width: percent + '%' }"></span></span>
  </div>
</template>
