<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowRight, BookOpen, Check, ChevronDown, FlaskConical, Lock, Play, Search } from 'lucide-vue-next'
import { useLanguage } from '@/Services/i18n'
import type { SidebarChapter, SidebarLesson } from './outline'

// Progress of the course, its lessons, and the certificate at the end: one panel, beside the lesson or in the phone drawer.
const props = defineProps<{
  chapters: SidebarChapter[]
  currentLessonId: number | string
  currentWatched?: number
  progressPercent: number
  completedCount: number
  totalCount: number
}>()
const emit = defineEmits<{ 'toggle-chapter': [SidebarChapter]; 'toggle-expand-all': []; 'select-lesson': [SidebarLesson]; 'prefetch-lesson': [SidebarLesson] }>()

const { currentLang } = useLanguage()
const km = computed(() => currentLang.value === 'km')
const t = (k: string, e: string) => (km.value ? k : e)
const name = (row: { title: string; kh_title?: string }) => (km.value ? row.kh_title || row.title : row.title)

const search = ref('')
const filled = computed(() => props.chapters.filter(chapter => chapter.lessons?.length))
const shown = computed(() => {
  const words = search.value.trim().toLowerCase()
  if (!words) return filled.value
  return filled.value
    .map(chapter => ({ ...chapter, expanded: true, lessons: chapter.lessons.filter(row => `${row.title} ${row.kh_title ?? ''}`.toLowerCase().includes(words)) }))
    .filter(chapter => chapter.lessons.length)
})
const allOpen = computed(() => filled.value.every(chapter => chapter.expanded))
const percent = computed(() => Math.max(0, Math.min(100, Math.round(props.progressPercent || 0))))
const finished = computed(() => percent.value >= 100)
const left = computed(() => Math.max(0, props.totalCount - props.completedCount))

const isCurrent = (row: SidebarLesson) => row.id === props.currentLessonId
// The open lesson follows the player; the others show what was saved.
const watched = (row: SidebarLesson) => (isCurrent(row) && props.currentWatched != null ? props.currentWatched : Math.min(100, row.percent ?? 0))
const note = (row: SidebarLesson) => {
  const length = /[1-9]/.test(row.duration_formatted || '') ? row.duration_formatted : ''
  const seen = watched(row)
  const state = isCurrent(row) ? t('កំពុងសិក្សា', 'Now studying') : row.is_completed ? t('រៀនចប់', 'Done') : seen > 0 && seen < 100 && !row.is_locked ? t(`មើលបាន ${seen}%`, `${seen}% watched`) : ''
  return [state, length].filter(Boolean).join(' · ')
}
// One piece of the bar for each lesson; a long course gets one plain bar.
const pieces = computed(() => {
  const rows = filled.value.flatMap(chapter => chapter.lessons)
  return rows.length <= 16 ? rows.map(row => ({ id: row.id, done: !!row.is_completed, fill: row.is_completed ? 100 : row.is_locked ? 0 : watched(row) })) : [{ id: 0, done: finished.value, fill: percent.value }]
})
const node = (row: SidebarLesson) =>
  row.is_completed ? 'border-(--d-done) bg-(--d-done) text-(color:--d-panel)'
    : isCurrent(row) ? 'border-(--d-accent-fill) bg-(--d-accent-fill) text-(color:--d-on-accent)'
      : row.is_locked ? 'border-(--d-line-strong) bg-(--d-panel) text-(color:--d-muted)' : 'border-(--d-line-strong) bg-(--d-panel) text-(color:--d-ink)'
</script>

