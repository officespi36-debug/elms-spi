<script setup lang="ts">
// Page title block: optional leading slot (avatar/icon), eyebrow, h1, a meta line, and
// actions on the right. Compact by default, so the page's main task stays high.
defineProps<{
  title: string
  eyebrow?: string
  subtitle?: string
}>()
</script>

<template>
  <header class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3">
    <div class="flex items-center gap-3 min-w-0">
      <slot name="leading" />
      <div class="min-w-0">
        <p v-if="eyebrow" class="text-caption text-fg-muted truncate">{{ eyebrow }}</p>
        <h1 class="text-title sm:text-headline font-semibold text-fg leading-[1.45] truncate">{{ title }}</h1>
        <p v-if="subtitle || $slots.meta" class="text-caption text-fg-secondary">
          <slot name="meta">{{ subtitle }}</slot>
        </p>
      </div>
    </div>
    <div v-if="$slots.actions" class="flex items-center gap-2 shrink-0">
      <slot name="actions" />
    </div>
  </header>
</template>
