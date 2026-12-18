<script setup lang="ts">
// The one button. A link when `href` is set (Inertia), a <button> otherwise.
// primary: the page's single main action. secondary: outlined. ghost: quiet, inside toolbars.
// Heights: md 44px (touch target), lg 48px, sm 36px on mouse screens / 44px on touch screens.
import { computed, type Component } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Loader2 } from 'lucide-vue-next'

const props = withDefaults(defineProps<{
  variant?: 'primary' | 'secondary' | 'ghost' | 'danger'
  size?: 'sm' | 'md' | 'lg'
  href?: string | null
  type?: 'button' | 'submit' | 'reset'
  disabled?: boolean
  loading?: boolean
  block?: boolean
  icon?: Component | null
  iconRight?: Component | null
  prefetch?: boolean
  /** Shown to screen readers while loading */
  loadingLabel?: string
}>(), { variant: 'secondary', size: 'md', type: 'button', href: null, icon: null, iconRight: null })

const emit = defineEmits<{ click: [event: MouseEvent] }>()

const inactive = computed(() => props.disabled || props.loading)

const classes = computed(() => [
  'ds-focus inline-flex items-center justify-center gap-2 shrink-0 whitespace-nowrap select-none font-semibold rounded-control',
  'transition-transform duration-150 ease-ds active:scale-[0.98] motion-reduce:active:scale-100',
  'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary',
  {
    sm: 'h-9 pointer-coarse:h-11 px-3 text-label',
    md: 'h-11 px-4 text-label',
    lg: 'h-12 px-6 text-body',
  }[props.size],
  {
    primary: 'bg-primary text-on-primary hover:bg-primary-hover active:bg-primary-active',
    secondary: 'bg-surface text-fg border border-border-strong hover:bg-hover active:bg-surface-2',
    ghost: 'text-fg-secondary hover:bg-hover hover:text-fg active:bg-surface-2',
    danger: 'bg-danger text-on-primary hover:opacity-90',
  }[props.variant],
  props.block ? 'w-full' : '',
  inactive.value ? 'pointer-events-none opacity-55 active:scale-100' : 'cursor-pointer',
])

const iconSize = computed(() => (props.size === 'lg' ? 'w-5 h-5' : 'w-[18px] h-[18px]'))

const onClick = (event: MouseEvent) => {
  if (inactive.value) {
    event.preventDefault()
    return
  }
  emit('click', event)
}
</script>

<template>
  <Link
    v-if="href && !inactive"
    :href="href"
    :prefetch="prefetch ? 'hover' : false"
    :cache-for="prefetch ? '30s' : undefined"
    :class="classes"
    @click="onClick"
  >
    <component :is="icon" v-if="icon" :class="iconSize" :stroke-width="2.2" aria-hidden="true" />
    <slot />
    <component :is="iconRight" v-if="iconRight" :class="iconSize" :stroke-width="2.2" aria-hidden="true" />
  </Link>
  <button
    v-else
    :type="type"
    :class="classes"
    :disabled="disabled"
    :aria-disabled="inactive || undefined"
    :aria-busy="loading || undefined"
    @click="onClick"
  >
    <Loader2 v-if="loading" :class="[iconSize, 'animate-spin']" aria-hidden="true" />
    <component :is="icon" v-else-if="icon" :class="iconSize" :stroke-width="2.2" aria-hidden="true" />
    <slot />
    <span v-if="loading && loadingLabel" class="sr-only">{{ loadingLabel }}</span>
    <component :is="iconRight" v-if="iconRight && !loading" :class="iconSize" :stroke-width="2.2" aria-hidden="true" />
  </button>
</template>
