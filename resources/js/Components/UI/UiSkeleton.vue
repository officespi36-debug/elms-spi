<script setup lang="ts">
// Loading placeholder shaped like the content it stands for. Hidden from screen readers:
// the region that is loading sets aria-busy instead.
withDefaults(defineProps<{
  /** Number of text lines; 0 draws one block of `class` size */
  lines?: number
}>(), { lines: 0 })
</script>

<template>
  <div v-if="lines > 0" class="space-y-2.5" aria-hidden="true">
    <div v-for="n in lines" :key="n" class="ds-skeleton h-3.5" :style="{ width: n === lines && lines > 1 ? '60%' : '100%' }"></div>
  </div>
  <div v-else class="ds-skeleton" aria-hidden="true"></div>
</template>
