<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import CourseMark from './CourseMark.vue'

// One column per course, 0-100 %. The course's logo stands under it; the table below names them.
defineProps<{ courses: Array<{ id: number; title: string; type: string; name: string; progress: number; done: number; total: number; href: string }>; km: boolean }>()
</script>

<template>
  <ul class="flex min-h-52 flex-1 items-stretch" data-course-columns>
    <li v-for="c in courses" :key="c.id" class="flex min-w-0 flex-1">
      <Link
        :href="c.href"
        :aria-label="`${c.name}: ${c.progress}%, ${c.done}/${c.total} ${km ? 'មេរៀន' : 'lessons'}`"
        :title="c.name"
        :data-tip-note="`${c.done}/${c.total} ${km ? 'មេរៀន' : 'lessons'}`"
        class="group flex min-w-0 flex-1 flex-col items-center rounded-xl pb-1"
      >
        <span class="text-sm leading-relaxed tabular-nums text-(color:--d-ink)">{{ c.progress }}%</span>
        <span class="relative mt-1 w-5 flex-1 overflow-hidden rounded-t-[4px] bg-(--d-raised) sm:w-6">
          <span class="absolute inset-x-0 bottom-0 rounded-t-[4px]" :style="{ height: Math.min(100, Math.max(0, c.progress)) + '%', background: c.progress === 100 ? 'var(--c-green)' : 'var(--c-orange)' }"></span>
        </span>
        <span class="h-px w-full bg-(--d-line-strong)"></span>
        <CourseMark :title="c.title" :type="c.type" class="mt-2.5 size-7" />
      </Link>
    </li>
  </ul>
</template>
