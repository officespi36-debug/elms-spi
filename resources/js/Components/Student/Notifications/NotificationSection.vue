<script setup lang="ts">
import type { Component } from 'vue'
import StudentLayout from '@/Layouts/StudentLayout.vue'

// One kind of notification: a page of its own, or a part of the Notifications page (embedded, no layout).
defineProps<{
  embedded?: boolean
  title: string
  subtitle: string
  icon: Component
  count: number
  emptyText: string
}>()
</script>

<template>
  <component :is="embedded ? 'section' : StudentLayout" v-bind="embedded ? {} : { title }">
    <div :class="embedded ? 'space-y-4' : 'space-y-5 pb-12'">
      <header class="flex items-start gap-3">
        <component :is="icon" class="mt-0.5 w-6 h-6 shrink-0 text-[#7045F5] dark:text-violet-300" aria-hidden="true" />
        <div class="min-w-0">
          <component :is="embedded ? 'h2' : 'h1'" :class="[embedded ? 'text-lg' : 'text-xl md:text-2xl', 'font-bold text-slate-900 dark:text-white']">{{ title }}</component>
          <p class="mt-0.5 text-sm text-slate-600 dark:text-slate-300">{{ subtitle }}</p>
        </div>
      </header>

      <p
        v-if="count === 0"
        class="rounded-2xl border border-slate-200 dark:border-student-line bg-white dark:bg-student-panel px-6 py-10 text-center text-sm text-slate-600 dark:text-slate-300"
      >{{ emptyText }}</p>
      <ul v-else role="list" class="space-y-3">
        <slot />
      </ul>
    </div>
  </component>
</template>
