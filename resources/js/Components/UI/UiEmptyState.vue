<script setup lang="ts">
// Empty, error and offline states. Says what happened and what to do next, with one action.
// variant="error" uses role="alert" so screen readers announce it.
import type { Component } from 'vue'
import UiButton from '@/Components/UI/UiButton.vue'

withDefaults(defineProps<{
  icon: Component
  title: string
  description?: string
  actionLabel?: string
  actionHref?: string
  actionIcon?: Component | null
  variant?: 'empty' | 'error'
  compact?: boolean
  busy?: boolean
}>(), { variant: 'empty', compact: false, actionIcon: null, busy: false })

const emit = defineEmits<{ action: [] }>()
</script>

<template>
  <div
    :role="variant === 'error' ? 'alert' : undefined"
    :class="['flex flex-col items-center text-center', compact ? 'py-5 px-3' : 'py-8 px-4']"
  >
    <span
      :class="[
        'flex items-center justify-center w-11 h-11 rounded-card',
        variant === 'error' ? 'bg-danger-soft text-danger' : 'bg-surface-2 text-fg-secondary',
      ]"
      aria-hidden="true"
    >
      <component :is="icon" class="w-5 h-5" :stroke-width="2" />
    </span>
    <p class="mt-3 text-label font-semibold text-fg">{{ title }}</p>
    <p v-if="description" class="mt-1 max-w-sm text-caption text-fg-muted">{{ description }}</p>
    <UiButton
      v-if="actionLabel"
      class="mt-4"
      size="sm"
      variant="secondary"
      :href="actionHref"
      :icon="actionIcon"
      :loading="busy"
      @click="emit('action')"
    >{{ actionLabel }}</UiButton>
  </div>
</template>
