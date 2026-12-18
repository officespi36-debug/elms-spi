<script setup lang="ts">
// A surface with one border style. `hero` is the only card with the 16px radius.
// With a title it becomes a labelled region; `action` is a quiet link on the right of the title.
import { useId } from 'vue'
import { Link } from '@inertiajs/vue3'

withDefaults(defineProps<{
  title?: string
  subtitle?: string
  as?: string
  hero?: boolean
  padded?: boolean
  headingLevel?: 2 | 3
  actionLabel?: string
  actionHref?: string
  /** Off for pages that record something when opened (lesson, quiz attempt, AI chat) */
  actionPrefetch?: boolean
}>(), { as: 'section', hero: false, padded: true, headingLevel: 2, actionPrefetch: true })

const headingId = useId()
</script>

<template>
  <component
    :is="as"
    :aria-labelledby="title ? headingId : undefined"
    :class="[
      'bg-surface border border-border shadow-card min-w-0',
      hero ? 'rounded-hero' : 'rounded-card',
      padded ? 'p-4 sm:p-5' : '',
    ]"
  >
    <header v-if="title || $slots.header" class="flex items-start justify-between gap-3 mb-3">
      <slot name="header">
        <div class="min-w-0">
          <component :is="`h${headingLevel}`" :id="headingId" class="text-body font-semibold leading-[1.5] text-fg">{{ title }}</component>
          <p v-if="subtitle" class="text-caption text-fg-muted">{{ subtitle }}</p>
        </div>
      </slot>
      <slot name="action">
        <Link
          v-if="actionLabel && actionHref"
          :href="actionHref"
          :prefetch="actionPrefetch ? 'hover' : false"
          :cache-for="actionPrefetch ? '30s' : undefined"
          class="shrink-0 inline-flex items-center min-h-11 -my-2.5 -mr-1 px-1 rounded-control text-label font-semibold text-primary hover:underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-primary"
        >{{ actionLabel }}</Link>
      </slot>
    </header>
    <slot />
  </component>
</template>
