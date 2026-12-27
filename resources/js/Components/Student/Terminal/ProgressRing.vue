<script setup lang="ts">
defineProps<{ value: number; icon: string }>()
</script>

<template>
  <span class="relative grid size-14 shrink-0 place-items-center">
    <svg viewBox="0 0 56 56" class="absolute inset-0 -rotate-90" fill="none" stroke-width="3" aria-hidden="true"><circle cx="28" cy="28" r="26" stroke="var(--d-line)" /><circle v-if="value" cx="28" cy="28" r="26" stroke="var(--d-done)" stroke-linecap="round" pathLength="100" :stroke-dasharray="`${value} 100`" /></svg>
    <img :src="icon" alt="" width="28" height="28" class="size-7" />
  </span>
</template>
