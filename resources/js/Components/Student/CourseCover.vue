<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import CourseMark from './CourseMark.vue'

// A course poster: the English title set large beside the course's own picture.
// The title is repeated as text on the card, so the poster is hidden from screen readers.
const props = defineProps<{ title: string; major?: string | null; image?: string | null }>()

const failed = ref(false)
watch(() => props.image, () => { failed.value = false })

// "Introduction to | Social Work", "Plant Science | Fundamentals"
const parts = computed(() => {
  const title = props.title.trim()
  const m = title.match(/^(.+?\s(?:with|to|and|for|of|&))\s+(.+)$/i) || title.match(/^(.+)\s+(\S+)$/)
  return m ? [m[1], m[2]] : [title, '']
})
const size = computed(() => {
  const n = props.title.length
  return n <= 18 ? '10.5cqw' : n <= 28 ? '8.8cqw' : '7.4cqw'
})
</script>

<template>
  <span class="cover relative block aspect-video overflow-hidden" aria-hidden="true">
    <span class="cover-photo absolute inset-y-0 right-0 w-[72%]">
      <img v-if="image && !failed" :src="image" alt="" loading="lazy" decoding="async" class="nav-motion size-full object-cover transition-[filter] duration-300" @error="failed = true" />
      <span v-else class="grid size-full place-items-center pl-[30%]"><CourseMark :title="title" :major="major" class="size-[34cqw]" /></span>
    </span>
    <span class="cover-text absolute left-[6%] top-[9%] flex w-[66%] flex-col">
      <span class="flex items-center gap-[1.6cqw] text-[3.6cqw] font-medium leading-normal text-white/80">
        <img :src="'/images/elms-logo.svg'" alt="" class="size-[5.4cqw] rounded-full" />
        <span class="truncate">{{ major || 'E-LMS' }}</span>
      </span>
      <span class="mt-[2.4cqw] font-bold leading-[1.12] tracking-[-0.02em] line-clamp-4" :style="{ fontSize: size }">
        <span class="text-[#f4f3f1]">{{ parts[0] }}</span>{{ ' ' }}<span class="text-[#ff7f59]">{{ parts[1] }}</span>
      </span>
    </span>
  </span>
</template>

<style scoped>
.cover {
  container-type: inline-size;
  background: radial-gradient(60% 90% at 85% 40%, #6b2412, transparent), #150e0d;
}
.cover-photo {
  isolation: isolate;
  mask-image: linear-gradient(to right, transparent 4%, #0009 55%, #000 88%);
}
.cover-photo img { background: #222; filter: grayscale(1) brightness(.85) contrast(1.25); }
.cover-photo:has(> img)::after {
  content: '';
  position: absolute;
  inset: 0;
  background: #f26a3d;
  mix-blend-mode: multiply;
  transition: opacity .3s;
}
/* At night the poster melts into its card. */
html.dark .cover::after {
  content: '';
  position: absolute;
  inset: 55% 0 0;
  background: linear-gradient(to bottom, transparent, var(--d-panel));
}
.cover-text { z-index: 1; text-shadow: 0 1px 10px #150e0d, 0 0 3px #150e0d; }
</style>
