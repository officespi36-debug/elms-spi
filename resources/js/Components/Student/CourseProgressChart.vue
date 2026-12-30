<script setup lang="ts">
import { Link } from '@inertiajs/vue3'

// One bar per course, 0-100 %. Plain HTML, so the bars always fit the card: the chart library
// drew them past its edge after the window changed size.
defineProps<{
  courses: Array<{ id: number; name: string; progress: number; done: number; total: number; href: string }>
  lang: 'km' | 'en'
}>()
</script>

<template>
  <!-- A phone has no room for the names beside the bars, so there each name sits above its own bar. -->
  <ul class="flex flex-1 flex-col justify-around gap-3 sm:gap-1.5" data-course-bars>
    <li v-for="c in courses" :key="c.id" class="min-w-0">
      <Link
        :href="c.href"
        :title="`${c.name}: ${c.done}/${c.total} ${lang === 'km' ? 'មេរៀន' : 'lessons'}`"
        class="grid min-h-11 grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-2 rounded-2xl text-[14px] leading-relaxed text-(color:--d-ink) focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-(color:--d-accent) sm:min-h-10 sm:grid-cols-[minmax(0,2fr)_minmax(0,3fr)_3rem]"
      >
        <span class="min-w-0 line-clamp-2 sm:line-clamp-1">{{ c.name }}</span>
        <span class="text-right tabular-nums sm:order-last">{{ c.progress }}%</span>
        <span class="col-span-2 block h-2 overflow-hidden rounded-full bg-(--d-raised) sm:col-span-1 sm:h-2.5" aria-hidden="true">
          <span class="block h-full rounded-full" :class="c.progress === 100 ? 'bg-(--d-done)' : 'bg-(--d-accent)'" :style="{ width: Math.min(100, Math.max(0, c.progress)) + '%' }"></span>
        </span>
      </Link>
    </li>
  </ul>
</template>
