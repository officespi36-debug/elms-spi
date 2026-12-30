<script setup lang="ts">
import NavIcon from './NavIcon.vue'

// A page with nothing to show yet: what goes here, and the one thing to do now (slot).
defineProps<{ icon: string; title: string; text?: string }>()
</script>

<template>
  <section class="flex flex-col items-center rounded-[24px] border border-(color:--d-line) bg-(--d-panel) px-6 py-14 text-center">
    <NavIcon :name="icon" class="size-14" />
    <h2 class="mt-4 text-lg font-semibold leading-[1.7] text-(color:--d-ink)">{{ title }}</h2>
    <p v-if="text" class="mt-1 max-w-md text-[15px] leading-relaxed text-(color:--d-muted)">{{ text }}</p>
    <div class="mt-5 empty:hidden"><slot /></div>
  </section>
</template>
