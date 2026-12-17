<script setup lang="ts">
import type { Component } from 'vue'

// Empty or error state of a card: icon, one line, one action (the slot).
withDefaults(defineProps<{
  icon: Component
  text: string
  tone?: 'empty' | 'error'
}>(), { tone: 'empty' })
</script>

<template>
  <div class="ds flex flex-1 flex-col items-center justify-center gap-3 py-6 text-center" :role="tone === 'error' ? 'alert' : undefined">
    <span :class="['flex size-tile items-center justify-center rounded-control', tone === 'error' ? 'bg-danger-soft text-danger' : 'bg-fill text-ink-soft']">
      <component :is="icon" aria-hidden="true" />
    </span>
    <p class="max-w-sm text-body text-ink-muted">{{ text }}</p>
    <slot />
  </div>
</template>
