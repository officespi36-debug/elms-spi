<script setup lang="ts">
import { computed } from 'vue'
import { levelName, type Level } from './skill'

const props = defineProps<{ level: Level }>()
const bars = computed(() => ({ easy: 1, medium: 2, hard: 3 })[props.level])
</script>

<template>
  <span class="inline-flex items-center gap-2 whitespace-nowrap" :class="level">
    <span class="flex items-end gap-[3px]" aria-hidden="true"><span v-for="n in 3" :key="n" class="w-1 rounded-full" :class="n <= bars ? 'on' : 'bg-(--d-line-strong) opacity-60'" :style="{ height: `${3 + n * 3}px` }" /></span>
    {{ levelName(level) }}
  </span>
</template>

<style scoped>
.on { background: var(--mark); }
.easy { --mark: #1f9d62; }
.medium { --mark: #d9860a; }
.hard { --mark: #dc3b4f; }
html.dark .easy { --mark: #5fd39a; }
html.dark .medium { --mark: #ffb547; }
html.dark .hard { --mark: #ff7a8a; }
</style>
