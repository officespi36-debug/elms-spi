<script setup lang="ts">
import { Play } from 'lucide-vue-next'
import CourseCover from '@/Components/Student/CourseCover.vue'
import type { LibraryEntry } from './library'

// The poster of the course a video belongs to, with a play button.
defineProps<{ item: LibraryEntry; program?: string }>()
</script>

<template>
  <span class="relative block" aria-hidden="true">
    <CourseCover :title="item.course?.title ?? item.title" :major="program" :image="item.course?.image" />
    <span class="play nav-motion absolute bottom-3 right-3 grid size-11 place-items-center rounded-full bg-white text-[#16181d] transition-transform"><Play class="ml-0.5 size-5" fill="currentColor" /></span>
  </span>
</template>
