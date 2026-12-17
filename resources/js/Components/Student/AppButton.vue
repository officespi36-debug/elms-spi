<script setup lang="ts">
import { computed, ref, type Component } from 'vue'
import { Link } from '@inertiajs/vue3'
import { LoaderCircle } from 'lucide-vue-next'

// Text button or link. Use one 'primary' per screen; everything else is 'secondary' or 'ghost'.
const props = withDefaults(defineProps<{
  variant?: 'primary' | 'secondary' | 'ghost'
  href?: string
  type?: 'button' | 'submit'
  icon?: Component
  loading?: boolean
  disabled?: boolean
}>(), { variant: 'secondary', href: undefined, type: 'button', icon: undefined })

// A link shows its own spinner from the click until the next page arrives.
const visiting = ref(false)
const busy = computed(() => props.loading || visiting.value)
const linkProps = computed(() => props.href
  ? { href: props.href, onStart: () => { visiting.value = true }, onFinish: () => { visiting.value = false } }
  : { type: props.type, disabled: props.disabled || busy.value })

const VARIANTS = {
  primary: 'bg-accent text-on-accent hover:bg-accent-hover active:bg-accent-press px-4',
  secondary: 'border border-line bg-surface text-ink hover:bg-fill active:bg-fill-strong px-4',
  ghost: 'text-accent hover:bg-accent-soft active:bg-fill-strong px-2',
}
const DISABLED = {
  primary: 'bg-fill-strong text-ink-disabled px-4',
  secondary: 'border border-line text-ink-disabled px-4',
  ghost: 'text-ink-disabled px-2',
}
</script>

<template>
  <component
    :is="href ? Link : 'button'"
    v-bind="linkProps"
    :aria-busy="busy || undefined"
    :class="[
      'ds inline-flex h-control items-center justify-center gap-2 whitespace-nowrap rounded-control text-body font-medium transition-colors duration-hover ease-ui pointer-coarse:h-10',
      disabled ? `pointer-events-none ${DISABLED[variant]}` : VARIANTS[variant],
    ]"
  >
    <LoaderCircle v-if="busy" class="animate-spin" aria-hidden="true" />
    <component :is="icon" v-else-if="icon" aria-hidden="true" />
    <slot />
  </component>
</template>
