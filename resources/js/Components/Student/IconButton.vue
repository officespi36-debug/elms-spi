<script setup lang="ts">
import type { Component } from 'vue'
import { Link } from '@inertiajs/vue3'
import { LoaderCircle } from 'lucide-vue-next'

// Ghost icon button: no border, background on hover only. `label` is the tooltip and the accessible name.
withDefaults(defineProps<{
  icon: Component
  label: string
  href?: string
  // 'nav' sits on the navy sidebar
  tone?: 'default' | 'danger' | 'nav'
  // Stays highlighted while its menu is open
  active?: boolean
  // Small accent dot: something new is waiting
  dot?: boolean
  loading?: boolean
  disabled?: boolean
}>(), { href: undefined, tone: 'default' })

const TONES = {
  default: ['text-ink-soft hover:bg-fill hover:text-ink active:bg-fill-strong', 'bg-fill text-ink'],
  danger: ['text-ink-muted hover:bg-danger-soft hover:text-danger', 'bg-danger-soft text-danger'],
  nav: ['text-nav-ink-muted hover:bg-nav-hover hover:text-nav-ink active:bg-nav-active', 'bg-nav-active text-nav-ink'],
}
</script>

<template>
  <component
    :is="href ? Link : 'button'"
    :href="href"
    :type="href ? undefined : 'button'"
    :title="label"
    :aria-label="label"
    :aria-busy="loading || undefined"
    :disabled="href ? undefined : disabled || loading"
    :class="[
      'ds relative inline-flex size-control shrink-0 items-center justify-center rounded-control transition-colors duration-hover ease-ui pointer-coarse:size-10',
      disabled ? 'pointer-events-none text-ink-disabled' : TONES[tone][active ? 1 : 0],
      tone === 'nav' && '[--ds-ring:var(--ds-nav-accent)]',
    ]"
  >
    <LoaderCircle v-if="loading" class="animate-spin" aria-hidden="true" />
    <component :is="icon" v-else aria-hidden="true" />
    <span
      v-if="dot"
      :class="['absolute right-2 top-2 size-2 rounded-full ring-2', tone === 'nav' ? 'bg-nav-accent ring-nav' : 'bg-accent ring-surface']"
      aria-hidden="true"
    ></span>
  </component>
</template>
