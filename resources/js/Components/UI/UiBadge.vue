<script setup lang="ts">
// Short status label. Always text (and an optional icon), never colour alone.
import type { Component } from 'vue'

withDefaults(defineProps<{
  tone?: 'neutral' | 'primary' | 'success' | 'warning' | 'danger' | 'info'
  icon?: Component | null
}>(), { tone: 'neutral', icon: null })
</script>

<template>
  <span
    :class="[
      // min-height and a real line-height, so Khmer vowels and subscripts are never clipped
      'inline-flex items-center gap-1 min-h-6 px-2 py-px rounded-full text-caption leading-[1.6] font-medium whitespace-nowrap shrink-0',
      {
        neutral: 'bg-surface-2 text-fg-secondary',
        primary: 'bg-primary-soft text-primary',
        success: 'bg-success-soft text-success',
        warning: 'bg-warning-soft text-warning',
        danger: 'bg-danger-soft text-danger',
        info: 'bg-info-soft text-info',
      }[tone],
    ]"
  >
    <component :is="icon" v-if="icon" class="w-3.5 h-3.5 shrink-0" :stroke-width="2.4" aria-hidden="true" />
    <slot />
  </span>
</template>
