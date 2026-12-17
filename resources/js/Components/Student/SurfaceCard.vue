<script setup lang="ts">
import AppButton from '@/Components/Student/AppButton.vue'

// A dashboard section: neutral surface, one border, a title row, then content.
defineProps<{
  title: string
  href?: string
  hrefLabel?: string
}>()
</script>

<template>
  <section class="ds flex min-w-0 flex-col rounded-card border border-line bg-surface p-4 sm:p-5">
    <header class="-mt-1 mb-2 flex min-h-control items-center justify-between gap-3">
      <h2 class="min-w-0 truncate text-lead">{{ title }}</h2>
      <div class="-mr-2 flex shrink-0 items-center gap-1">
        <slot name="actions" />
        <AppButton v-if="href" variant="ghost" :href="href">{{ hrefLabel }}</AppButton>
      </div>
    </header>
    <slot />
  </section>
</template>
