<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowRight } from 'lucide-vue-next'
import { glyph, say, t, when } from '@/Components/Student/Lab/work'
import ProjectStatus from './ProjectStatus.vue'
import { editable, type Card, type Shown } from './project'

const props = defineProps<{ project: Card; show?: Shown }>()
const href = computed(() => `/student/portfolio/${props.project.id}${!props.show && editable(props.project.status) ? '/edit' : ''}`)
</script>

<template>
  <li class="edge-light nav-motion relative flex min-w-0 flex-col overflow-hidden rounded-[18px] border border-(--d-line) bg-(--d-panel)" :data-project="project.id">
    <div class="grid aspect-[16/9] place-items-center overflow-hidden border-b border-(--d-line) bg-(--d-raised)/50"><img v-if="project.cover" :src="project.cover" alt="" loading="lazy" class="size-full object-cover" /><img v-else :src="glyph('portfolio')" alt="" width="64" height="64" class="size-16" /></div>
    <div class="flex flex-1 flex-col p-5">
      <h3 class="edge-title truncate text-[17px] font-medium leading-relaxed" :title="project.title"><Link :href="href" class="after:absolute after:inset-0 after:z-[1]">{{ project.title }}</Link></h3>
      <p class="line-clamp-2 min-h-[3.2em] text-[15px] leading-[1.6] text-(color:--d-muted) [overflow-wrap:anywhere]">{{ project.summary || say(project.course) || t('មិនទាន់មានសេចក្តីសង្ខេប', 'No summary yet') }}</p>
      <p class="mt-4 flex items-center justify-between gap-3 border-t border-(--d-line) pt-3.5 text-sm">
        <span v-if="show" class="min-w-0 truncate">{{ show.mine ? t('គម្រោងរបស់ខ្ញុំ', 'My project') : say(show.by) }}</span>
        <ProjectStatus v-else :status="project.status" />
        <span class="ml-auto truncate text-[13px] text-(color:--d-muted)">{{ when(show ? project.reviewed_at : project.updated_at, false) }}</span>
        <ArrowRight class="edge-arrow size-4 shrink-0" aria-hidden="true" />
      </p>
    </div>
  </li>
</template>
