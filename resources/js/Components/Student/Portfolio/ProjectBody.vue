<script setup lang="ts">
// What a project holds: its text, link, pictures and files.
import { computed } from 'vue'
import { Download, ExternalLink } from 'lucide-vue-next'
import { t } from '@/Components/Student/Lab/work'
import { fileGlyph, sizeOf, type Project } from './project'

const props = defineProps<{ project: Project }>()
const pictures = computed(() => props.project.attachments.filter(file => file.picture))
const files = computed(() => props.project.attachments.filter(file => !file.picture))
</script>

<template>
  <div class="space-y-6">
    <p v-if="project.description" class="whitespace-pre-wrap text-[16px] leading-[1.85] [overflow-wrap:anywhere]" data-description>{{ project.description }}</p>
    <a v-if="project.link_url" :href="project.link_url" target="_blank" rel="noopener noreferrer nofollow" class="dash-outline h-11 max-w-full px-5 text-sm"><ExternalLink class="size-4 shrink-0" aria-hidden="true" /><span class="truncate">{{ project.link_url.replace(/^https?:\/\//, '') }}</span></a>
    <ul v-if="pictures.length" class="grid gap-4" :class="pictures.length > 1 && 'sm:grid-cols-2'"><li v-for="file in pictures" :key="file.id" class="overflow-hidden rounded-[14px] border border-(--d-line) bg-(--d-raised)/50"><a :href="file.url" target="_blank" rel="noopener"><img :src="file.url" :alt="file.name" loading="lazy" class="mx-auto max-h-[560px] w-full object-contain" /></a></li></ul>
    <ul v-if="files.length" class="divide-y divide-(--d-line) overflow-hidden rounded-[14px] border border-(--d-line)" data-files>
      <li v-for="file in files" :key="file.id" class="flex min-w-0 items-center gap-3.5 px-4 py-3"><img :src="fileGlyph(file.name)" alt="" width="30" height="30" class="size-[30px] shrink-0" /><span class="min-w-0 flex-1"><span class="block truncate text-[15px] leading-relaxed">{{ file.name }}</span><span class="block text-[13px] leading-snug tabular-nums text-(color:--d-muted)">{{ sizeOf(file.size) }}</span></span>
        <a v-if="file.pdf" :href="file.url" target="_blank" rel="noopener" class="grid size-10 shrink-0 place-items-center rounded-xl text-(color:--d-muted) hover:text-(color:--d-ink)" :aria-label="`${t('បើក', 'Open')} ${file.name}`"><ExternalLink class="size-[18px]" aria-hidden="true" /></a>
        <a :href="`${file.url}?download=1`" class="grid size-10 shrink-0 place-items-center rounded-xl text-(color:--d-muted) hover:text-(color:--d-ink)" :aria-label="`${t('ទាញយក', 'Download')} ${file.name}`"><Download class="size-[18px]" aria-hidden="true" /></a>
      </li>
    </ul>
  </div>
</template>