<template>
  <div class="text-(color:--d-ink)">
    <div class="p-5 sm:p-6">
      <div class="flex items-end justify-between gap-4">
        <div class="min-w-0">
          <h2 class="text-lg font-medium leading-relaxed">{{ t('មាតិកាវគ្គសិក្សា', 'Course content') }}</h2>
          <p class="text-sm leading-relaxed text-(color:--d-muted)">{{ t(`រៀនចប់ ${completedCount} ក្នុង ${totalCount} មេរៀន`, `${completedCount} of ${totalCount} lessons done`) }}</p>
        </div>
        <p class="shrink-0 text-[42px] font-light leading-none tabular-nums" :aria-label="t(`រៀនបាន ${percent}%`, `${percent}% complete`)">{{ percent }}<span class="ml-0.5 text-xl" :class="finished ? 'text-(color:--d-done)' : 'text-(color:--d-accent)'">%</span></p>
      </div>
      <div class="mt-5 flex gap-1.5" aria-hidden="true" data-pieces>
        <span v-for="piece in pieces" :key="piece.id" class="h-1.5 flex-1 overflow-hidden rounded-full bg-(--d-line-strong)/60">
          <span class="nav-motion block h-full rounded-full transition-[width] duration-500" :class="piece.done ? 'bg-(--d-done)' : 'bg-(--d-accent)'" :style="{ width: piece.fill + '%' }"></span>
        </span>
      </div>
    </div>

    <div v-if="totalCount >= 6" class="px-5 pb-4 sm:px-6">
      <label class="relative block">
        <span class="sr-only">{{ t('ស្វែងរកមេរៀន', 'Search lessons') }}</span>
        <Search class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-(color:--d-muted)" aria-hidden="true" />
        <input v-model="search" type="search" :placeholder="t('ស្វែងរកមេរៀន', 'Search lessons')" class="h-11 w-full rounded-[10px] border border-(--d-line-strong) bg-transparent pl-9 pr-3 text-sm" />
      </label>
    </div>

    <section v-for="chapter in shown" :key="chapter.id" class="border-t border-(--d-line)">
      <button type="button" :aria-expanded="!!chapter.expanded" class="flex w-full cursor-pointer items-center gap-3 px-5 py-4 text-left sm:px-6" @click="emit('toggle-chapter', chapter)">
        <span class="min-w-0 flex-1 text-[15px] font-medium leading-relaxed">{{ name(chapter) }}</span>
        <span v-if="filled.length > 1" class="text-sm tabular-nums text-(color:--d-muted)">{{ chapter.progress }}</span>
        <ChevronDown class="size-4 shrink-0 text-(color:--d-muted) transition-transform duration-200" :class="chapter.expanded && 'rotate-180'" aria-hidden="true" />
      </button>
      <ul v-show="chapter.expanded" class="px-2 pb-4 sm:px-3">
        <li v-for="(row, i) in chapter.lessons" :key="row.id" class="relative">
          <!-- The line from this lesson to the next one: green once this one is done. -->
          <span v-if="i < chapter.lessons.length - 1" class="absolute -bottom-3 left-[30px] top-12 z-[1] w-0.5 rounded-full" :class="row.is_completed ? 'bg-(--d-done)' : 'bg-(--d-line-strong)/70'" aria-hidden="true"></span>
          <button
            type="button" :data-lesson="row.id" :disabled="row.is_locked" :aria-current="isCurrent(row) ? 'step' : undefined"
            :title="row.is_locked ? t('រៀនមេរៀនមុនឲ្យចប់សិន', 'Finish the previous lesson first') : undefined"
            class="nav-motion flex w-full items-start gap-4 rounded-[14px] border p-3 text-left transition-colors"
            :class="isCurrent(row) ? 'border-(--d-accent)/60 bg-(--d-raised)/70' : row.is_locked ? 'cursor-not-allowed border-transparent text-(color:--d-muted)' : 'cursor-pointer border-transparent hover:bg-(--d-raised)/50'"
            @click="!row.is_locked && emit('select-lesson', row)" @mouseenter="!row.is_locked && !isCurrent(row) && emit('prefetch-lesson', row)"
          >
            <span class="relative z-[2] grid size-9 shrink-0 place-items-center rounded-full border" :class="node(row)" aria-hidden="true">
              <Check v-if="row.is_completed" class="size-[18px]" :stroke-width="2.6" /><Lock v-else-if="row.is_locked" class="size-4" :stroke-width="1.8" /><FlaskConical v-else-if="row.type === 'lab'" class="size-[18px]" /><Play v-else-if="!row.type || row.type === 'video'" class="ml-0.5 size-4 fill-current" /><BookOpen v-else class="size-[18px]" />
            </span>
            <span class="min-w-0 flex-1">
              <span class="block text-[15px] leading-relaxed" :class="isCurrent(row) && 'font-medium'">{{ name(row) }}</span>
              <span v-if="note(row)" class="block text-[13px] leading-relaxed tabular-nums" :class="isCurrent(row) ? 'text-(color:--d-accent)' : 'text-(color:--d-muted)'">{{ note(row) }}</span>
            </span>
          </button>
        </li>
      </ul>
    </section>
    <p v-if="!shown.length" class="border-t border-(--d-line) px-5 py-6 text-sm text-(color:--d-muted)">{{ t('រកមិនឃើញមេរៀននេះទេ', 'No lesson matches this search') }}</p>
    <button v-if="filled.length > 1 && !search" type="button" class="w-full cursor-pointer border-t border-(--d-line) px-5 py-3.5 text-left sm:px-6 text-sm text-(color:--d-muted) hover:text-(color:--d-ink)" @click="emit('toggle-expand-all')">{{ allOpen ? t('បិទជំពូកទាំងអស់', 'Close all modules') : t('បើកជំពូកទាំងអស់', 'Open all modules') }}</button>

    <component
      :is="finished ? Link : 'div'" v-bind="finished ? { href: '/student/certificates/my-certificates?tab=eligibility' } : {}" data-certificate
      class="group flex items-center gap-4 border-t border-(--d-line) px-5 py-4 sm:px-6"
    >
      <img :src="'/images/glyphs/certificate.svg'" alt="" class="size-9 shrink-0" :class="!finished && 'opacity-50 grayscale'" />
      <span class="min-w-0 flex-1">
        <span class="block text-[15px] leading-relaxed">{{ finished ? t('ជំហានទៅវិញ្ញាបនបត្រ', 'Steps to your certificate') : t('វិញ្ញាបនបត្រ', 'Certificate') }}</span>
        <span class="block text-[13px] leading-relaxed text-(color:--d-muted)">{{ finished ? t('អ្នករៀនចប់វគ្គនេះហើយ', 'You have finished this course') : t(`នៅសល់ ${left} មេរៀនទៀត`, `${left} more lesson${left === 1 ? '' : 's'} to go`) }}</span>
      </span>
      <ArrowRight v-if="finished" class="nav-motion size-4 shrink-0 text-(color:--d-muted) transition-colors group-hover:text-(color:--d-accent)" aria-hidden="true" />
    </component>
  </div>
</template>
