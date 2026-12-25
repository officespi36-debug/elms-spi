<script setup lang="ts">
import { Link } from '@inertiajs/vue3'

// Dashboard card: flat panel, hairline edge, a light title and one outlined link.
// Colours come from the --d-* tokens that .dashboard-shell sets in app.css.
withDefaults(
  defineProps<{ title: string; href?: string; hrefLabel?: string }>(),
  { href: '', hrefLabel: '' }
)
</script>

<template>
  <section class="flex min-w-0 flex-col rounded-[14px] border border-(color:--d-line) bg-(--d-panel) p-5 sm:p-7">
    <header class="mb-5 flex min-h-9 items-center justify-between gap-4">
      <h2 class="min-w-0 text-lg font-normal leading-normal text-(color:--d-ink) sm:text-xl">{{ title }}</h2>
      <div class="flex shrink-0 items-center gap-2">
        <slot name="actions" />
        <Link v-if="href" :href="href" prefetch cache-for="30s" class="dash-outline h-9 px-4 text-[13px]">{{ hrefLabel || title }}</Link>
      </div>
    </header>
    <div class="flex flex-1 flex-col"><slot /></div>
  </section>
</template>
