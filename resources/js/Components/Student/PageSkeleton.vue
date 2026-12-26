<script setup lang="ts">
// Shown the moment a student opens a page that is still on its way.
defineProps<{ title?: string }>()
</script>

<template>
  <div aria-busy="true" role="status" data-page-skeleton class="space-y-6">
    <p v-if="title" class="text-2xl font-bold text-slate-900 dark:text-white">{{ title }}</p>
    <div v-else class="bone h-8 w-64 max-w-full"></div>
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
      <div v-for="n in 4" :key="n" class="bone h-28"></div>
    </div>
    <div class="grid gap-5 lg:grid-cols-3">
      <div class="bone h-80 lg:col-span-2"></div>
      <div class="bone h-80"></div>
    </div>
  </div>
</template>

<style scoped>
.bone { border-radius: 14px; background: rgb(148 163 184 / 0.18); animation: bone 1.4s ease-in-out infinite; }
:global(html.dark) .bone { background: rgb(255 255 255 / 0.06); }
@keyframes bone { 50% { opacity: 0.55; } }
</style>
